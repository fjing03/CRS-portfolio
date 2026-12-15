<?php

namespace App\Actions;

use App\Exceptions\OccurrenceWriteLockContended;
use App\Mail\ReplacementSubmitted;
use App\Models\ClassSession;
use App\Models\Holiday;
use App\Models\ReplacementRequest;
use App\Models\Semester;
use App\Models\TimeSlot;
use App\Models\User;
use App\Models\Venue;
use App\Services\LectureSessionCatalog;
use App\Services\MatrixIntersectionEngine;
use App\Services\OccurrenceWriteLock;
use App\Services\OCCValidator;
use App\Services\ReplacementRequestMapper;
use App\Support\Notifications\NotificationEmitter;
use App\Support\WorkingHours;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

/**
 * Reserve a replacement block under a session-level PostgreSQL advisory lock
 * on the original class. Approval and cancellation use the same lock key.
 *
 * Keep request creation outside the validator's transaction so conflict audits
 * can survive a failed reservation. Clear audit references before deleting the
 * failed request.
 */
final class SubmitReplacementRequest
{
    /** Each booking covers up to four 30-minute cells. */
    public const SPAN_MIN = 1;

    public const SPAN_MAX = 4;

    public function __construct(
        private readonly OCCValidator $occ,
        private readonly MatrixIntersectionEngine $engine,
    ) {}

    /**
     * If the source lock is busy, return a slot conflict before creating a request.
     * The lock helper releases the lock on the same connection even on failure.
     *
     * @return array{ok: bool, conflict_reason: string|null, request_id: int|null, failing_start: string|null, failing_end: string|null, failing_kind: string|null}
     */
    public function __invoke(User $proposer, ClassSession $session, int $weekNumber, int $anchorSlotId, ?string $remarks = null, int $span = 1): array
    {
        try {
            return app(OccurrenceWriteLock::class)->runWithSessionLock(
                (int) $session->id,
                fn (): array => $this->submit($proposer, $session, $weekNumber, $anchorSlotId, $remarks, $span),
            );
        } catch (OccurrenceWriteLockContended) {
            return ['ok' => false, 'conflict_reason' => 'slot_not_available', 'request_id' => null, 'failing_start' => null, 'failing_end' => null, 'failing_kind' => null];
        }
    }

    /**
     * The span counts consecutive 30-minute cells, including the anchor.
     *
     * @return array{ok: bool, conflict_reason: string|null, request_id: int|null, failing_start: string|null, failing_end: string|null, failing_kind: string|null}
     */
    private function submit(User $proposer, ClassSession $session, int $weekNumber, int $anchorSlotId, ?string $remarks = null, int $span = 1): array
    {
        $fail = function (string $reason, ?string $failingStart = null, ?string $failingEnd = null, ?string $failingKind = null): array {
            return ['ok' => false, 'conflict_reason' => $reason, 'request_id' => null, 'failing_start' => $failingStart, 'failing_end' => $failingEnd, 'failing_kind' => $failingKind];
        };

        if ((int) $session->lecturer_id !== (int) $proposer->id) {
            return $fail('not_session_owner');
        }

        if ($weekNumber < 1 || $weekNumber > LectureSessionCatalog::weekBound()) {
            return $fail('invalid_week');
        }

        if ($span < self::SPAN_MIN || $span > self::SPAN_MAX) {
            return $fail('invalid_span');
        }

        // Only a cancelled class or a class affected by a holiday can be replaced.
        if (app(LectureSessionCatalog::class)->occurrenceFact($session, $weekNumber) === null) {
            return $fail('occurrence_not_conflicted');
        }

        $slot = TimeSlot::query()->find($anchorSlotId);
        if ($slot === null) {
            return $fail('slot_not_found');
        }

        // Enforce notice on the server using the same working calendar as auto-rejection.
        $semester = Semester::query()->find((int) $slot->semester_id);
        if ($semester !== null) {
            $slotDate = Carbon::parse((string) $semester->start_date)
                ->addWeeks((int) $slot->week_number - 1)
                ->addDays((int) $slot->day_of_week);

            if (! (new WorkingHours($semester))->isBookableOnDate($slotDate)) {
                return $fail('slot_too_soon');
            }
        }

        // Replace classes affected by a holiday, but do not book a replacement on a holiday.
        if (Holiday::query()
            ->where('semester_id', (int) $slot->semester_id)
            ->where('week_number', (int) $slot->week_number)
            ->where('day_of_week', (int) $slot->day_of_week)
            ->exists()) {
            return $fail('holiday');
        }

        // The validator checks availability again under lock.
        if ($slot->status !== 'available') {
            return $fail('slot_not_available');
        }

        // Report the first unusable cell. An occupied cell supplies its own time;
        // a missing cell uses the expected time from the grid.
        $plannedStarts = [];
        for ($k = 0; $k < $span; $k++) {
            $plannedStarts[] = Carbon::parse((string) $slot->start_time)->addMinutes($k * 30)->format('H:i:s');
        }

        $spanSlots = TimeSlot::query()
            ->where('semester_id', $slot->semester_id)
            ->where('week_number', $slot->week_number)
            ->where('venue_id', $slot->venue_id)
            ->where('day_of_week', $slot->day_of_week)
            ->whereIn('start_time', $plannedStarts)
            ->orderBy('start_time')
            ->get();

        foreach ($plannedStarts as $plannedStart) {
            $plannedEnd = Carbon::parse($plannedStart)->addMinutes(30)->format('H:i:s');
            $spanSlot = $spanSlots->firstWhere('start_time', $plannedStart);

            if ($spanSlot === null) {
                return $fail('slot_not_available', $plannedStart, $plannedEnd, 'missing');
            }

            if ($spanSlot->status !== 'available') {
                return $fail('slot_not_available', (string) $spanSlot->start_time, (string) $spanSlot->end_time, 'occupied');
            }
        }

        // Check lecturer and cohort conflicts throughout the block.
        $cohortIds = $session->cohorts->pluck('id')->all();
        // Load the module so venue checks can apply its room allowances.
        $session->loadMissing(['module', 'cohorts.programme']);
        if (! $this->engine->validateSlot($anchorSlotId, (int) $proposer->id, $cohortIds, $session->session_type, (int) $slot->week_number, $span, $session)) {
            return $fail('engine_precheck_failed');
        }

        $request = ReplacementRequest::create([
            'semester_id' => $slot->semester_id,
            'proposer_id' => $proposer->id,
            'class_session_id' => $session->id,
            'week_number' => $weekNumber,
            'replacement_time_slot_id' => $slot->id,
            // Keep the width on the request so its schedule survives slot-link deletion.
            'replacement_span' => $span,
            'status' => 'pending',
            'remarks' => $remarks !== null && trim($remarks) !== '' ? trim($remarks) : null,
            'submitted_at' => now(),
        ]);

        try {
            $result = $this->occ->validateAndReserve($anchorSlotId, (int) $proposer->id, (int) $request->id, $span);
        } catch (RuntimeException $exception) {
            // Treat a lock timeout or rolled-back reservation as a conflict.
            // Remove the failed request but keep the validator's audit.
            $this->compensateLoser((int) $request->id);

            return $fail('reserve_interrupted');
        }

        if (! $result->success) {
            $this->compensateLoser((int) $request->id);

            // A slot lost to another booking still has a row and a time range to report.
            return $fail((string) $result->conflictReason, $result->failingStart, $result->failingEnd, 'occupied');
        }

        return $this->succeed((int) $request->id, $slot, $span, $proposer, $session);
    }

    /**
     * Queue the Programme Leader email after commit with the request facts
     * already captured so the worker does not need to fetch the request again.
     *
     * @return array{ok: bool, conflict_reason: string|null, request_id: int|null, failing_start: string|null, failing_end: string|null, failing_kind: string|null}
     */
    private function succeed(int $requestId, TimeSlot $slot, int $span, User $proposer, ClassSession $session): array
    {
        $moduleCode = (string) $session->module->module_code;
        $proposerName = (string) $proposer->name;
        $anchor = $slot;

        $sessionType = (string) $session->session_type;   /* capture-at-queue-time (the mails' law) */

        DB::afterCommit(function () use ($requestId, $moduleCode, $sessionType, $proposerName, $proposer, $anchor, $span): void {
            $pls = User::query()
                ->whereHas('lecturer', fn ($q) => $q->where('is_pl', true))
                ->get();

            if ($pls->isEmpty()) {
                return;
            }

            $legacyTime = \Illuminate\Support\Carbon::parse((string) $anchor->start_time)->format('H:i')
                .' – '.\Illuminate\Support\Carbon::parse((string) $anchor->start_time)->addMinutes($span * 30)->format('H:i');
            $semesterRow = Semester::find((int) $anchor->semester_id);
            $replacementSchedule = $semesterRow !== null
                ? (app(ReplacementRequestMapper::class)->mailSchedule([
                    'week' => (int) $anchor->week_number,
                    'day' => (int) $anchor->day_of_week,
                    'start' => (string) $anchor->start_time,
                    'end' => \Illuminate\Support\Carbon::parse((string) $anchor->start_time)->addMinutes($span * 30)->format('H:i'),
                ], \Illuminate\Support\Carbon::parse((string) $semesterRow->start_date)) ?? $legacyTime)
                : $legacyTime;
            $venueRow = Venue::find((int) $anchor->venue_id);
            $venue = $venueRow !== null ? (string) $venueRow->room_code : '';

            foreach ($pls as $pl) {
                // Skip the proposer by user ID. Two accounts may share an address.
                if ((int) $pl->id === (int) $proposer->id) {
                    continue;
                }
                Mail::to((string) $pl->email)->queue(new ReplacementSubmitted(
                    $requestId,
                    $moduleCode,
                    (string) $pl->name,
                    $proposerName,
                    $replacementSchedule,
                    $venue,
                    $span,
                ));
            }

            app(NotificationEmitter::class)->requestSubmitted(
                $proposer,
                $pls,
                $moduleCode,
                $sessionType,
                $requestId,
                (int) $anchor->week_number,
            );
        });

        return ['ok' => true, 'conflict_reason' => null, 'request_id' => $requestId, 'failing_start' => null, 'failing_end' => null, 'failing_kind' => null];
    }

    /**
     * Clear the request foreign key before deleting the request so the conflict
     * audit survives. Do both operations in a transaction separate from reservation.
     */
    private function compensateLoser(int $requestId): void
    {
        DB::transaction(function () use ($requestId): void {
            DB::statement('UPDATE audit_logs SET replacement_request_id = NULL WHERE replacement_request_id = ?', [$requestId]);
            ReplacementRequest::query()->whereKey($requestId)->delete();
        });
    }
}
