<?php

namespace App\Actions;

use App\Services\OriginalOccurrenceEntry;
use RuntimeException;

/**
 * The release refused, because the plan has a missing or ambiguous cell or a
 * conditional update lost its before-state race. The caller rolls back, so a
 * refused release never leaves a partial change.
 *
 * This class lives in its own file so loading order never matters.
 */
final class OriginalOccurrenceReleaseException extends RuntimeException
{
    public function __construct(public readonly string $reason, public readonly ?OriginalOccurrenceEntry $entry = null)
    {
        parent::__construct($entry === null
            ? 'Original occurrence release refused: '.$reason.'.'
            : 'Original occurrence release refused: '.$reason.' at '.$entry->startTime.'–'.$entry->endTime.'.');
    }
}
