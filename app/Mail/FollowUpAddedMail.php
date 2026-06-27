<?php

namespace App\Mail;

use App\Models\CarCorrectiveAction;
use App\Models\CarRequest;
use App\Traits\SendsCarEmails;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Scenario 7: Sent to all action owners when the CAR creator adds a follow-up.
 */
class FollowUpAddedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, SendsCarEmails;

    public int $tries   = 3;
    public int $backoff = 60;

    public function __construct(
        public CarRequest $car,
        public CarCorrectiveAction $action
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->sanitizeSubject(
                "[Follow-Up Added] CAR #{$this->car->car_no} — New Follow-Up Has Been Added"
            )
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.car.follow-up-added');
    }
}
