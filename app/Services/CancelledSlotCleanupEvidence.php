<?php

namespace App\Services;

use App\Models\ClassSession;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Decide whether a cancellation really happened for one class and week.
 *
 * A pair needs both: a cancellation audit that is not a maintenance receipt and
 * names a class and week, plus a current exception row for the same pair.
 *
 * Everything else is not evidence: an approval's `official_event` stamp with no
 * cancellation audit, this facility's own maintenance receipts, and legacy undo
 * rows. Contradictions are reported, never repaired: duplicate audits, an undo row
 * beside a live exception, a missing or duplicated exception, a reason mismatch, or
 * a vanished class row.
 *
 * Parsing and the maintenance and cancellation tests come from the shared evidence
 * helper, so display and cleanup read one rule. This class adds the cleanup-specific
 * parts: pair assembly, the stronger exclusions above, and skipping legacy receipts.
 */
final class CancelledSlotCleanupEvidence
{
    public const AUDIT_CANCELLATION = 'class_cancelled';

    public const AUDIT_UNDO = 'class_cancel_undone';

    /**
     * Every cancellation pair, sorted by class-session id then week.
     *
     * @return Collection<int, CancelledSlotCleanupPair>
     */
    public function pairs(): Collection
    {
        $rows = DB::table('audit_logs')
            ->whereIn('action', [self::AUDIT_CANCELLATION, self::AUDIT_UNDO])
            ->orderBy('id')
            ->get();

        $cancellations = [];
        $undos = [];

        foreach ($rows as $row) {
            $details = self::details($row);
            $identity = CancelledOccurrenceEvidence::pairFromDetails($details);

            if ($identity === null) {
                continue; // a legacy receipt without a readable pair identity proves nothing
            }

            $key = $identity['session'].':'.$identity['week'];

            if ($row->action === self::AUDIT_UNDO) {
                $undos[$key][] = (int) $row->id;

                continue;
            }

            if (CancelledOccurrenceEvidence::isMaintenanceDetails($details)) {
                continue; // this facility's own receipts are not cancellation evidence
            }

            $cancellations[$key][] = $row;
        }

        if ($cancellations === []) {
            return collect();
        }

        $sessionIds = [];

        foreach (array_keys($cancellations) as $key) {
            $sessionIds[] = (int) explode(':', (string) $key)[0];
        }

        $sessions = ClassSession::query()
            ->whereIn('id', $sessionIds)
            ->get()
            ->keyBy('id');

        $exceptions = DB::table('class_exceptions')
            ->whereIn('class_session_id', $sessionIds)
            ->orderBy('id')
            ->get()
            ->groupBy(fn ($row): string => ((int) $row->class_session_id).':'.((int) $row->week_number));

        $pairs = [];

        foreach ($cancellations as $key => $auditRows) {
            [$sessionId, $week] = explode(':', (string) $key);
            $sessionId = (int) $sessionId;
            $week = (int) $week;

            $auditIds = array_map(fn ($row): int => (int) $row->id, $auditRows);
            $details = self::details($auditRows[0]);
            $reason = (string) ($details['reason'] ?? '');

            $contradiction = null;

            if (count($auditRows) > 1) {
                $contradiction = 'duplicate_cancellation_audit';
            }

            if ($contradiction === null && isset($undos[$key])) {
                $contradiction = 'undo_evidence_present';
            }

            $exceptionRows = $exceptions->get($key, collect())->all();
            $exceptionId = null;
            $exceptionReason = null;

            if ($exceptionRows === []) {
                if ($contradiction === null) {
                    $contradiction = 'missing_current_exception';
                }
            } elseif (count($exceptionRows) > 1) {
                if ($contradiction === null) {
                    $contradiction = 'duplicate_exception';
                }
            } else {
                $exceptionId = (int) $exceptionRows[0]->id;
                $exceptionReason = (string) $exceptionRows[0]->reason;

                if ($reason !== '' && $reason !== $exceptionReason && $contradiction === null) {
                    $contradiction = 'reason_mismatch';
                }
            }

            $session = $sessions->get($sessionId);

            if ($session === null && $contradiction === null) {
                $contradiction = 'missing_session';
            }

            $pairs[] = new CancelledSlotCleanupPair(
                $sessionId,
                $session !== null ? (int) $session->semester_id : 0,
                $week,
                $reason,
                $auditIds,
                $undos[$key] ?? [],
                $exceptionId,
                $exceptionReason,
                $contradiction,
            );
        }

        usort($pairs, fn (CancelledSlotCleanupPair $a, CancelledSlotCleanupPair $b): int => [$a->classSessionId, $a->weekNumber] <=> [$b->classSessionId, $b->weekNumber]);

        return collect($pairs);
    }

    /**
     * The maintenance flag of a `class_cancelled` audit's details (truthy =
     * this facility's own receipt) — delegated to the shared generic
     * evidence service, never a second copy of the rule.
     *
     * @param  array<string, mixed>  $details
     */
    public static function isMaintenanceAuditDetails(array $details): bool
    {
        return CancelledOccurrenceEvidence::isMaintenanceDetails($details);
    }

    /**
     * The shared predicate on ONE audit row: a NON-maintenance,
     * identity-readable `class_cancelled` row — delegated to the shared
     * generic evidence service ({@see CancelledOccurrenceEvidence}). The
     * cleanup inventory reads raw `stdClass` rows from `audit_logs`.
     */
    public static function isUserCancellationAudit(\stdClass $audit): bool
    {
        return CancelledOccurrenceEvidence::isUserCancellationAudit((string) $audit->action, self::details($audit));
    }

    /**
     * The details JSON of a RAW `audit_logs` row (the query builder's
     * `stdClass`): PostgreSQL hands the `details` jsonb over as a JSON
     * string, and the decode is real runtime validation — an undecodable or
     * non-array payload is an empty map, never a cast lie.
     *
     * @return array<string, mixed>
     */
    public static function details(\stdClass $audit): array
    {
        $raw = $audit->details;

        if (is_array($raw)) {
            return $raw;
        }

        if (is_object($raw)) {
            return (array) $raw;
        }

        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }
}
