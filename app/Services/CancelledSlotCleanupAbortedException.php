<?php

namespace App\Services;

use RuntimeException;

/**
 * The apply stopped before writing anything. A scoped input changed since the plan
 * was approved, a planned row vanished, the fingerprint drifted, the target moved,
 * or a cell lost its before-state race. The caller rolls back, so an aborted plan
 * leaves no partial change and needs a fresh dry run and approval.
 */
final class CancelledSlotCleanupAbortedException extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct('Cancelled-slot cleanup aborted before any write: '.$reason.'.');
    }
}
