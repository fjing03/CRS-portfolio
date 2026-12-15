<?php

namespace App\Actions;

/**
 * What an original-occurrence release changed, what it skipped, and each cell's
 * before and after values. The caller embeds it in its own audit row rather than
 * adding a new audit type.
 *
 * This class lives in its own file so loading order never matters.
 */
final class OriginalOccurrenceReleaseReceipt
{
    /**
     * @param  list<array{slot_id: int, start_time: string, end_time: string, before: array{status: string, class_session_id: int|null, version: int}, after: array{status: string, class_session_id: int|null, version: int}}>  $changed  each flipped cell's before/after identity/status/owner/version
     * @param  list<array{slot_id: int|null, start_time: string, end_time: string, reason: string, duplicate_slot_ids: list<int>, held_by_request_id: int|null}>  $noOps  available/protected cells with their reason (duplicates and live owners named)
     */
    public function __construct(
        public readonly int $classSessionId,
        public readonly int $weekNumber,
        public readonly array $changed,
        public readonly array $noOps,
    ) {}

    /** The release changed nothing — every cell was already available or protected. */
    public function isNoOp(): bool
    {
        return $this->changed === [];
    }
}
