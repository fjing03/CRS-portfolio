<?php

namespace App\Services;

use App\Models\ReplacementRequest;
use App\Models\TimeSlot;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Work out who actually holds each slot on the arrangement grid. A live request
 * beats a stale class ID, and a slot with no live claim is left to the class
 * geometry the caller already has.
 *
 *  owners  - slots proven to belong to exactly one active request, using the
 *            same strict proof as the release actions: a coherent linked run, or
 *            an anchor plus stored width when there are no links.
 *  cells   - each proven request's full run, not just its anchor or last cell.
 *  unknown - slots an active claim touches without proving them, such as a
 *            malformed run or two claims on one cell. These stay blocked with a
 *            neutral label: no guessed class name and no cancelled original.
 *
 * Read-only, and the strict proof runs once per request rather than per slot.
 */
final class ArrangementSlotHolders
{
    public function __construct(private readonly OriginalOccurrenceReservation $claims = new OriginalOccurrenceReservation) {}

    /**
     * Resolve the live ownership of every occupied/pending slot in the set.
     *
     * Discovery is threefold: the grid slots' junction links, the grid slots'
     * junction-less anchors, and the junction-less legacy claims whose anchor
     * sits OUTSIDE the grid input (a drifted-`available` anchor row) but on
     * the input's coordinate tuple — each discovered request is then proven
     * or refused through the SAME strict validator, never a divergent copy.
     *
     * @param  Collection<int, TimeSlot>  $slots  the grid's occupied/pending slots (one semester)
     * @return array{owners: array<int, int>, cells: array<int, list<array{slot_id: int, semester_id: int, week_number: int, day_of_week: int, venue_id: int, start_time: string, end_time: string, status: string, version: int, class_session_id: int|null}>>, unknownSlotIds: list<int>, requests: array<int, ReplacementRequest>}
     */
    public function resolve(Collection $slots): array
    {
        $empty = ['owners' => [], 'cells' => [], 'unknownSlotIds' => [], 'requests' => []];

        $slotIds = $slots->pluck('id')->map(fn ($id): int => (int) $id)->all();

        if ($slotIds === []) {
            return $empty;
        }

        $inputIds = array_fill_keys($slotIds, true);

        // 1. The live links on these slots. Each slot has at most one; a stray
        //    link refuses the claim.
        $touched = [];
        $candidateIds = [];

        $links = DB::table('replacement_request_slots as l')
            ->join('replacement_requests as r', 'r.id', '=', 'l.replacement_request_id')
            ->whereIn('l.time_slot_id', $slotIds)
            ->whereIn('r.status', ['pending', 'approved'])
            ->get(['l.time_slot_id', 'r.id']);

        foreach ($links as $link) {
            $slotId = (int) $link->time_slot_id;
            $requestId = (int) $link->id;
            $candidateIds[$requestId] = true;
            $touched[$slotId][$requestId] = true;
        }

        // 2. the junction-less anchor/span claims anchored on these slots —
        //    a proven fallback run's own first cell is one of them, so the
        //    anchor scopes the discovery without scanning every request.
        $anchored = ReplacementRequest::query()
            ->whereIn('status', ['pending', 'approved'])
            ->whereIn('replacement_time_slot_id', $slotIds)
            ->get(['id', 'replacement_time_slot_id']);

        foreach ($anchored as $request) {
            $requestId = (int) $request->id;
            $candidateIds[$requestId] = true;
            $touched[(int) $request->replacement_time_slot_id][$requestId] = true;
        }

        // 3. Claims with no links whose anchor is not one of the grid's rows. The
        //    grid only carries occupied and pending rows, so an anchor that became
        //    available would hide a claim whose remaining cells are still shown.
        //    Read the grid's semesters only, match on coordinates, and let the
        //    shared proof accept or refuse the claim like any other.
        $tuples = [];

        foreach ($slots as $slot) {
            $tuples[(int) $slot->week_number.'|'.(int) $slot->day_of_week.'|'.(int) $slot->venue_id] = true;
        }

        $strayAnchored = ReplacementRequest::query()
            ->whereIn('status', ['pending', 'approved'])
            ->whereIn('semester_id', $slots->pluck('semester_id')->unique()->map(fn ($id): int => (int) $id)->all())
            ->whereDoesntHave('requestSlots')
            ->with('replacementTimeSlot')
            ->get(['id', 'semester_id', 'replacement_time_slot_id']);

        foreach ($strayAnchored as $request) {
            $anchor = $request->replacementTimeSlot;

            if ($anchor === null) {
                continue;
            }

            $tuple = (int) $anchor->week_number.'|'.(int) $anchor->day_of_week.'|'.(int) $anchor->venue_id;

            if (! isset($tuples[$tuple])) {
                continue;
            }

            $candidateIds[(int) $request->id] = true;
            $touched[(int) $anchor->id][(int) $request->id] = true;
        }

        if ($candidateIds === []) {
            return $empty;
        }

        $requests = ReplacementRequest::query()
            ->with([
                'classSession.module',
                'classSession.venue',
                'classSession.lecturer.lecturer',
                'classSession.cohorts.programme',
            ])
            ->findMany(array_keys($candidateIds))
            ->keyBy(fn (ReplacementRequest $r): int => (int) $r->id);

        $proven = [];
        $unknown = [];
        $cells = [];

        foreach ($requests as $request) {
            $evidence = $this->claims->validateRequestClaim($request);

            if (! $evidence->isProven()) {
                // Malformed/contradictory/stale: the claim proves nothing
                // anywhere it touches — those cells go neutral, never guessed.
                foreach ($touched as $slotId => $requestIds) {
                    if (isset($requestIds[(int) $request->id])) {
                        $unknown[(int) $slotId] = true;
                    }
                }

                // the claim's own LANDING rows (the anchor plus every row at
                // the mapped span's coordinates): a refused fallback's
                // still-claim-state tail cells are touched evidence too —
                // they go neutral, never class geometry (S25).
                foreach ($evidence->landingSlotIds as $slotId) {
                    if (isset($inputIds[$slotId])) {
                        $unknown[$slotId] = true;
                    }
                }

                continue;
            }

            $cells[(int) $request->id] = $evidence->cells;

            foreach ($evidence->cells as $cell) {
                $proven[(int) $cell['slot_id']][(int) $request->id] = true;
            }
        }

        // One cell, one live owner: two proven claims contradict each other.
        $owners = [];

        foreach ($proven as $slotId => $requestIds) {
            $distinct = array_keys($requestIds);

            if (count($distinct) === 1) {
                $owners[$slotId] = (int) $distinct[0];
            } else {
                $unknown[$slotId] = true;
            }
        }

        // A cell carrying ANY ambiguous evidence stays neutral even when one
        // of the touching claims proved — the caller must never pick a side.
        foreach (array_keys($unknown) as $slotId) {
            unset($owners[$slotId]);
        }

        ksort($unknown);

        return [
            'owners' => $owners,
            'cells' => $cells,
            'unknownSlotIds' => array_map('intval', array_keys($unknown)),
            'requests' => $requests->all(),
        ];
    }
}
