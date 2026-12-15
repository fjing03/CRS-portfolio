<?php

namespace App\Services;

use App\Models\TimeSlot;

final readonly class OCCResult
{
    private function __construct(
        public bool $success,
        public ?string $conflictReason,
        public ?TimeSlot $timeSlot,
        public ?string $failingStart = null,
        public ?string $failingEnd = null,
    ) {}

    public static function success(TimeSlot $slot): self
    {
        return new self(success: true, conflictReason: null, timeSlot: $slot);
    }

    /**
     * Keep this shape: the failing kind is set by the caller of the reservation,
     * because a raced cell always leaves a row behind.
     */
    public static function conflict(
        string $reason,
        ?TimeSlot $slot = null,
        ?string $failingStart = null,
        ?string $failingEnd = null,
    ): self {
        return new self(
            success: false,
            conflictReason: $reason,
            timeSlot: $slot,
            failingStart: $failingStart,
            failingEnd: $failingEnd,
        );
    }
}
