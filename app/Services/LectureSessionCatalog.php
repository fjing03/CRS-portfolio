<?php

namespace App\Services;

use App\Models\ClassException;
use App\Models\ClassSession;
use App\Models\Cohort;
use App\Models\ReplacementRequest;
use App\Models\Semester;
use App\Support\LocalTime;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Shared lecturer session catalog and the venue type rules.
 *
 * The rule lives here once, as data, and both the venue page's session picker
 * and the arrangement page's fallback read it. No JavaScript holds a separate
 * copy.
 *
 * Rule keys and values are the raw database values: `class_sessions.session_type`
 * (L, T, P) against `venues.room_type` (tutorial, lecture_hall, lab, cisco_lab).
 * `day_of_week` is 0 to 5 for Monday to Saturday; Sundays carry no teaching
 * data.
 */
final class LectureSessionCatalog
{
    /** Weekday abbreviations, indexed by day_of_week (0–5 = Mon–Sat). */
    public const DAY_ABBRS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

    /**
     * Modules whose lab sessions are allowed, by session type. A module's L or T
     * may use a lab only when a seeded session of that same type already sits in
     * one, so a lecture in a hall does not gain lab access.
     *
     * `TimetableSeedInvariantsTest` checks this roster against the seed in both
     * directions. Moving a type into or out of a lab fails that test until this
     * map is updated deliberately.
     *
     * @var array<string, list<string>>
     */
    public const LAB_ACCESS = [
        'AMIT2033' => ['L', 'T'],
        'BMIT2154' => ['L', 'T'],
        'BMIT3084' => ['L', 'T'],
        'AMIT2034' => ['L', 'T'],
        'BMIT2013' => ['L'],   // its L is in B009; it has NO seeded T at all
        'BMIS2003' => ['L'],   // B006 lecture
        'BMIT1723' => ['L'],   // B011 lecture
        'AMCS1013' => ['T'],   // T in B006; its L sits in Lecture Hall B111
        'AMCS1043' => ['T'],
        'AMIS1003' => ['T'],
        'AMSE1003' => ['T'],
        'BMCS3033' => ['T'],
        'BMIT1173' => ['T'],
    ];

    /**
     * The venue rules as data, so pages can ship them to the browser for reading
     * only.
     *
     * Base rows admit each room type to its matching session types. Networking
     * modules add lab access for their allowed types, and room B006 widens to
     * those modules' lectures and tutorials. B006 also admits only FOCS
     * programmes and refuses RAF and RBU. Every widening composes over the base
     * rows for every session type rather than returning early.
     *
     * Capacity is checked separately by the engine, not here.
     *
     * @return array{P: list<string>, T: list<string>, L: list<string>, lab_access: array<string, list<string>>, b006_allowed_module_codes: list<string>, b006_focs_programmes: list<string>, b006_banned_programmes: list<string>, b006_venue_code: string}
     */
    public static function ruleMap(): array
    {
        // Lecture halls admit lectures only; tutorials keep both types.
        // Capacity is checked by the engine.
        return [
            'P' => ['lab', 'cisco_lab'],
            'T' => ['tutorial'],   // lh-l-only-revert (2026-10-20): the lecture hall narrows back to L-only
            'L' => ['tutorial', 'lecture_hall'],
            /* Lab access is keyed by module and session type, so the roster
               cannot contradict the seeded timetable. The B006 roster below is
               derived from the same map rather than kept in a second list. */
            'lab_access' => self::LAB_ACCESS,
            // DERIVED from `lab_access` (~never hand-maintained): the B006 roster
            // IS the map's module set, so the two can never diverge. The shipped
            // page payload and the docs still read this key.
            'b006_allowed_module_codes' => array_keys(self::LAB_ACCESS),
            'b006_focs_programmes' => ['DFT', 'DSF', 'RSD'],
            'b006_banned_programmes' => ['RAF', 'RBU'],
            'b006_venue_code' => 'B006',
            // No programme-type keys remain: every programme may book any venue
            // its session type allows.
        ];
    }

    /**
     * Convenience entry for callers that don't already hold the collection
     * (`VenueTimetable::intentSessionOptions`). Owner-pinned by the caller:
     * pass auth()->id() — never another lecturer's id.
     *
     * @return array<int, array<string, mixed>>
     */
    public function payloadFor(int $lecturerUserId, ?int $week1 = null, ?int $semesterId = null): array
    {
        $query = ClassSession::query()
            ->with(['module', 'venue', 'cohorts.programme'])
            ->where('lecturer_id', $lecturerUserId);

        if ($semesterId !== null) {
            $query->where('semester_id', $semesterId);
        }

        $sessions = $query->orderBy('day_of_week')->orderBy('start_time')->orderBy('id')->get();

        return $this->build($sessions, $week1);
    }

    /**
     * Build the catalog. Pass sessions ordered by day, start time, and ID so the
     * entries follow timetable order.
     *
     * Each module carries its sessions keyed by ID, plus an `order` list of
     * session IDs. The arrangement page delegates here and keeps the same public
     * shape.
     *
     * @param  Collection<int, ClassSession>  $sessions
     * @return array<int, array<string, mixed>>
     */
    public function build(Collection $sessions, ?int $week1 = null): array
    {
        $weekContext = $week1 !== null ? $this->weekContext($week1) : null;

        /* Offer only occurrences that need a replacement: a cancelled class or a
           holiday, for the booked week. Active requests already handle the
           occurrence and exclude it. Without week context, no filtering. */
        $conflicts = $weekContext !== null
            ? $this->conflictFacts($sessions, $weekContext['week1'])
            : null;

        return $sessions
            ->groupBy('module_id')
            ->map(function (Collection $group) use ($weekContext, $conflicts): array {
                $first = $group->first();

                // $group preserves the query order (day, start, id) — the id
                // map keyed the same way today's coursesPayload did; the
                // order array carries that canonical sequence explicitly.
                $orderedIds = [];
                $sessionsMap = [];
                foreach ($group as $s) {
                    $entry = $this->sessionEntry($s, $weekContext);
                    if ($conflicts !== null) {
                        $reason = $conflicts[$s->id] ?? null;
                        if ($reason === null) {
                            continue; // healthy occurrence → not offered (conflicted-only)
                        }
                        $entry['conflicted'] = true;
                        $entry['conflictReason'] = $reason;
                    }
                    $orderedIds[] = (int) $s->id;
                    $sessionsMap[(string) $s->id] = $entry;
                }

                $uniqueCohorts = $group->flatMap(fn ($s) => $s->cohorts)
                    ->unique('id')
                    ->values();

                return [
                    'code' => (string) $first->module->module_code,
                    'name' => $first->module->displayName(),
                    // Module-grain default kept for shape parity (occurrence-
                    // grain context rules replacements: the session's facts,
                    // never the module default — explore A2/A3).
                    'type' => (string) $first->session_type,
                    'sessions' => $sessionsMap,
                    'order' => $orderedIds,
                    'cohorts' => $uniqueCohorts
                        ->map(fn ($c): string => $this->spacedCohortLabel($c))
                        ->all(),
                    'cohortFullNames' => $uniqueCohorts
                        ->map(fn ($c): string => $this->fullCohortLabel($c))
                        ->all(),
                    'cohortCounts' => $uniqueCohorts
                        ->map(fn ($c): int => (int) $c->student_count)
                        ->all(),
                    'studentCount' => (int) $uniqueCohorts->sum('student_count'),
                ];
            })
            ->values()
            ->all();
    }

    public static function roomSupportsModuleExceptions(string $rawRoomType, string $venueCode, string $exceptionVenueCode): bool
    {
        return in_array($rawRoomType, ['lab', 'cisco_lab'], true) || $venueCode === $exceptionVenueCode;
    }

    /**
     * Can this session use a venue of the given room type? The answer composes
     * the base rows, lab widening, and the B006 rules into one condition for
     * every session type.
     *
     * Fail closed: without a loaded module, no widening applies, and without
     * loaded cohorts, the B006 programme check denies. Capacity and duration are
     * checked elsewhere.
     */
    public static function sessionAllowedForVenue(string $sessionType, string $rawRoomType, ClassSession $session, string $venueCode): bool
    {
        $rule = self::ruleMap();

        $allowedRooms = $rule[$sessionType] ?? null;
        if (! is_array($allowedRooms)) {
            return false;   // unknown session type — fail closed
        }

        // Fail closed: without a loaded module, no widening applies.
        $moduleCode = $session->relationLoaded('module') && $session->module !== null
            ? (string) $session->module->module_code
            : null;

        // The widening applies on top of the base rows.
        $inWidenRows = (bool) $moduleCode;
        $baseRow = in_array($rawRoomType, $allowedRooms, true);
        // Lab access is keyed by module and type, so a module whose only seeded
        // lab session is a tutorial gains nothing for its lecture.
        $moduleLabTypes = $inWidenRows ? ($rule['lab_access'][$moduleCode] ?? []) : [];
        $moduleException = in_array($sessionType, $moduleLabTypes, true)
            && self::roomSupportsModuleExceptions($rawRoomType, $venueCode, $rule['b006_venue_code']);
        if (! ($baseRow || $moduleException)) {
            return false;
        }

        // R6 population deny (B006): EVERY cohort's programme must hit the
        // FOCS list; ANY hit on the banned list denies. Fail-closed on an
        // unloaded cohort relation (cannot prove FOCS). A cohort-less
        // session passes vacuously (recorded: no such class exists in the
        // DB today).
        if ($venueCode === $rule['b006_venue_code']) {
            if (! $session->relationLoaded('cohorts')) {
                return false;
            }
            foreach ($session->cohorts as $cohort) {
                $programme = $cohort->programme !== null ? (string) $cohort->programme->programme_code : '';
                if (in_array($programme, $rule['b006_banned_programmes'], true)) {
                    return false;
                }
                if (! in_array($programme, $rule['b006_focs_programmes'], true)) {
                    return false;
                }
            }
        }

        // Base rows and widening decide membership; capacity is the engine's job.

        return true;
    }

    /**
     * @param  array{monday: Carbon, week1: int}|null  $weekContext
     * @return array<string, mixed>
     */
    private function sessionEntry(ClassSession $s, ?array $weekContext): array
    {
        $start = substr((string) $s->start_time, 0, 5);
        $end = substr((string) $s->end_time, 0, 5);
        $duration = round(Carbon::parse((string) $s->start_time)->diffInMinutes(Carbon::parse((string) $s->end_time)) / 60, 2);

        $entry = [
            'type' => (string) $s->session_type,
            'venue' => $s->venue !== null ? (string) $s->venue->room_code : '',
            'duration' => $duration,
            'durationSlots' => (int) max(1, (int) ceil($duration * 2)), // half-hour slots
            'dayOfWeek' => (int) $s->day_of_week,
            'startTime' => $start,
            'endTime' => $end,
            'studentCount' => (int) $s->cohorts->sum('student_count'),
            // display labels first (shape parity with the legacy payload);
            // compact codes (the B005 pattern inputs were REPEALED
            // 2026-10-27 — kept: the client's cohort coding stays).
            'cohorts' => $s->cohorts
                ->map(fn ($c): string => $this->spacedCohortLabel($c))
                ->all(),
            'cohortFullNames' => $s->cohorts
                ->map(fn ($c): string => $this->fullCohortLabel($c))
                ->all(),
            'cohortCodes' => $s->cohorts
                ->map(fn ($c): string => str_replace(' ', '', $this->spacedCohortLabel($c)))
                ->all(),
            'cohortCounts' => $s->cohorts
                ->map(fn ($c): int => (int) $c->student_count)
                ->all(),
        ];

        // dayAbbr is occurrence-independent (the session's own recurring day) —
        // the week-agnostic pool label needs it even in facts-only mode.
        $entry['dayAbbr'] = self::DAY_ABBRS[(int) $s->day_of_week];
        if ($weekContext !== null) {
            $occurrenceDate = $weekContext['monday']->copy()->addDays((int) $s->day_of_week);
            $entry['date'] = $occurrenceDate->format('d M Y'); // {DD Mon YYYY} — the frozen label grain
            $entry['weekNumber'] = (int) $weekContext['week1'];
        }

        return $entry;
    }

    /**
     * Which of the lecturer's sessions are CONFLICTED at $week1 (ReplacementHome
     * parity): exception-cancelled or public-holiday-hit (the B005
     * venue-restriction arm REPEALED 2026-10-27).
     * Active requests exclude ("already being handled", D1 rule).
     *
     * @param  Collection<int, ClassSession>  $sessions
     * @return array<int, string> session id => human reason
     */
    private function conflictFacts(Collection $sessions, int $week1): array
    {
        // One shared implementation: batched facts plus the per-occurrence
        // verdict, so the label and the reason cannot drift.
        $factContext = $this->factContext($sessions);

        $out = [];
        foreach ($sessions as $s) {
            $fact = self::occurrenceFact($s, $week1, $factContext);
            if ($fact !== null) {
                $out[(int) $s->id] = $fact['reason'];
            }
        }

        return $out;
    }

    /**
     * All weeks where the lecturer has at least one CONFLICTED occurrence
     * (ReplacementHome parity), grouped per week: week1 => [sessionId => reason].
     * Consumed by the producer modal's zero-fit notice (jump-to-week hints).
     *
     * @param  Collection<int, ClassSession>  $sessions
     * @return array<int, array<int, string>>
     */
    public function conflictMapFor(Collection $sessions): array
    {
        $ids = $sessions->pluck('id')->all();
        if (count($ids) === 0) {
            return [];
        }

        // Batched facts, then the same verdict as conflictedWeeks().
        $semester = Semester::active();
        $factContext = $this->factContext($sessions);

        $out = [];
        foreach ($sessions as $s) {
            for ($week = 1; $week <= self::weekBound($semester); $week++) {
                $fact = self::occurrenceFact($s, $week, $factContext);
                if ($fact !== null) {
                    $out[$week][(int) $s->id] = $fact['reason'];
                }
            }
        }

        return $out;
    }

    /**
     * Every conflicted occurrence in the semester, grouped by session. The venue
     * picker offers the whole semester rather than one week, because a class
     * cancelled in week 14 can be rearranged in an earlier week.
     *
     * @param  Collection<int, ClassSession>  $sessions
     * @return array<int, array{reason: string, weeks: list<int>, occurrences: list<array{week: int, dayAbbr: string, date: string, label: string, reason: string}>}>
     */
    public function conflictedFor(Collection $sessions): array
    {
        $map = $this->conflictMapFor($sessions);
        $out = [];
        if ($map === []) {
            return $out;
        }

        // weekContext re-parses the semester per call — cache the Mondays once.
        $mondays = [];
        foreach (array_keys($map) as $week) {
            $context = $this->weekContext((int) $week);
            if ($context !== null) {
                $mondays[(int) $week] = $context['monday'];
            }
        }

        foreach ($sessions as $s) {
            $rows = [];
            foreach ($map as $week => $reasons) {
                $reason = $reasons[$s->id] ?? null;
                if ($reason === null) {
                    continue;
                }
                $monday = $mondays[(int) $week] ?? null;
                $occDate = $monday !== null ? $monday->copy()->addDays((int) $s->day_of_week) : null;
                $rows[] = [
                    'week' => (int) $week,
                    'dayAbbr' => self::DAY_ABBRS[(int) $s->day_of_week],
                    'date' => $occDate !== null ? $occDate->format('d M Y') : '',
                    'label' => $occDate !== null ? $occDate->format('j M Y') : '',
                    'reason' => $reason,
                ];
            }
            if ($rows === []) {
                continue;
            }
            usort($rows, fn (array $a, array $b): int => $a['week'] <=> $b['week']);
            $out[(int) $s->id] = [
                'reason' => $rows[0]['reason'],
                'weeks' => array_map(fn (array $r): int => $r['week'], $rows),
                'occurrences' => $rows,
            ];
        }

        return $out;
    }

    // The one fact-lookup primitive the list and the picker share.

    /**
     * The week bound — week_count ?? 14, the catalog's single read (the
     * action's FR 2.9 range check reads it too; the literal 14's last
     * outside-the-catalog home is gone).
     */
    public static function weekBound(?Semester $semester = null): int
    {
        $semester ??= Semester::active();

        return $semester->week_count ?? 14;
    }

    /**
     * Batched fact context — EVERYTHING the verdict needs, loaded ONCE per
     * consumer call: the active semester, its week bound, handled keys
     * (pending/approved requests), class_exceptions and holidays are ALL
     * batch-loaded; the verdict itself is pure in-memory.
     *
     * @param  Collection<int, ClassSession>  $sessions
     * @return array{semester: ?Semester, weeks: int, handled: array<string, true>, exceptions: array<string, ClassException>, holidays: array<int, array<int, string>>}
     */
    public function factContext(Collection $sessions): array
    {
        $ids = $sessions->pluck('id')->all();
        if (count($ids) === 0) {
            return ['semester' => null, 'weeks' => self::weekBound(), 'handled' => [], 'exceptions' => [], 'holidays' => []];
        }

        $semester = Semester::active();

        $handled = ReplacementRequest::query()
            ->whereIn('class_session_id', $ids)
            ->whereIn('status', ['pending', 'approved'])
            ->get()
            ->mapWithKeys(fn (ReplacementRequest $r): array => [$r->class_session_id.':'.$r->week_number => true])
            ->all();

        $exceptions = ClassException::query()
            ->whereIn('class_session_id', $ids)
            ->get()
            ->keyBy(fn (ClassException $e): string => (string) $e->class_session_id.':'.$e->week_number)
            ->all();

        $holidays = [];
        if ($semester !== null) {
            foreach ($semester->holidays()->get(['week_number', 'day_of_week', 'label']) as $h) {
                $holidays[(int) $h->week_number][(int) $h->day_of_week] = (string) $h->label;
            }
        }

        return ['semester' => $semester, 'weeks' => self::weekBound($semester), 'handled' => $handled, 'exceptions' => $exceptions, 'holidays' => $holidays];
    }

    /**
     * The verdict primitive: the live conflict FACT for one <session, week>
     * pair, or null when the pair carries NO fact (a normal bookable
     * occurrence) — the home list's derivation as ONE implementation.
     * $context optional: omit it for a ONE-shot pair (a one-session context
     * builds internally — F1's SubmitReplacementRequest call); week-loop
     * consumers pass the shared factContext() instead.
     *
     * @param  array{semester?: ?Semester, weeks?: int, handled: array<string, true>, exceptions: array<string, ClassException>, holidays: array<int, array<int, string>>}|null  $context
     * @return array{kind: 'exception'|'holiday'|'venue', reason: string}|null
     */
    public function occurrenceFact(ClassSession $session, int $weekNumber, ?array $context = null): ?array
    {
        $ctx = $context ?? $this->factContext(Collection::wrap($session));
        $weeks = isset($ctx['weeks']) ? (int) $ctx['weeks'] : self::weekBound($ctx['semester'] ?? null);

        if ($weekNumber < 1 || $weekNumber > $weeks) {
            return null;
        }

        // ① handled: a live pending/approved request already carries this
        // pair — a deliberate exclusion (NOT a "no conflict").
        if (isset($ctx['handled'][$session->id.':'.$weekNumber])) {
            return null;
        }

        // ② exception at the pair.
        $exception = $ctx['exceptions'][$session->id.':'.$weekNumber] ?? null;
        if ($exception !== null) {
            $reason = str_replace('_', ' ', ucwords((string) $exception->reason, '_'));

            return ['kind' => 'exception', 'reason' => 'Cancelled — '.$reason];
        }

        // ③ holiday on the session's own day this week.
        if (isset($ctx['holidays'][$weekNumber][(int) $session->day_of_week])) {
            return ['kind' => 'holiday', 'reason' => 'Public Holiday ('.$ctx['holidays'][$weekNumber][(int) $session->day_of_week].')'];
        }

        // Only exceptions and holidays conflict; no venue rule does.

        return null;
    }

    /**
     * Facts by session and week. Keep this accessor: later pages attach to it.
     *
     * @param  Collection<int, ClassSession>  $sessions
     * @return array<string, array{kind: string, reason: string}> "session:week" => fact
     */
    public function factsIndex(Collection $sessions): array
    {
        $ctx = $this->factContext($sessions);

        $out = [];
        foreach ($sessions as $s) {
            for ($week = 1; $week <= $ctx['weeks']; $week++) {
                $fact = self::occurrenceFact($s, $week, $ctx);
                if ($fact !== null) {
                    $out[$s->id.':'.$week] = ['kind' => $fact['kind'], 'reason' => $fact['reason']];
                }
            }
        }

        return $out;
    }

    /**
     * Week scaffold for occurrence facts — mirrors the timeline concern's
     * Monday math (semester start + (week-1) weeks), so the modal labels and
     * the grid agree on the booked week's dates by construction.
     *
     * @return array{monday: Carbon, week1: int}|null
     */
    private function weekContext(int $week1): ?array
    {
        if ($week1 < 1) {
            return null;
        }

        $semester = Semester::active();
        $weeks = self::weekBound($semester);
        if ($week1 > $weeks) {
            return null;
        }

        $start = Carbon::parse($semester !== null ? $semester->start_date : LocalTime::today());
        $monday = $start->copy()->addWeeks($week1 - 1);

        return ['monday' => $monday, 'week1' => $week1];
    }

    /**
     * Spaced-class cohort convention identical to the legacy payloads
     * (module 'cohorts' arrays; the client's B005 pattern input was
     * repealed 2026-10-27).
     */
    private function spacedCohortLabel(?Cohort $cohort): string
    {
        if ($cohort === null || $cohort->programme === null) {
            return '—';
        }

        return $cohort->programme->programme_code
            .$cohort->current_year.' (S'.$cohort->semester.')'
            .' G'.$cohort->tutorial_group;
    }

    /**
     * Full cohort name for the Details badge tooltip: programme name plus the
     * year/semester/group. Additive display field only.
     */
    private function fullCohortLabel(?Cohort $cohort): string
    {
        if ($cohort === null || $cohort->programme === null) {
            return '—';
        }

        return $cohort->programme->programme_name
            .' · Year '.$cohort->current_year
            .' Sem '.$cohort->semester
            .' Group '.$cohort->tutorial_group;
    }
}
