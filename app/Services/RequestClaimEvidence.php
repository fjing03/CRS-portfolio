<?php

namespace App\Services;

/**
 * The result of checking whether one request really holds the cells it claims.
 * Cancellation paths use it instead of a weaker copy of the same rules.
 *
 * Read-only. It answers three things:
 *
 *  - whether the claim's shape is coherent: linked cells in one semester, week,
 *    day, and room, contiguous, opened by the request's anchor, or the fallback
 *    anchor plus stored width placed inside the semester;
 *  - which cells the claim proves now, meaning their state matches the request:
 *    pending for a pending request, occupied for an approved one. A stale or
 *    contradicting cell is a refusal, because a release must never free a cell the
 *    request no longer holds;
 *  - which rows a lock must cover before re-deriving anything: the linked IDs, or
 *    the anchor plus every row at the mapped coordinates. Duplicate available rows
 *    on those coordinates join the lock set but never prove the claim.
 */
final class RequestClaimEvidence
{
    /**
     * @param  list<array{slot_id: int, semester_id: int, week_number: int, day_of_week: int, venue_id: int, start_time: string, end_time: string, status: string, version: int, class_session_id: int|null}>  $cells  the PROVEN cells, ascending by id (empty when refused)
     * @param  list<int>  $landingSlotIds  every row the claim's own receipt/span may touch, ascending
     * @param  string  $kind  `junction` or `fallback` — meaningful only when proven
     * @param  int|null  $refusalSlotId  the cell that carried the refusal, when one does (the caller attaches it to its own drift exception)
     */
    public function __construct(
        public readonly ?string $refusalReason,
        public readonly array $cells = [],
        public readonly array $landingSlotIds = [],
        public readonly string $kind = 'junction',
        public readonly ?int $refusalSlotId = null,
    ) {}

    /** True when the claim is fully coherent AND every cell is proven. */
    public function isProven(): bool
    {
        return $this->refusalReason === null;
    }

    /** The proven cells' slot ids, ascending — the release set.
     *
     * @return list<int>
     */
    public function provenSlotIds(): array
    {
        return array_map(fn (array $cell): int => (int) $cell['slot_id'], $this->cells);
    }
}
