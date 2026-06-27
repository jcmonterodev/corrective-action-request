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
 * Scenario 5: Sent to CAR creator when all corrective actions are completed.
 */
class AllActionsCompletedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, SendsCarEmails;

    public int $tries   = 3;
    public int $backoff = 60;

    public function __construct(
        public CarRequest $car
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->sanitizeSubject(
                "[Completed] All Corrective Actions Completed for CAR #{$this->car->car_no}"
            )
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.car.all-actions-completed');
    }
}
