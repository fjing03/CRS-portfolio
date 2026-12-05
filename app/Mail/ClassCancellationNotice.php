<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

final class ClassCancellationNotice extends Mailable implements ShouldQueue
{
    use Queueable;

    /** @param list<array{module: string, type: string, date: string, time: string, venue: string, replacement: bool}> $classes */
    public function __construct(public readonly array $classes) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: count($this->classes) === 1 ? 'Timetable update: Class cancelled' : 'Timetable update: Classes cancelled',
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.class-cancellation-notice');
    }
}
