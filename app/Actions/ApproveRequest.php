<?php

namespace App\Actions;

use App\Exceptions\OccurrenceWriteLockContended;
use App\Mail\ReplacementApprovalNotice;
use App\Mail\ReplacementDecided;
use App\Models\AuditLog;
use App\Models\ClassException;
use App\Models\ReplacementRequest;
use App\Models\Semester;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\ApprovalValidity;
use App\Services\OccurrenceMutationLocks;
use App\Services\OriginalOccurrenceEntry;
use App\Services\OriginalOccurrencePlan;
use App\Services\OriginalOccurrenceReservation;
use App\Services\ReplacementRequestMapper;
use App\Services\RequestClaimEvidence;
use App\Support\LocalTime;
use App\Support\Notifications\NotificationEmitter;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

/**
 * A Programme Leader can approve any pending request. Recheck the entire slot
 * claim under lock before changing either schedule. A partial approval rolls back.
 */
final class ApproveRequest
{
    /**
     * @return array{ok: bool, conflict_reason: string|null}
     */
    public function __invoke(User $decider, int $requestId, ?string $approverNote = null): array
    {
        $request = ReplacementRequest::query()->find($requestId);

        if ($request === null) {
            return $this->loser(ApprovalValidity::ALREADY_DECIDED);
        }

        $sourceSession = $request->classSession;
        $originalWeek = (int) $request->week_number;

        $anchorSlot = TimeSlot::find((int) $request->replacement_time_slot_id);

        // The original class session defines the lock scope. An orphaned request
        // cannot be approved without those locks.
        if ($sourceSession === null) {
            return $this->loser($this->refusalCopy(null, $anchorSlot));
        }

        $validity = app(ApprovalValidity::class)->evaluate($request);
        if (! $validity->valid) {
            return $this->loser($validity->reason);
        }

        // Check the claim before opening a transaction. Legacy requests without a
        // stored width or slot links claim only the anchor cell.
        $reservation = app(OriginalOccurrenceReservation::class);
        $provisional = $reservation->validateRequestClaim($request);

        if (! $provisional->isProven()) {
            return $this->loser($this->claimRefusalCopy($provisional, $anchorSlot));
        }

        try {
            DB::transaction(function () use ($request, $decider, $approverNote, $reservation, $provisional, $sourceSession, $originalWeek, $anchorSlot): void {
                // Lock the source session, related requests, then original and
                // replacement slots by ascending ID. Rebuild the release plan under
                // those locks and reject membership changes before any write.
                $plans = app(OccurrenceMutationLocks::class)->lock(
                    [['session' => $sourceSession, 'week' => $originalWeek]],
                    [(int) $request->id],
                );
                $plan = $plans[((int) $sourceSession->id).':'.$originalWeek] ?? null;

                if (! $plan instanceof OriginalOccurrencePlan) {
                    // Without the expected plan, the original slots cannot be released safely.
                    throw new SpanDriftException($this->refusalCopy(null, $anchorSlot));
                }

                $locked = ReplacementRequest::query()->whereKey($request->id)->lockForUpdate()->first();

                if ($locked === null || (string) $locked->status !== 'pending') {
                    throw new StaleDecisionException(ApprovalValidity::ALREADY_DECIDED);
                }

                // If the source or the requested range changed, these locks may
                // protect a different set of slots. Refuse before writing.
                $provisionalSpan = $request->replacement_span === null ? null : (int) $request->replacement_span;
                $lockedSpan = $locked->replacement_span === null ? null : (int) $locked->replacement_span;

                if ((int) $locked->class_session_id !== (int) $request->class_session_id
                    || (int) $locked->semester_id !== (int) $request->semester_id
                    || (int) $locked->week_number !== (int) $request->week_number
                    || (int) $locked->replacement_time_slot_id !== (int) $request->replacement_time_slot_id
                    || $lockedSpan !== $provisionalSpan
                ) {
                    throw new SpanDriftException($this->refusalCopy(null, $anchorSlot));
                }

                // Prove the same complete claim under the locks before changing any slot.
                $live = $reservation->validateRequestClaim($locked);

                if (! $live->isProven()) {
                    throw new SpanDriftException($this->claimRefusalCopy($live, $anchorSlot));
                }

                if ($live->kind !== $provisional->kind
                    || $live->provenSlotIds() !== $provisional->provenSlotIds()
                    || $live->landingSlotIds !== $provisional->landingSlotIds) {
                    throw new SpanDriftException($this->refusalCopy(null, $anchorSlot));
                }

                // Name the missing cell rather than approve part of a block.
                $this->assertClaimCoversTheStoredWidth($locked, $live, $anchorSlot);

                // Refuse before updating the replacement slots if the original
                // occurrence is missing a cell or ownership is ambiguous.
                if ($plan->hasRefusal()) {
                    throw new SpanDriftException($this->refusalCopy($plan->firstRefusingEntry(), $anchorSlot));
                }

                // The slots are already locked in ID order. Require the expected
                // version and claim state for every update.
                $provenIds = $live->provenSlotIds();

                foreach ($live->cells as $cell) {
                    $affected = DB::update(
                        'UPDATE time_slots SET status = ?, version = ? WHERE id = ? AND version = ? AND status = ?',
                        ['occupied', $cell['version'] + 1, $cell['slot_id'], $cell['version'], 'pending'],
                    );

                    if ($affected === 0) {
                        throw new SpanDriftException(
                            ApprovalValidity::notAvailableMessage(
                                (string) $cell['start_time'],
                                (string) $cell['end_time'],
                            ),
                        );
                    }
                }

                // Keep existing slot links. Do not invent links for anchor-only requests.
                $locked->fill([
                    'status' => 'approved',
                    'approver_id' => $decider->id,
                    'decided_at' => now(),
                ]);
                $locked->save();

                foreach ($provenIds as $slotId) {
                    AuditLog::create([
                        'user_id' => $decider->id,
                        'action' => 'approved',
                        'replacement_request_id' => $locked->id,
                        'time_slot_id' => (int) $slotId,
                        'old_status' => 'pending',
                        'new_status' => 'occupied',
                        'details' => [
                            'decision' => 'approved',
                        ],
                    ]);
                }

                $details = [
                    'decision' => 'approved',
                    'slots' => $provenIds,
                ];
                if ($approverNote !== null && trim($approverNote) !== '') {
                    $details['approver_note'] = trim((string) $approverNote);
                }

                // Release the original slots before writing the summary audit so
                // the audit includes the release result.
                $released = $this->releaseOriginalThroughPlan($locked, $plan, $details);

                AuditLog::create([
                    'user_id' => $decider->id,
                    'action' => 'approved',
                    'replacement_request_id' => $locked->id,
                    'time_slot_id' => (int) $locked->replacement_time_slot_id,
                    'old_status' => 'pending',
                    'new_status' => 'occupied',
                    'occ_validation_result' => 'success',
                    'details' => $details,
                ]);

                // A rolled-back approval must not send mail or create notifications.
                DB::afterCommit(function () use ($locked, $decider, $details, $released): void {
                    $this->queueDecidedMail($locked, $decider->name, $details);
                    $this->queueCohortMail($locked, $released);
                });
                // Notify the class owner once, then notify students by cohort.
                DB::afterCommit(function () use ($locked, $decider): void {
                    $session = $locked->classSession;
                    if ($session === null) {
                        return;
                    }
                    $proposer = $locked->proposer;
                    if ($proposer !== null) {
                        app(NotificationEmitter::class)->replacementConfirmed(
                            $proposer,
                            $session,
                            (int) $locked->id,
                            (int) $locked->week_number,
                            (string) $decider->name,
                        );
                    }
                    foreach ($session->cohorts as $cohort) {
                        app(NotificationEmitter::class)->approvalNotice(
                            $session,
                            $cohort->students()->with('user')->get(),
                            (int) $locked->id,
                            (int) $locked->week_number,
                        );
                    }
                });
            });
        } catch (StaleDecisionException $e) {
            return $this->loser($e->reason);
        } catch (SpanDriftException $e) {
            return $this->loser($e->reason);
        } catch (OccurrenceWriteLockContended) {
            // The queue treats this result as a signal to refresh and retry.
            return $this->loser(ApprovalValidity::ALREADY_DECIDED);
        } catch (OriginalOccurrenceReleaseException $e) {
            return $this->loser($this->refusalCopy($e->entry, $anchorSlot));
        }

        return ['ok' => true, 'conflict_reason' => null];
    }

    /**
     * Use the release plan captured under lock before approving the replacement.
     * Preserve existing cancellation reasons and never free request-held slots,
     * including overlapping slots held by this request. Report source rows outside
     * the original occurrence without releasing them.
     *
     * @param  array<string, mixed>  $details  Includes the release result on return.
     * @return array<int, int> the freed slot ids (receipt order, slot id ascending)
     */
    private function releaseOriginalThroughPlan(ReplacementRequest $locked, OriginalOccurrencePlan $plan, array &$details): array
    {
        $exceptionExisted = ClassException::query()
            ->where('class_session_id', (int) $locked->class_session_id)
            ->where('week_number', $plan->weekNumber)
            ->exists();

        $stamped = false;

        if (! $exceptionExisted) {
            ClassException::create([
                'class_session_id' => (int) $locked->class_session_id,
                'week_number' => $plan->weekNumber,
                'reason' => 'official_event',
            ]);
            $stamped = true;
        }

        $receipt = app(ReleaseOriginalOccurrenceSlots::class)($plan);

        $freed = array_map(
            static fn (array $cell): int => (int) $cell['slot_id'],
            $receipt->changed,
        );

        $details['original_release'] = [
            'class_session_id' => (int) $locked->class_session_id,
            'week_number' => $plan->weekNumber,
            'exception_stamped' => true,
            'exception_created_here' => $stamped,
            'freed_slots' => $freed,
            'cells' => $receipt->changed,
            'no_ops' => $receipt->noOps,
            'out_of_range' => $plan->outOfRange,
        ];

        return $freed;
    }

    /**
     * Report the affected original cell if known; otherwise use the requested anchor time.
     */
    private function refusalCopy(?OriginalOccurrenceEntry $entry, ?TimeSlot $anchor): string
    {
        if ($entry !== null) {
            return ApprovalValidity::notAvailableMessage($entry->startTime, $entry->endTime);
        }

        return ApprovalValidity::notAvailableMessage(
            $anchor !== null ? (string) $anchor->start_time : '',
            $anchor !== null ? (string) $anchor->end_time : '',
        );
    }

    /**
     * Use the requested anchor time if the refused claim has no readable cell.
     */
    private function claimRefusalCopy(RequestClaimEvidence $evidence, ?TimeSlot $anchor): string
    {
        $row = $evidence->refusalSlotId !== null ? TimeSlot::find($evidence->refusalSlotId) : null;

        if ($row !== null) {
            return ApprovalValidity::notAvailableMessage((string) $row->start_time, (string) $row->end_time);
        }

        return $this->refusalCopy(null, $anchor);
    }

    /**
     * Check the stored width, or the width reconstructed from the anchor when
     * there are no slot links. A legacy request without a stored width uses one cell.
     */
    private function assertClaimCoversTheStoredWidth(ReplacementRequest $locked, RequestClaimEvidence $live, ?TimeSlot $anchor): void
    {
        if ($live->kind === 'junction') {
            $span = $locked->replacement_span;

            if ($span !== null && count($live->provenSlotIds()) !== (int) $span) {
                $cells = $live->cells;
                usort($cells, fn (array $a, array $b): int => strcmp((string) $a['start_time'], (string) $b['start_time']));
                $first = $cells[0] ?? null;

                throw new SpanDriftException($first !== null
                    ? ApprovalValidity::notAvailableMessage((string) $first['start_time'], (string) $first['end_time'])
                    : $this->refusalCopy(null, $anchor));
            }

            return;
        }

        $mapped = app(ReplacementRequestMapper::class)
            ->spanFromAnchor($locked->replacementTimeSlot, $locked->replacement_span);

        if ($mapped === null) {
            throw new SpanDriftException($this->refusalCopy(null, $anchor));
        }

        $provenStarts = [];

        foreach ($live->cells as $cell) {
            $provenStarts[(string) $cell['start_time']] = true;
        }

        $runStart = Carbon::parse((string) $mapped['start']);

        for ($k = 0; $k < (int) $mapped['count']; $k++) {
            $coordinate = $runStart->copy()->addMinutes($k * 30);

            if (! isset($provenStarts[$coordinate->format('H:i:s')])) {
                throw new SpanDriftException(ApprovalValidity::notAvailableMessage(
                    $coordinate->format('H:i:s'),
                    $coordinate->copy()->addMinutes(30)->format('H:i:s'),
                ));
            }
        }
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function queueDecidedMail(ReplacementRequest $locked, string $deciderName, array $details): void
    {
        $proposer = $locked->proposer;

        if ($proposer === null) {
            return;
        }

        // Snapshot the decision details so the mail worker does not need slot links.
        $mapper = app(ReplacementRequestMapper::class);
        $span = $mapper->replacementStrings($locked, LocalTime::today());

        $mailSpan = $mapper->span($locked);
        $semester = Semester::find((int) ($locked->classSession?->semester_id));
        $schedule = $mailSpan !== null && $semester !== null
            ? ($mapper->mailSchedule($mailSpan, Carbon::parse((string) $semester->start_date)) ?? ($span['time'] ?? ''))
            : ($span['time'] ?? '');

        Mail::to((string) $proposer->email)->queue(new ReplacementDecided(
            (int) $locked->id,
            (string) ($locked->classSession->module->module_code ?? ''),
            'approved',
            $schedule,
            $span['venue'] ?? '',
            null,
            $deciderName,
        ));
    }

    /**
     * @param  array<int, int>  $freedSlots
     */
    private function queueCohortMail(ReplacementRequest $locked, array $freedSlots): void
    {
        $session = $locked->classSession;

        if ($session === null) {
            return;
        }

        $mapper = app(ReplacementRequestMapper::class);
        $span = $mapper->replacementStrings($locked, LocalTime::today());

        $mailSpan = $mapper->span($locked);
        $semester = Semester::find((int) ($session->semester_id));
        $mailDate = $mailSpan !== null && $semester !== null
            ? $mapper->mailDate($mailSpan, Carbon::parse((string) $semester->start_date))
            : ($span['date'] ?? '');
        $mailTime = $mailSpan !== null ? $mapper->mailTime($mailSpan) : ($span['time'] ?? '');

        foreach ($session->cohorts as $cohort) {
            DB::afterCommit(function () use ($cohort, $locked, $span, $mailDate, $mailTime): void {
                $students = $cohort->students()->with('user')->get();

                foreach ($students as $student) {
                    $user = $student->user;

                    if ($user !== null && $user->email !== '') {
                        Mail::to((string) $user->email)->queue(new ReplacementApprovalNotice(
                            (int) $locked->id,
                            (string) ($locked->classSession->module->module_code ?? ''),
                            (string) ($cohort->programme->programme_code ?? ''),
                            $mailDate,
                            $mailTime,
                            $span['venue'] ?? '',
                        ));
                    }
                }
            });
        }
    }

    /** @return array{ok: false, conflict_reason: string} */
    private function loser(string $reason): array
    {
        return ['ok' => false, 'conflict_reason' => $reason];
    }
}

/** The request is no longer pending. */
final class StaleDecisionException extends RuntimeException
{
    public function __construct(public readonly string $reason) {}
}

/** A slot in the requested block disappeared or changed state or version. */
final class SpanDriftException extends RuntimeException
{
    public function __construct(public readonly string $reason) {}
}
