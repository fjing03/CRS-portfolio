<?php

namespace App\Services;

/**
 * One cancellation pair prepared for the cleanup: its evidence, the planner's
 * classification of the whole occurrence, whether it is included, and the facts
 * the fingerprint covers.
 *
 * `included` is true only for a clean occurrence with no ambiguity. Everything
 * else is excluded as a whole, with its reason: contradictory evidence, a refused
 * plan, or a missing class row. A release may touch only the original cells of an
 * included occurrence.
 */
final class CancelledSlotCleanupOccurrence
{
    /**
     * @param  OriginalOccurrencePlan|null  $plan  the shared planner's classification; null only when the session row is gone
     * @param  array<string, mixed>  $facts  the scoped raw facts (session, exceptions, audits, slots, requests, junctions) hashed by the fingerprint
     */
    public function __construct(
        public readonly CancelledSlotCleanupPair $pair,
        public readonly ?OriginalOccurrencePlan $plan,
        public readonly bool $included,
        public readonly ?string $exclusionReason,
        public readonly array $facts = [],
    ) {}

    /** The stable occurrence identity key ('<session_id>:<week>'). */
    public function key(): string
    {
        return $this->pair->key();
    }
}
