<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\ReplacementRequest;
use App\Models\TimeSlot;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class OCCValidator
{
    /**
     * Reserve the entire block in one transaction. Lock cells in ID order and
     * check every status before changing any version. If a cell is unavailable,
     * commit only the conflict audit, including the first failing cell.
     *
     * If the slot updates, link inserts, or success audit fail, roll back the
     * block. Then try to write a conflict audit before rethrowing the error.
     *
     * @throws ModelNotFoundException
     * @throws RuntimeException
     */
    public function validateAndReserve(int $timeSlotId, int $userId, int $replacementRequestId, int $span = 1): OCCResult
    {
        try {
            return DB::transaction(function () use ($timeSlotId, $userId, $replacementRequestId, $span): OCCResult {
                $request = ReplacementRequest::query()->findOrFail($replacementRequestId);

                if ($request->status !== 'pending' || (int) $request->replacement_time_slot_id !== $timeSlotId) {
                    return $this->auditConflict($userId, $request, null, 'request_not_pending_or_slot_mismatch');
                }

                // Use a consistent lock order when requests overlap.
                $slotIds = $this->plannedSlotIds($timeSlotId, $span);

                $locked = TimeSlot::query()->whereIn('id', $slotIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

                // A cell can disappear between resolving the block and taking the locks.
                foreach ($slotIds as $slotId) {
                    if (! $locked->has($slotId)) {
                        throw new RuntimeException("occ_two_phase_row_gone:id={$slotId}");
                    }
                }

                $expectedVersions = [];
                foreach ($locked as $orderedSlot) {
                    $expectedVersions[$orderedSlot->id] = (int) $orderedSlot->version;
                }

                // Preserve the single-slot conflict code for callers that reserve one cell.
                $reason = $span > 1 ? 'span_overlap' : 'slot_not_available';

                $failing = null;
                foreach ($locked as $orderedSlot) {
                    if ($orderedSlot->status !== 'available') {
                        $failing = $orderedSlot;

                        break;
                    }
                }

                if ($failing !== null) {
                    // Return normally so the audit commits without changing any slots.
                    $this->auditConflict(
                        $userId,
                        $request,
                        $failing,
                        $reason,
                        (string) $failing->start_time,
                        (string) $failing->end_time
                    );

                    return OCCResult::conflict($reason, null, (string) $failing->start_time, (string) $failing->end_time);
                }

                foreach ($locked as $orderedSlot) {
                    $expectedVersion = $expectedVersions[$orderedSlot->id];
                    $affected = DB::update(
                        'UPDATE time_slots SET status = ?, version = ? WHERE id = ? AND version = ?',
                        ['pending', $expectedVersion + 1, $orderedSlot->id, $expectedVersion]
                    );

                    if ($affected === 0) {
                        throw new RuntimeException(
                            "occ_two_phase_flip_conflict:id={$orderedSlot->id};failing_slot_h:i:s={$orderedSlot->start_time}–{$orderedSlot->end_time}"
                        );
                    }

                    $orderedSlot->status = 'pending';
                    $orderedSlot->version = $expectedVersion + 1;
                }

                $now = now();
                foreach ($slotIds as $slotId) {
                    DB::table('replacement_request_slots')->insert([
                        'replacement_request_id' => $replacementRequestId,
                        'time_slot_id' => $slotId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                // Keep success audits in the transaction so a failure rolls back the slot links too.
                foreach ($locked as $orderedSlot) {
                    AuditLog::create([
                        'user_id' => $userId,
                        'action' => 'submitted',
                        'replacement_request_id' => $replacementRequestId,
                        'time_slot_id' => $orderedSlot->id,
                        'old_status' => 'available',
                        'new_status' => 'pending',
                        'occ_validation_result' => 'success',
                        'details' => ['version' => $expectedVersions[$orderedSlot->id]],
                    ]);
                }

                return OCCResult::success($locked->get($timeSlotId) ?? $locked->first());
            });
        } catch (RuntimeException $exception) {
            // Missing input models keep their original error and do not create a conflict audit.
            if ($exception instanceof ModelNotFoundException) {
                throw $exception;
            }

            // Add a post-rollback conflict audit for write failures or lock timeouts.
            $message = (string) $exception->getMessage();
            if (! str_starts_with($message, 'occ_two_phase_')) {
                $decorated = new RuntimeException(
                    "occ_two_phase_lock_timeout:id={$timeSlotId}",
                    0,
                    $exception
                );
                $exception = $decorated;
            }

            $this->postRollbackAudit($exception, $userId, $replacementRequestId);
            throw $exception;
        }
    }

    /**
     * Record the `concurrent_reserve_conflict` audit after rollback. Leave the
     * request reference null so deleting the failed request cannot remove it.
     * Include the failing slot details when the exception provides them.
     */
    private function postRollbackAudit(RuntimeException $original, int $userId, int $replacementRequestId): void
    {
        $message = (string) $original->getMessage();

        if (preg_match('/id=(\d+)/', $message, $m) === 1) {
            $failingSlotId = (int) $m[1];
        } else {
            $failingSlotId = null;
        }

        $failingStart = null;
        $failingEnd = null;
        if (preg_match('/failing_slot_h:i:s=([\d:]+)(?:–([\d:]+))?/', $message, $m) === 1) {
            $failingStart = $m[1];
            $failingEnd = ($m[2] ?? '') !== '' ? $m[2] : null;
        }

        try {
            AuditLog::create([
                'user_id' => $userId,
                'action' => 'submitted',
                'replacement_request_id' => null,
                'time_slot_id' => $failingSlotId,
                'old_status' => null,
                'new_status' => null,
                'occ_validation_result' => 'conflict',
                'details' => ['conflict_reason' => 'concurrent_reserve_conflict', 'failing_start' => $failingStart, 'failing_end' => $failingEnd],
            ]);
        } catch (\Throwable) {
            // An audit failure must not hide the original exception.
        }
    }

    /**
     * Resolve consecutive half-hour cells from the anchor. If the grid has a
     * gap, report the expected time of the missing cell.
     *
     * @return list<int>
     */
    private function plannedSlotIds(int $anchorId, int $span): array
    {
        $anchor = TimeSlot::query()->findOrFail($anchorId);

        $ids = [(int) $anchorId];
        $planned = Carbon::parse((string) $anchor->start_time);

        while (count($ids) < $span) {
            $planned = $planned->copy()->addMinutes(30);
            $plannedEnd = $planned->copy()->addMinutes(30);

            $next = TimeSlot::query()
                ->where('semester_id', $anchor->semester_id)
                ->where('week_number', $anchor->week_number)
                ->where('venue_id', $anchor->venue_id)
                ->where('day_of_week', $anchor->day_of_week)
                ->where('start_time', $planned->format('H:i:s'))
                ->first();

            if ($next === null) {
                throw new RuntimeException(
                    "occ_two_phase_span_gap:id={$anchorId};failing_slot_h:i:s={$planned->format('H:i:s')}–{$plannedEnd->format('H:i:s')}"
                );
            }

            $ids[] = (int) $next->id;
        }

        return $ids;
    }

    private function auditConflict(int $userId, ReplacementRequest $request, ?TimeSlot $slot, string $reason, ?string $failingStart = null, ?string $failingEnd = null): OCCResult
    {
        AuditLog::create([
            'user_id' => $userId,
            'action' => 'submitted',
            'replacement_request_id' => $request->id,
            'time_slot_id' => $slot?->id,
            'old_status' => null,
            'new_status' => null,
            'occ_validation_result' => 'conflict',
            'details' => ['conflict_reason' => $reason, 'failing_start' => $failingStart, 'failing_end' => $failingEnd],
        ]);

        return OCCResult::conflict($reason, $slot, $failingStart, $failingEnd);
    }
}
