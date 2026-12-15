<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Tell the proposing lecturer whether the request was approved or rejected.
 * Capture the schedule when queueing because rejection removes the slot links.
 */
final class ReplacementDecided extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly int $requestId,
        public readonly string $moduleCode,
        public readonly string $decision,
        public readonly string $replacementSchedule,
        public readonly string $replacementVenue,
        public readonly ?string $reason,
        public readonly string $decidedBy,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: sprintf('[CRS#%d] Your replacement request was %s — %s', $this->requestId, $this->decision, $this->moduleCode),
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'mail.replacement-decided',
            with: [
                'requestId' => $this->requestId,
                'moduleCode' => $this->moduleCode,
                'decision' => $this->decision,
                'replacementSchedule' => $this->replacementSchedule,
                'replacementVenue' => $this->replacementVenue,
                'reason' => $this->reason,
                'decidedBy' => $this->decidedBy,
            ],
        );
    }
}
