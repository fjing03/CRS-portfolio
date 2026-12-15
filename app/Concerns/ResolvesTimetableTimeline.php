<?php

namespace App\Concerns;

use App\Models\ClassException;
use App\Models\ClassSession;
use App\Models\Cohort;
use App\Models\ReplacementRequest;
use App\Models\ReplacementRequestSlot;
use App\Models\Semester;
use App\Services\LectureSessionCatalog;
use App\Services\ReplacementRequestMapper;
use App\Services\TimetableEventIdentity;
use App\Support\LocalTime;
use App\Support\ReasonLabel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Build the timeline events the timetable pages draw.
 *
 * The event shape matches the shared grid engine: `di` is the day index from 0
 * to 5, `start` and `end` are half-hour indexes from 08:00 with an inclusive
 * end. Real data overlays the classes: an exception hides the occurrence for its
 * week, a pending request marks the original occurrence, and an approved request
 * moves it to the replacement slot.
 *
 * Every event carries a stable key, so the same occurrence is deduplicated the
 * same way on every page. A cancelled occurrence disappears only when its own
 * replacement is approved; pending, rejected, or unrelated approvals leave it
 * visible.
 */
trait ResolvesTimetableTimeline
{
    private ?Semester $timelineSemesterCache = null;

    protected function timelineSemester(): ?Semester
    {
        if ($this->timelineSemesterCache === null) {
            $this->timelineSemesterCache = Semester::active();
        }

        return $this->timelineSemesterCache;
    }

    protected function timelineWeeks(): int
    {
        $semester = $this->timelineSemester();

        return $semester !== null ? $semester->week_count : 14;
    }

    /**
     * @return array<string, mixed> MockData.semester-compatible payload
     */
    protected function semesterJs(): array
    {
        $semester = $this->timelineSemester();
        $start = Carbon::parse($semester !== null ? $semester->start_date : LocalTime::today());
        $weeks = $this->timelineWeeks();
        $end = $start->copy()->addWeeks($weeks - 1)->addDays(6);

        $code = $semester !== null ? $semester->semester_code : '';

        return [
            'label' => $code,
            'startDate' => $start->toDateString(),
            'endDate' => $end->toDateString(),
            'weeks' => $weeks,
            'chipText' => $code.' · '.$start->format('j M Y').' ~ '.$end->format('j M Y'),
        ];
    }

    /**
     * @return array<int, array<string, int|string>> MockData.holidays-compatible payload
     */
    protected function holidaysForJs(): array
    {
        $semester = $this->timelineSemester();
        if ($semester === null) {
            return [];
        }

        return $semester->holidays()->get(['week_number', 'day_of_week', 'label'])
            ->map(fn ($h) => [
                'week' => $h->week_number,
                'dayIndex' => $h->day_of_week,
                'label' => $h->label,
            ])
            ->all();
    }

    /**
     * Week scaffolds with day metadata for the grid engine.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function weekData(): array
    {
        $weeks = $this->timelineWeeks();
        $semester = $this->timelineSemester();
        $start = Carbon::parse($semester !== null ? $semester->start_date : LocalTime::today());
        $today = LocalTime::dateString();   // the campus date
        $out = [];

        for ($w = 1; $w <= $weeks; $w++) {
            $monday = $start->copy()->addWeeks($w - 1);
            $days = [];
            foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $i => $abbr) {
                $dt = $monday->copy()->addDays($i);
                $days[] = [
                    'abbr' => $abbr,
                    'date' => $dt->format('j M Y'),
                    'sunday' => $i === 6,
                    'today' => $dt->toDateString() === $today,
                ];
            }
            $out[] = [
                'label' => 'Week '.$w,
                'range' => $monday->format('j M Y').' ~ '.$monday->copy()->addDays(6)->format('j M Y'),
                'days' => $days,
            ];
        }

        return $out;
    }

    protected function currentTimelineWeekIndex(): int
    {
        $semester = $this->timelineSemester();
        if ($semester === null) {
            return 0;
        }

        /* Use the campus calendar to decide the week. On the UTC clock, a Monday
           before 08:00 in Malaysia still reads as Sunday and opens the wrong week. */
        $days = LocalTime::daysSince($semester->start_date);
        $idx = intdiv($days, 7);

        return max(0, min($this->timelineWeeks() - 1, $idx));
    }

    protected function slotIndex(string $time): int
    {
        [$h, $m] = array_map('intval', explode(':', substr($time, 0, 5)));

        return ($h - 8) * 2 + intdiv($m, 30);
    }

    protected function cohortCode(?Cohort $cohort): string
    {
        if ($cohort === null || $cohort->programme === null) {
            return '—';
        }

        return $cohort->programme->programme_code
            .$cohort->current_year.'(S'.$cohort->semester.')G'.$cohort->tutorial_group;
    }

    /**
     * Build the per-week event map (0-indexed integer keys) consumed by the grid engine.
     *
     * cancelled-slot-reuse A11/A12 (D5, S13–S16): a two-pass build — the
     * cancelled-history pass decides each exception'd pair on the S13
     * provenance plus the 2026-11-14 OWN-approved suppression (an approved
     * request on the SAME pair removes the original; everything else keeps
     * it) — and every event leaves deduplicated by `eventKey`.
     *
     * @param  Collection<int, ClassSession>  $sessions  recurring base sessions (module/venue/cohorts/lecturer eager-loaded)
     * @param  Collection<int, ReplacementRequest>  $requests  pending+approved requests touching those sessions (proposer + replacementTimeSlot.venue eager-loaded)
     * @param  Collection<int, ClassException>  $exceptions  class_exceptions rows
     * @param  string|null  $cohortScopeCode  optional fixed cohort label (CohortTimetable/StudentMyTimetable)
     * @return array<int, array<int, array<string, mixed>>>
     */
    protected function buildEventsByWeek(
        Collection $sessions,
        Collection $requests,
        Collection $exceptions,
        ?string $cohortScopeCode = null,
    ): array {
        $weeks = $this->timelineWeeks();
        $semester = $this->timelineSemester();
        $startDate = $semester !== null ? $semester->start_date : LocalTime::today();

        /* cancelled-blocks-stay-visible (user law 2026-10-27): the keyed
           ROW map replaces the boolean — presence AND the reason both read
           from it. Suppression is READ-TIME and SOURCE-PAIR-scoped
           (2026-11-14 D5): a cancelled original disappears only when THIS
           pair's own approved request exists — keyed session:SOURCE week
           off the status===approved map — never another occurrence's
           approval, landing geometry or selected room. */
        $exceptionRow = [];
        foreach ($exceptions as $e) {
            $exceptionRow[$e->class_session_id.':'.$e->week_number] = $e;
        }
        $approvedByPair = [];
        foreach ($requests as $r) {
            if ($r->status === 'approved') {
                $approvedByPair[$r->class_session_id.':'.$r->week_number] = true;
            }
        }

        /* USER DIRECTIVE (2026-10-17 "own pending make-up block"): the pending
           badge moves to the PROPOSED make-up slot, not the original conflict
           occurrence. Two keyed maps carry the split:
           - pendingByMakeupSlot[session:slotWeek]  — renders the AMBER block at
             the reservation's own day/time/venue (status pending);
           - pendingByOccurrence[session:occWeek]   — the natural red
             conflict/holiday occurrence gains the "Proposed" hint suffix
             (option A — text inside the block).
           Cancelled/rejected requests never enter either map — the natural
           state + NO hint is automatic. */
        $pendingByMakeupSlot = [];
        $pendingByOccurrence = [];
        $approvedByWeek = [];
        foreach ($requests as $r) {
            if ($r->status === 'pending') {
                $pendingByOccurrence[$r->class_session_id.':'.$r->week_number] = $r;
                $makeupSlot = $r->replacementTimeSlot;
                if ($makeupSlot !== null) {
                    $pendingByMakeupSlot[$r->class_session_id.':'.$makeupSlot->week_number] = $r;
                }
            } elseif ($r->status === 'approved') {
                // An approved replacement lands in the slot's own week, not the
                // week it replaced.
                $approvedSlot = $r->replacementTimeSlot;
                $approvedWeekKey = $approvedSlot !== null ? (int) $approvedSlot->week_number : (int) $r->week_number;
                $approvedByWeek[$approvedWeekKey][] = $r;
            }
        }

        /* cancelled-slot-reuse A11 (spec S13): the batched AUDIT half of the
           discriminator — which of these sessions carry a NON-maintenance
           `class_cancelled` audit naming an exact (session, week) pair. ONE
           read per render; the exception row is the other half. */
        $cancelledAudits = TimetableEventIdentity::userCancelledAuditPairs($sessions->pluck('id'));
        $semesterId = (int) ($semester->id ?? 0);

        $baseBySession = [];
        foreach ($sessions as $s) {
            $baseBySession[$s->id] = $this->baseEvent($s, $cohortScopeCode);
        }

        // One batched fact context per render: every occurrence stamps its own
        // pair's verdict. A normal week gets null, and an exception week yields no
        // event because the loop skips it.
        $catalog = app(LectureSessionCatalog::class);
        $factContext = $catalog->factContext(Collection::wrap($sessions));

        $out = [];
        for ($w = 1; $w <= $weeks; $w++) {
            $events = [];
            $rememberCancelled = [];

            foreach ($sessions as $s) {
                // cancelled-blocks-stay-visible (user law 2026-10-27): the
                // exception'd pair KEEPS its block — original slot, red,
                // `(Cancelled)` — until the PL approves THAT pair's own
                // replacement (then the original vanishes, the landing
                // block renders in its own week). 2026-11-14 (D5): only the
                // SAME pair's approval suppresses — a proven user-cancelled
                // original stays visible under pending/rejected/withdrawn/
                // auto-rejected/no request and under ANOTHER occurrence's
                // approval. The verdict is read in the second pass.
                if (isset($exceptionRow[$s->id.':'.$w])) {
                    $rememberCancelled[] = [$s, $exceptionRow[$s->id.':'.$w], $s->id.':'.$w];

                    continue;
                }

                $pending = $pendingByMakeupSlot[$s->id.':'.$w] ?? null;
                $pendingOccurrence = $pendingByOccurrence[$s->id.':'.$w] ?? null;

                // Keep the landing week's own block; only the exception from the
                // replaced week suppresses it.

                $ev = TimetableEventIdentity::tag($baseBySession[$s->id],
                    TimetableEventIdentity::occurrenceKey($semesterId, (int) $s->id, $w));
                if ($pending !== null) {
                    // The natural block keeps its own cell and the amber proposal
                    // rides its landing cell. The proposed hint stays on the
                    // natural conflict cell (the pendingByOccurrence map and
                    // buildReplacementNote — no
                    // client edits). At an exact same-hour overlap the grid's
                    // slotMap last-write-wins shows the AMBER (the push-order
                    // covenant: natural FIRST, amber SECOND).
                    $events[] = $ev;

                    // USER DIRECTIVE 2026-10-17: the amber block's shape, day and
                    // venue come from the PROPOSED slots — the WHOLE TRUE span
                    // (live junction min/max, the mapper's anchor fallback), not
                    // just the anchor's single 30-min pair. Hoisted into
                    // buildAmberEvent (cancelled-blocks-stay-visible): the
                    // exception'd branch emits the same shape for a same-week
                    // makeup.
                    $amber = $this->buildAmberEvent($baseBySession[$s->id], $pending);
                    $events[] = $amber;

                    continue;
                }

                // the natural red occurrence gains the.Proposed hint (option A):
                // TEXT INSIDE the block — the blade's buildReplacementNote
                // renders "(Proposed ⏳)" for events carrying proposed = true.
                if ($pendingOccurrence !== null) {
                    $ev['proposed'] = true;
                }

                // The exact-pair stamp that the pop-up's Replace Now gate reads.
                // The pair's week rides the stamp so the handoff cannot drift, and
                // a normal week gets null: no button, no handoff.
                $fact = $catalog->occurrenceFact($s, $w, $factContext);
                $ev['occurrenceFact'] = $fact !== null
                    ? ['week' => $w, 'kind' => $fact['kind'], 'reason' => $fact['reason']]
                    : null;
                $events[] = $ev;
            }

            foreach ($approvedByWeek[$w] ?? [] as $r) {
                $session = $sessions->firstWhere('id', $r->class_session_id);
                $slot = $r->replacementTimeSlot;
                if ($session === null || $slot === null || ! isset($baseBySession[$session->id])) {
                    continue;
                }

                $ev = $baseBySession[$session->id];
                $ev['di'] = $slot->day_of_week;
                $ev['start'] = $this->slotIndex($slot->start_time);
                $ev['end'] = $this->slotIndex($slot->end_time) - 1;
                $ev['venue'] = $slot->venue->room_code;

                // An approved block covers its whole run, not just the anchor's
                // half hour. Without links, keep the anchor shape.
                $span = app(ReplacementRequestMapper::class)->span($r);
                if ($span !== null && $span['count'] > 1) {
                    $ev['start'] = $this->slotIndex($span['start']);
                    $ev['end'] = $this->slotIndex($span['end']) - 1;
                }

                $ev = TimetableEventIdentity::tag($ev,
                    TimetableEventIdentity::requestKey((int) $r->id));
                $ev['status'] = 'replacement';
                /* mytimetable-jump-highlight (user, 2026-11-04): the replacement
                   record's OWN id rides the event, so the client can find this
                   exact block. `sessionId` cannot do it — the class's natural
                   blocks share it — and name/date/week are not identities. */
                $ev['requestId'] = (int) $r->id;
                // USER 2026-10-19 (venue date parity): the note's date reads the
                // ORIGINAL class's own occurrence (request week + the session's
                // day — venue page's keying), not the replacement's landing week.
                $ev['remarks'] = $startDate->copy()
                    ->addWeeks((int) $r->week_number - 1)
                    ->addDays((int) $session->day_of_week)
                    ->format('d-M-Y');
                // The modal's Original rows key on the ORIGINAL's own venue —
                // the block above $ev['venue'] now carries the LANDING room,
                // which differs when a request moved venues.
                $ev['originalVenue'] = (string) $session->venue->room_code;
                $ev['originalVenueName'] = (string) ($session->venue->room_name ?? '');
                // The ORIGINAL's own clock (14:30 – 15:30 for B002's #10) — the
                // block's start/end carry the LANDING junction's span.
                $ev['originalStartTime'] = substr((string) $session->start_time, 0, 5);
                $ev['originalEndTime'] = substr((string) $session->end_time, 0, 5);
                $events[] = $ev;
            }

            /* cancelled-slot-reuse A12 — the SECOND pass (S13 + the
               2026-11-14 D5 lifecycle rule): the cancelled-history verdict
               per remembered pair. A pair whose OWN approved replacement
               exists is suppressed unconditionally — no landing geometry,
               selected room, DOM proximity or another occurrence's status
               is ever suppression evidence. A PROVEN user cancellation
               (current exception + non-maintenance class_cancelled audit)
               renders otherwise: pending proposals coexist (amber block +
               Proposed hint), and withdrawn/rejected/auto-rejected/absent
               requests leave the history visible. Provenance is still
               stamped on every still-visible original. */
            foreach ($rememberCancelled as [$s, $exception, $pairKey]) {
                $prov = TimetableEventIdentity::provenance($exception, isset($cancelledAudits[$pairKey]));
                $base = $baseBySession[$s->id];

                // 2026-11-14 OWN-approved suppression (D5): the original
                // disappears ONLY when THIS pair's own replacement is
                // approved — unconditional, never inferred from landing
                // geometry or another source's status.
                if (isset($approvedByPair[$pairKey])) {
                    continue;
                }

                $ev = TimetableEventIdentity::tag($base,
                    TimetableEventIdentity::occurrenceKey($semesterId, (int) $s->id, $w));
                $ev['status'] = 'cancelled';
                $ev['cancelledReason'] = ReasonLabel::from(
                    (string) $exception->reason);
                /* S13's honest projection: the payload SAYS which evidence
                   grade produced this history, so missing/contradictory
                   provenance is reported, never synthesised. */
                $ev['cancellationProvenance'] = $prov;
                if (isset($pendingByOccurrence[$pairKey])) {
                    $ev['proposed'] = true;   // "(Proposed ⏳)" note law
                }
                $fact = $catalog->occurrenceFact($s, $w, $factContext);
                $ev['occurrenceFact'] = $fact !== null
                    ? ['week' => $w, 'kind' => $fact['kind'], 'reason' => $fact['reason']]
                    : null;
                $events[] = $ev;

                $requestedMakeup = $pendingByMakeupSlot[$s->id.':'.$w] ?? null;
                if ($requestedMakeup !== null) {
                    // The same amber emission for a same-week make-up:
                    // re-shape the natural block onto the slot's own
                    // day/time/venue. (A different-week makeup already
                    // rides its own week's loop pass.)
                    $amber = $this->buildAmberEvent($base, $requestedMakeup);
                    $events[] = $amber;
                }
            }

            /* cancelled-slot-reuse A11 (D5): deduplicate by eventKey before
               the events leave the server — the client and the summary
               calculations consume unique identities. */
            $out[$w - 1] = TimetableEventIdentity::dedupeSameKey($events);
        }

        return $out;
    }

    /**
     * Removed. A venue restriction no longer makes a class conflicted, so the
     * timeline renders normal rows and the venue grid has no severity for it.
     */
    /**
     * @return array<string, mixed> Protected: shared with ReplacementHome (2.2).
     */
    /**
     * The make-up block for a pending request: the day, time, and venue come from
     * the proposed slot, covering the request's full span rather than a single
     * cell. A same-week cancellation reuses it.
     *
     * @param  array<string, mixed>  $base
     * @param  ReplacementRequest  $pending
     * @return array<string, mixed>
     */
    protected function buildAmberEvent(array $base, $pending): array
    {
        $slot = $pending->replacementTimeSlot;
        $evA = $base;
        if ($slot !== null) {
            $evA['di'] = (int) $slot->day_of_week;
            /* Keep the request's real span: the links' earliest start and latest
               end, or the anchor plus stored width when there are no links. Use
               the anchor shape only when the span disagrees with its week and
               day. */
            $span = app(ReplacementRequestMapper::class)->span($pending);
            if ($span !== null
                && (int) $span['week'] === (int) $slot->week_number
                && (int) $span['day'] === (int) $slot->day_of_week) {
                $evA['start'] = $this->slotIndex((string) $span['start']);
                $evA['end'] = $this->slotIndex((string) $span['end']) - 1;
            } else {
                $spanSlots = ReplacementRequestSlot::query()
                    ->where('replacement_request_id', $pending->id)
                    ->count();
                $evA['start'] = $this->slotIndex((string) $slot->start_time);
                $evA['end'] = $this->slotIndex((string) $slot->start_time) + max(1, $spanSlots) - 1;
            }
            $evA['venue'] = (string) $slot->venue->room_code;
        }
        $evA = TimetableEventIdentity::tag($evA,
            TimetableEventIdentity::requestKey((int) $pending->id));
        $evA['status'] = 'pending';
        $evA['requestId'] = $pending->id;
        $evA['requestedAt'] = app(ReplacementRequestMapper::class)->stampDisplay($pending->submitted_at, 'd M Y, h:i A');   // campus time
        $proposer = $pending->proposer;
        $evA['requestedBy'] = $proposer !== null ? $proposer->name : '';

        return $evA;
    }

    /**
     * The natural event shape for one session ( timetable-data-wiring).
     *
     * @return array<string, mixed>
     */
    /**
     * Short venue label: drop the trailing room-code suffix and use the lab
     * family's short name. `Computer Laboratory 5` becomes `Computer Lab 5`, and
     * `Tutorial Room B002` becomes `Tutorial Room`.
     */
    protected static function shortVenueName(?string $roomName, string $roomCode): string
    {
        $base = (string) preg_replace('/\s*'.preg_quote($roomCode, '/').'\s*$/i', '', (string) $roomName);

        return str_replace('Computer Laboratory', 'Computer Lab', $base) !== ''
            ? str_replace('Computer Laboratory', 'Computer Lab', $base)
            : (string) $roomName;
    }

    /**
     * @return array<string, mixed>
     */
    protected function baseEvent(ClassSession $s, ?string $cohortScopeCode = null): array
    {
        $cohorts = $s->cohorts;
        $cohortLabel = $cohortScopeCode ?? ($cohorts->count() > 1
            ? $cohorts->map(fn ($c) => $this->cohortCode($c))->implode(' + ')
            : $this->cohortCode($cohorts->first()));

        return [
            'id' => $s->id,
            'di' => $s->day_of_week,
            'start' => $this->slotIndex($s->start_time),
            'end' => $this->slotIndex($s->end_time) - 1,
            'code' => $s->module->module_code,
            'name' => $s->module->displayName(),
            'type' => $s->session_type,
            'venue' => $s->venue->room_code,
            /* 2026-11-05 (Cancel this Class? UI/UX update): the modal's facts
               box prints `CODE — Name`, so the event carries the room name the
               same nullable way ReplacementRequestMapper does (null, never ''). */
            'venueName' => $s->venue?->room_name,
            'lecturer' => $s->lecturer !== null ? $s->lecturer->name : '—',
            'cohort' => $cohortLabel,
            'cohorts' => $cohorts->map(fn ($c) => $this->cohortCode($c))->all(),
            // the per-cohort student-count breakdown (BMSE3153-class-info user
            // law 2026-10-27): the modal renders `A + B = total` for multi-
            // cohort classes. POSITIONAL — the mock-data convention
            // (mock-data.js:252 `studentCounts: [28, 22]` pairs with the
            // `cohorts` array by index); counts come from cohorts.student_count.
            'studentCounts' => $s->cohorts
                ->map(fn ($c) => (int) ($c->student_count ?? 0))
                ->values()
                ->all(),
            'studentCount' => (int) $cohorts->sum('student_count'),
            'status' => 'normal',
            'remarks' => '',
        ];
    }
}
