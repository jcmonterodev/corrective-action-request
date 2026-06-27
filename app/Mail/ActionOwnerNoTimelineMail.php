<?php

namespace App\Mail;

use App\Models\CarRequest;
use App\Traits\SendsCarEmails;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Scenario 6: Sent to CAR creator daily for 3 days if action owner has not set a timeline date.
 */
class ActionOwnerNoTimelineMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, SendsCarEmails;

    public int $tries   = 3;
    public int $backoff = 60;

    public function __construct(
        public CarRequest $car,
        public int $dayNumber
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->sanitizeSubject(
                "[Reminder - Day {$this->dayNumber}] CAR #{$this->car->car_no} — Action Owner Has Not Set a Timeline"
            )
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.car.no-timeline-set');
    }
}
