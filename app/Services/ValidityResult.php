<?php

namespace App\Services;

/**
 * The result of a validity check: either valid, or a conflict that names the
 * reason. The mapper and the queue badge read it directly.
 */
final class ValidityResult
{
    private function __construct(
        public readonly bool $valid,
        public readonly ?string $reason = null,
    ) {}

    public static function valid(): self
    {
        return new self(true, null);
    }

    public static function conflict(string $reason): self
    {
        return new self(false, $reason);
    }
}
