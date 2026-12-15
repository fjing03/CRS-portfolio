<?php

namespace App\Services;

/**
 * One cancellation pair: a real cancellation audit for a class and week, plus the
 * matching current exception row. The display side uses the same test to decide
 * whether a pair is cancelled.
 *
 * `contradiction` is null for a clean pair and otherwise carries why the pair is
 * excluded: duplicate audits, undo evidence, missing or multiple exceptions, a
 * reason mismatch, or a missing class row. A contradicted pair is reported, never
 * repaired.
 */
final class CancelledSlotCleanupPair
{
    /**
     * @param  list<int>  $auditIds  every non-maintenance `class_cancelled` audit id backing the pair, ascending
     * @param  list<int>  $undoAuditIds  every `class_cancel_undone` audit id attributable to the same pair (legacy undo rows — never source evidence; their presence contradicts a live exception)
     */
    public function __construct(
        public readonly int $classSessionId,
        public readonly int $semesterId,
        public readonly int $weekNumber,
        public readonly string $reason,
        public readonly array $auditIds,
        public readonly array $undoAuditIds,
        public readonly ?int $exceptionId,
        public readonly ?string $exceptionReason,
        public readonly ?string $contradiction,
    ) {}

    /** The stable occurrence identity key ('<session_id>:<week>'). */
    public function key(): string
    {
        return $this->classSessionId.':'.$this->weekNumber;
    }
}
