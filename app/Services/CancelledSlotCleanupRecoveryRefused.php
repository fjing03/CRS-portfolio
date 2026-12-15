<?php

namespace App\Services;

use RuntimeException;

/**
 * The rehearsal refused everything, because at least one receipt cell drifted or
 * was reused, and no partial restore is allowed. The transaction rolls back
 * untouched, and the affected bookings are reported so the operator can decide.
 */
final class CancelledSlotCleanupRecoveryRefused extends RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct('Cancelled-slot recovery rehearsal refused with no partial restore: '.$reason.'.');
    }
}
