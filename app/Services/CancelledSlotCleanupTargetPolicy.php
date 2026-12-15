<?php

namespace App\Services;

/**
 * Decide whether a cleanup may write to the given database. No database access, so
 * it can be unit tested against any target.
 *
 * Only the live database is allowed. A rehearsal is accepted on the testing
 * database with an explicit confirmation. Every other database fails closed. The
 * confirmed name must equal the connected database exactly.
 */
final class CancelledSlotCleanupTargetPolicy
{
    public const LIVE_TARGET = 'crs_portfolio_fresh';

    public const REHEARSAL_TARGET = 'crs_portfolio_testing';

    /** @return list<string> */
    public static function allowedTargets(): array
    {
        return [self::LIVE_TARGET, self::REHEARSAL_TARGET];
    }

    /**
     * null passes; otherwise the refusal reason. `$confirmedTarget` is the
     * operator's `--confirm-database` value (null when not given);
     * `$actualDatabase` is the live `current_database()` read.
     */
    public static function check(?string $confirmedTarget, string $actualDatabase): ?string
    {
        if ($confirmedTarget === null || trim($confirmedTarget) === '') {
            return 'missing_target_confirmation';
        }

        if (! in_array($actualDatabase, self::allowedTargets(), true)) {
            return 'disallowed_target:'.$actualDatabase;
        }

        if ($confirmedTarget !== $actualDatabase) {
            return 'target_mismatch:confirmed '.$confirmedTarget.' vs actual '.$actualDatabase;
        }

        return null;
    }
}
