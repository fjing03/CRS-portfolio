<?php

namespace App\Actions;

use App\Models\ClassSession;
use App\Models\User;

/**
 * Cancel the caller's own scheduled class for one week (FR 2.16): a
 * class_exceptions row frees the original block (the engine reads exceptions)
 * and the cancellation is audited with the true cause.
 *
 * The reason must be one of the 10 schema CHECK values; the unique
 * (class_session_id, week_number) index enforces one exception per occurrence.
 */
final class CancelClass
{
    public const REASONS = [
        'public_holiday',
        'annual_leave',
        'medical_leave',
        'official_event',
        'emergency_leave',
        'hospitalisation_leave',
        'maternity_leave',
        'compassionate_leave',
        'paternity_leave',
        'other',
    ];

    public static function validReason(string $reason): bool
    {
        return in_array($reason, self::REASONS, true);
    }

    /**
     * @return bool false on ownership violation (FR 2.11), invalid week/reason,
     *              or a duplicate exception for the same occurrence
     */
    public function __invoke(User $user, ClassSession $session, int $weekNumber, string $reason, ?string $otherDetail = null): bool
    {
        return $this->cancelWithReceipt($user, $session, $weekNumber, $reason, $otherDetail) !== null;
    }

    /** Return the written class exception ID, or null if the cancellation was refused. */
    public function cancelWithReceipt(User $user, ClassSession $session, int $weekNumber, string $reason, ?string $otherDetail = null): ?int
    {
        if ((int) $session->lecturer_id !== (int) $user->id) {
            return null;
        }

        if ($weekNumber < 1 || $weekNumber > 14 || ! in_array($reason, self::REASONS, true)) {
            return null;
        }

        /* Both entry points cancel through this action. Cancelling one class is the
           same action with a single item, so it also closes any request the
           occurrence holds. */
        $result = (new CancelClassBatch)(
            $user,
            [['session' => $session, 'week' => $weekNumber]],
            $reason,
            $otherDetail,
            enforceWindow: false,   // the page's own S5 guard owns this for one class
        );

        if (! $result['ok']) {
            return null;
        }

        $exceptionId = $result['cancelled'][0]['exception_id'];
        assert(is_int($exceptionId));

        return $exceptionId;
    }
}
