<?php

namespace App\Mail;

use App\Models\CarRequest;
use App\Models\User;
use App\Traits\SendsCarEmails;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Scenario 4 (Creator): Sent to CAR creator whenever any update is made to the CAR.
 */
class CarUpdatedCreatorMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, SendsCarEmails;

    public int $tries   = 3;
    public int $backoff = 60;

    public function __construct(
        public CarRequest $car,
        public User $updatedBy,
        public array $timelineChanges = [],
        public array $remarksChanges  = [],
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->sanitizeSubject(
                "[Updated] CAR #{$this->car->car_no} Has Been Updated"
            )
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.car.updated-creator');
    }
}
