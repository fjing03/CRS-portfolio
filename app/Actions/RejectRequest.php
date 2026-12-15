<?php

namespace App\Actions;

use App\Mail\ReplacementDecided;
use App\Models\AuditLog;
use App\Models\ReplacementRequest;
use App\Models\ReplacementRequestSlot;
use App\Models\Semester;
use App\Models\TimeSlot;
use App\Models\User;
use App\Models\Venue;
use App\Services\ApprovalValidity;
use App\Services\ReplacementRequestMapper;
use App\Support\Notifications\NotificationEmitter;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

/**
 * Reject a pending replacement request.
 *
 * Lock the request row, lock the linked slots in order, confirm each is still
 * pending, then flip them back to available with a version check. Delete the
 * links, mark the request rejected with the deciding user, the time, and the
 * reason, and write the audits. Mail is queued after commit.
 *
 * This path is strict: a slot that drifted throws and the transaction rolls back,
 * so nothing is half-released. The original class needs no release, because its
 * conflict returns as soon as the request stops holding the slots.
 */
final class RejectRequest
{
    /**
     * @return array{ok: bool, conflict_reason: string|null}
     */
    public function __invoke(User $decider, int $requestId, string $reason): array
    {
        // FR 3.6 — the LAST line of defence (the modal validates for UX only).
        $reason = trim($reason);

        if ($reason === '') {
            return ['ok' => false, 'conflict_reason' => 'A rejection reason is required.'];
        }

        $request = ReplacementRequest::query()->find($requestId);

        if ($request === null) {
            return ['ok' => false, 'conflict_reason' => ApprovalValidity::ALREADY_DECIDED];
        }

        $slotIds = ReplacementRequestSlot::query()
            ->where('replacement_request_id', $request->id)
            ->orderBy('time_slot_id')
            ->pluck('time_slot_id');

        if ($slotIds->isEmpty()) {
            $slotIds = collect([(int) $request->replacement_time_slot_id]);
        }

        /** Setup-time validity: pending row + span intact (the same predicate). */
        $validity = app(ApprovalValidity::class)->evaluate($request);
        if (! $validity->valid) {
            return ['ok' => false, 'conflict_reason' => $validity->reason];
        }

        try {
            DB::transaction(function () use ($request, $decider, $reason, $slotIds): void {
                // Step 1 — the request-row lock (held for the WHOLE release).
                $locked = ReplacementRequest::query()->whereKey($request->id)->lockForUpdate()->first();

                if ($locked === null || (string) $locked->status !== 'pending') {
                    throw new RejectStaleException(ApprovalValidity::ALREADY_DECIDED);
                }

                /* The ordered lock, the pending check, the flips, and the link
                   delete live in one action now. This caller stays strict: a
                   drifted slot throws and nothing half-releases. */
                try {
                    (new ReleaseRequestSlots)($locked, true, function (TimeSlot $slot) use ($locked, $decider, $reason): void {
                        AuditLog::create([
                            'user_id' => $decider->id,
                            'action' => 'rejected',
                            'replacement_request_id' => $locked->id,
                            'time_slot_id' => (int) $slot->id,
                            'old_status' => 'pending',
                            'new_status' => 'available',
                            'details' => [
                                'decision' => 'rejected',
                                'reason' => $reason,
                            ],
                        ]);
                    });
                } catch (ReleaseDriftException $e) {
                    throw new RejectDriftException(
                        $e->slot === null
                            ? ApprovalValidity::ALREADY_DECIDED
                            : ApprovalValidity::notAvailableMessage(
                                (string) $e->slot->start_time,
                                (string) $e->slot->end_time,
                            ),
                    );
                }

                // Step 6 — the reject stamp (`approver_id` = the deciding PL).
                $locked->fill([
                    'status' => 'rejected',
                    'approver_id' => $decider->id,
                    'decided_at' => now(),
                    'rejection_reason' => $reason,
                ]);
                $locked->save();

                // Step 7 — summary audit (+ `time_slot_id = anchor` symmetry)
                // + per-flip audits.
                AuditLog::create([
                    'user_id' => $decider->id,
                    'action' => 'rejected',
                    'replacement_request_id' => $locked->id,
                    'time_slot_id' => (int) $locked->replacement_time_slot_id,
                    'old_status' => 'pending',
                    'new_status' => null,
                    'occ_validation_result' => 'success',
                    'details' => [
                        'decision' => 'rejected',
                        'reason' => $reason,
                        'slots' => $slotIds->values()->all(),
                    ],
                ]);

                // Step 9 — mails AFTER COMMIT (capture-at-queue-time: read the
                // PRE-release state internally).

                DB::afterCommit(function () use ($locked, $decider, $reason, $slotIds): void {
                    $this->queueMail($locked, $decider->name, $reason, $slotIds);
                });
            });
        } catch (RejectStaleException $e) {
            return ['ok' => false, 'conflict_reason' => $e->reason];
        } catch (RejectDriftException $e) {
            return ['ok' => false, 'conflict_reason' => $e->reason];
        }

        return ['ok' => true, 'conflict_reason' => null];
    }

    /**
     * Capture-at-QUEUE-TIME (spec notifications R1#2): the span facts ride
     * the pre-release state (the junction is being deleted by this txn —
     * the mail resolves its strings HERE, before enqueue).
     *
     * @param  Collection<int, int>  $slotIds
     */
    private function queueMail(ReplacementRequest $locked, string $deciderName, string $reason, $slotIds): void
    {
        $proposer = $locked->proposer;

        if ($proposer === null) {
            return; // orphaned row — nothing to notify
        }

        $anchor = TimeSlot::find((int) $locked->replacement_time_slot_id);
        $start = (string) ($slotIds->isNotEmpty() ? TimeSlot::find((int) $slotIds->first())->start_time ?? '' : $anchor?->start_time);
        $end = (string) ($slotIds->isNotEmpty() ? TimeSlot::find((int) $slotIds->last())->end_time ?? '' : $anchor?->end_time);
        $venueId = $slotIds->isNotEmpty() ? TimeSlot::find((int) $slotIds->first())->venue_id : $anchor?->venue_id;
        $venue = $venueId !== null ? Venue::find((int) $venueId) : null;
        $venueLabel = $venue !== null ? (string) $venue->room_code : '';

        /* The email also names the date, as in `Mon, 9 Nov 2026, 1:30 PM ~ 3:30 PM`. */
        $legacyTime = $start.' – '.$end;
        $semester = Semester::find((int) ($locked->classSession?->semester_id));
        $schedule = $legacyTime;
        if ($semester !== null && $anchor !== null && $start !== '' && $end !== '') {
            $schedule = app(ReplacementRequestMapper::class)->mailSchedule([
                'week' => (int) $anchor->week_number,
                'day' => (int) $anchor->day_of_week,
                'start' => (string) $start,
                'end' => (string) $end,
            ], Carbon::parse((string) $semester->start_date)) ?? $legacyTime;
        }

        Mail::to((string) $proposer->email)->queue(new ReplacementDecided(
            (int) $locked->id,
            (string) ($locked->classSession->module->module_code ?? ''),
            'rejected',
            $schedule,
            $venueLabel,
            $reason,
            $deciderName,
        ));

        /* The proposer's notification joins the same after-commit hook as the mail. */
        $sessionRow = $locked->classSession;
        app(NotificationEmitter::class)->requestDecided(
            $proposer,
            'rejected',
            (string) ($sessionRow?->module->module_code ?? ''),
            (string) ($sessionRow->session_type ?? ''),
            (int) $locked->id,
            (int) $locked->week_number,
            $deciderName,
            $reason,
        );
    }
}

/** Reject's case (a). */
final class RejectStaleException extends RuntimeException
{
    public function __construct(public readonly string $reason) {}
}

/** Reject's case (b). */
final class RejectDriftException extends RuntimeException
{
    public function __construct(public readonly string $reason) {}
}
