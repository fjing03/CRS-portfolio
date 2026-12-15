<?php

namespace App\Services;

use App\Exceptions\OccurrenceWriteLockContended;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use LogicException;
use Throwable;

/**
 * Advisory locks that serialise writes to one class occurrence.
 *
 * The key is the source class session ID inside a fixed namespace. Submission
 * takes a session-level lock on its own connection outside a transaction and
 * releases it in a finally on that connection. Cancellation and approval take a
 * transaction-level lock inside their transaction. PostgreSQL keeps both kinds
 * in one lock space, so each side excludes the other on the same key.
 *
 * Both sides use try-locks and throw {@see OccurrenceWriteLockContended} instead
 * of waiting. The caller turns that into its usual refusal and rolls back; there
 * is no retry loop here.
 *
 * Driver values are normalised, because PostgreSQL may return a boolean as a
 * bool, as 't' or 'f', or as 0 or 1.
 *
 * If a session lock cannot be verified as released, the connection is closed. A
 * live but aborted transaction can still hold its session lock while refusing
 * every statement, so closing the backend guarantees PostgreSQL drops it.
 */
final class OccurrenceWriteLock
{
    /**
     * The fixed namespace for these locks: the letters CRSW as one integer, so
     * the value is stable and cannot collide with another feature's locks.
     */
    public const NAMESPACE = 0x43525357;

    /**
     * Try the SESSION-level advisory lock for one source class-session id on
     * the given connection (default = the application's own connection, the
     * one the submit path uses). Returns false without blocking when another
     * session or transaction already holds the key.
     */
    public function trySessionLock(int $sourceSessionId, ?string $connection = null): bool
    {
        return $this->tryOn(DB::connection($connection), $sourceSessionId);
    }

    /**
     * Release a session-level lock on the SAME connection it was taken on,
     * reporting whether the release was VERIFIED (`true` = the server
     * confirmed this session held and released the key).
     *
     * D4's fail-safe: a release failure does not prove the connection is
     * dropped (a live-but-aborted transaction can still hold the session
     * lock server-side), so every release that cannot be verified
     * DISCONNECTS the resolved connection — the backend dies and PostgreSQL
     * drops its locks — and `false` is returned. This method never throws
     * and never masks the caller's own outcome; a connection that already
     * dropped has released its session locks server-side, so the purge is
     * idempotent there.
     */
    public function releaseSessionLock(int $sourceSessionId, ?string $connection = null): bool
    {
        return $this->releaseOn(DB::connection($connection), $sourceSessionId);
    }

    /**
     * D4's submit-side scoped lock: acquire the session-level lock for the
     * source class-session id on the SAME connection the callback runs on,
     * run the callback while holding it, and release in a finally on that
     * same connection — the release happens on success, on an ordinary
     * refusal the callback returns, and on a thrown exception alike.
     *
     * The lock is transaction-independent (session-level), so the submit
     * path keeps its documented NO-outer-transaction structure and its
     * post-rollback audit/compensation contract untouched.
     *
     * The connection object is captured ONCE at acquisition and carried
     * through the finally — never re-resolved lazily by name, which could
     * hand back a different, freshly reconnected backend while the original
     * one still holds the lock server-side.
     *
     * @template TReturn
     *
     * @param  callable(): TReturn  $callback
     * @return TReturn
     *
     * @throws OccurrenceWriteLockContended BEFORE the callback runs — the
     *                                      caller maps it to its existing refusal; no write ever happened
     */
    public function runWithSessionLock(int $sourceSessionId, callable $callback, ?string $connection = null): mixed
    {
        $conn = DB::connection($connection);

        if (! $this->tryOn($conn, $sourceSessionId)) {
            throw new OccurrenceWriteLockContended($sourceSessionId);
        }

        try {
            return $callback();
        } finally {
            $this->releaseOn($conn, $sourceSessionId);
        }
    }

    /**
     * Take transaction-level locks for the given source sessions in ascending
     * order, inside the caller's own transaction. Repeated IDs are collapsed, so a
     * duplicate cannot contend with itself.
     *
     * Contention throws before any write, and the caller rolls back, which also
     * releases the locks already taken in that transaction. No waiting, no retry.
     *
     * @param  list<int>  $sourceSessionIds
     * @return true
     *
     * @throws LogicException when there is no active transaction, because a
     *                        transaction lock outside one protects nothing
     * @throws OccurrenceWriteLockContended on the first refused id
     */
    public function lockWithinTransaction(array $sourceSessionIds, ?string $connection = null): bool
    {
        $conn = DB::connection($connection);

        if ($conn->transactionLevel() === 0) {
            throw new LogicException(
                'OccurrenceWriteLock::lockWithinTransaction() requires an active database transaction (design D4).'
            );
        }

        $ids = array_values(array_unique(array_map('intval', $sourceSessionIds)));
        sort($ids);

        foreach ($ids as $sourceSessionId) {
            $row = $conn->selectOne(
                'SELECT pg_try_advisory_xact_lock(?, ?) AS acquired',
                [self::NAMESPACE, $sourceSessionId],
            );

            if (! $this->truthy($this->column($row, 'acquired'))) {
                throw new OccurrenceWriteLockContended($sourceSessionId);
            }
        }

        return true;
    }

    /**
     * The session-level acquisition against an ALREADY-RESOLVED connection —
     * the wrapper resolves once so acquisition and release always touch the
     * same backend session.
     */
    private function tryOn(Connection $conn, int $sourceSessionId): bool
    {
        $row = $conn->selectOne(
            'SELECT pg_try_advisory_lock(?, ?) AS acquired',
            [self::NAMESPACE, $sourceSessionId],
        );

        return $this->truthy($this->column($row, 'acquired'));
    }

    /**
     * The shared release body: the finally calls it with the CAPTURED
     * connection object, the public release path resolves once and
     * delegates to it.
     *
     * `true` only when the server confirms the key was released. A release
     * that throws, or whose result cannot be verified as a released key (a
     * definitive 'f' and an unusable driver shape are indistinguishable at
     * this boundary), purges the connection and returns `false` — never
     * returning a possibly-still-locked backend for reuse (D4), and never
     * masking the caller's own outcome: this method does not throw.
     */
    private function releaseOn(Connection $conn, int $sourceSessionId): bool
    {
        try {
            $row = $conn->selectOne(
                'SELECT pg_advisory_unlock(?, ?) AS released',
                [self::NAMESPACE, $sourceSessionId],
            );
        } catch (Throwable) {
            $this->purge($conn);

            return false;
        }

        if (! $this->truthy($this->column($row, 'released'))) {
            $this->purge($conn);

            return false;
        }

        return true;
    }

    /**
     * The D4 fail-safe purge: disconnect so the backend dies server-side and
     * PostgreSQL drops every session lock it held — the connection can never
     * be handed back for reuse with a stranded lock. Best-effort by design:
     * even a failing disconnect must not mask the caller's own exception
     * riding out of the enclosing finally (the worst case is the process
     * exit closing the backend).
     */
    private function purge(Connection $conn): void
    {
        try {
            $conn->disconnect();
        } catch (Throwable) {
            // the purge is best-effort; the backend closes with the process
        }
    }

    /**
     * Pull one named column out of whatever shape the PDO driver returned
     * (a stdClass row, a plain array, or something unusable), defaulting to
     * false rather than inventing an acquisition.
     */
    private function column(mixed $row, string $key): mixed
    {
        if (is_object($row)) {
            $values = (array) $row;

            return $values[$key] ?? false;
        }

        if (is_array($row)) {
            return $row[$key] ?? false;
        }

        return false;
    }

    /**
     * The boolean law: false/'f'/0/'false' are FALSE — never a truthy string.
     */
    private function truthy(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value === 1;
        }

        if (is_string($value)) {
            $normalised = strtolower(trim($value));

            return $normalised === 't' || $normalised === 'true' || $normalised === '1';
        }

        return false;
    }
}
