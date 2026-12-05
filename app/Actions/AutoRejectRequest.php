<?php

namespace App\Actions;

use App\Mail\ReplacementDecided;
use App\Models\AuditLog;
use App\Models\ReplacementRequest;
use App\Models\Semester;
use App\Models\TimeSlot;
use App\Models\Venue;
use App\Services\ReplacementRequestMapper;
use App\Support\Notifications\NotificationEmitter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * The auto-reject rule's write leg (user brief "Auto-Reject Pending Requests",
 * 2026-11-06): a PENDING request whose proposed start sits within (or exactly)
 * 3 working hours of now is REJECTED by the system.
 *
 * The release family is `CancelPendingRequest`'s (the hardening that a
 * SYSTEM-driven sweep needs — it never throws, it skips drifted rows):
 * ordered slot locks → per-slot version-checked `pending→available` flip →
 * junction DELETE → the request stamp → audits. The difference is the STAMP:
 *
 *  - `status = 'rejected'` + the fixed system `rejection_reason`;
 *  - `approver_id` stays NULL — no human decided, so the row must not claim one
 *    (the queue prints "reviewedBy" from `approver_id`);
 *  - every audit row rides `action = 'rejected'` (the `audit_logs.action` CHECK
 *    has no system value and widening it would be a schema change on the demo
 *    DBs) with `details.auto = true`, and is attributed to the request's own
 *    PROPOSER — `audit_logs.user_id` is NOT NULL, and the honest subject of this
 *    transition is the lecturer whose window closed.
 *
 * The proposer gets an in-app notice and queued email after commit.
 */
final class AutoRejectRequest
{
    /** The stored reason — also the sentence the history/detail views print. */
    public const REASON = 'Automatically rejected — fewer than 3 working hours remained before the proposed start, so it could no longer be decided in time.';

    /** @return bool false when the row is gone or already decided (raced by a PL) */
    public function __invoke(int $requestId): bool
    {
        $request = ReplacementRequest::query()->find($requestId);

        if ($request === null || (string) $request->status !== 'pending') {
            return false;
        }

        $rejected = DB::transaction(function () use ($request): bool {
            // The request-row lock: a PL approving at the same instant wins or
            // loses cleanly, never half-releases.
            $locked = ReplacementRequest::query()->whereKey($request->id)->lockForUpdate()->first();

            if ($locked === null || (string) $locked->status !== 'pending') {
                return false;
            }

            // Capture the complete proposed span before release deletes its junction rows.
            $mapper = app(ReplacementRequestMapper::class);
            $span = $mapper->span($locked);

            /* 2026-11-11 (SDD cancel-whole-day, T1): the release lives in ONE
               action now. Auto-reject keeps its NON-STRICT policy — a drifted slot
               is skipped, no flip and no false audit row — and its own audit
               wording (user = the proposer, `auto: true`). */
            $freed = (new ReleaseRequestSlots)($locked, false, function (TimeSlot $slot) use ($locked): void {
                AuditLog::create([
                    'user_id' => (int) $locked->proposer_id,
                    'action' => 'rejected',
                    'replacement_request_id' => $locked->id,
                    'time_slot_id' => (int) $slot->id,
                    'old_status' => 'pending',
                    'new_status' => 'available',
                    'details' => ['decision' => 'rejected', 'auto' => true, 'reason' => self::REASON],
                ]);
            });

            $locked->fill([
                'status' => 'rejected',
                'approver_id' => null,
                'decided_at' => now(),
                'rejection_reason' => self::REASON,
            ]);
            $locked->save();

            AuditLog::create([
                'user_id' => (int) $locked->proposer_id,
                'action' => 'rejected',
                'replacement_request_id' => $locked->id,
                'time_slot_id' => (int) $locked->replacement_time_slot_id,
                'old_status' => 'pending',
                'new_status' => null,
                'details' => [
                    'decision' => 'rejected',
                    'auto' => true,
                    'reason' => self::REASON,
                    'slots' => $freed,
                ],
            ]);

            DB::afterCommit(function () use ($locked, $span, $mapper): void {
                $proposer = $locked->proposer;
                if ($proposer === null) {
                    return;
                }

                $session = $locked->classSession;
                $moduleCode = (string) ($session?->module->module_code ?? '');

                rescue(fn () => app(NotificationEmitter::class)->requestDecided(
                    $proposer,
                    'rejected',
                    $moduleCode,
                    (string) ($session->session_type ?? ''),
                    $locked->id,
                    $locked->week_number,
                    'System',
                    self::REASON,
                ));

                // A queue failure is reported, but must not stop the sweep.
                rescue(function () use ($proposer, $locked, $span, $mapper, $moduleCode): void {
                    $semester = Semester::find($locked->semester_id);
                    $schedule = $semester === null ? null : $mapper->mailSchedule($span, Carbon::parse((string) $semester->start_date));
                    $venue = $span === null ? null : Venue::find($span['venue_id']);

                    Mail::to((string) $proposer->email)->queue(new ReplacementDecided(
                        $locked->id,
                        $moduleCode,
                        'rejected',
                        $schedule ?? 'Unavailable',
                        (string) ($venue->room_code ?? 'Unavailable'),
                        self::REASON,
                        'System',
                    ));
                });
            });

            return true;
        });

        return $rejected;
    }
}
