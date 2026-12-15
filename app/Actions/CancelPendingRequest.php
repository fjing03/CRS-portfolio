<?php

namespace App\Actions;

use App\Models\AuditLog;
use App\Models\ReplacementRequest;
use App\Models\TimeSlot;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Cancel the caller's own pending request. The slots return to available with a
 * version bump, the request becomes cancelled with the decision time, and the
 * change is audited.
 *
 * The release set is the request's linked slots; a legacy request without links
 * falls back to its anchor. Everything happens in one transaction, with the row
 * lock and an ordered slot lock. Each slot that actually changes gets a flip and
 * an audit row; a slot that already moved is skipped without an audit. The links
 * are then deleted, and the request and summary audit are written.
 */
final class CancelPendingRequest
{
    /**
     * @return bool false when the request does not exist, is not pending, or
     *              is not owned by the caller (FR 2.11 scoping)
     */
    public function __invoke(User $user, int $requestId): bool
    {
        $request = ReplacementRequest::query()->find($requestId);

        if ($request === null
            || $request->status !== 'pending'
            || (int) $request->proposer_id !== (int) $user->id) {
            return false;
        }

        DB::transaction(function () use ($request, $user): void {
            /* The release itself lives in one action now. This caller stays
               non-strict: a drifted slot is skipped without a flip or audit, and
               the per-slot audit wording stays here. */
            (new ReleaseRequestSlots)($request, false, function (TimeSlot $slot) use ($request, $user): void {
                AuditLog::create([
                    'user_id' => $user->id,
                    'action' => 'cancelled',
                    'replacement_request_id' => $request->id,
                    'time_slot_id' => $slot->id,
                    'old_status' => 'pending',
                    'new_status' => 'available',
                    'details' => ['cancelled_by' => 'proposer'],
                ]);
            });

            $request->fill([
                'status' => 'cancelled',
                'decided_at' => now(),
            ]);
            $request->save();

            AuditLog::create([
                'user_id' => $user->id,
                'action' => 'cancelled',
                'replacement_request_id' => $request->id,
                'time_slot_id' => $request->replacement_time_slot_id,
                'old_status' => 'pending',
                'new_status' => null,
                'details' => ['cancelled_by' => 'proposer'],
            ]);
        });

        return true;
    }
}
