<?php

namespace App\Mail;

use App\Models\CarRequest;
use App\Models\Employee;
use App\Traits\SendsCarEmails;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Scenario 1: Sent to action owner daily for 3 days after CAR creation.
 */
class CarAssignedReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, SendsCarEmails;

    public int $tries   = 3;
    public int $backoff = 60;

    public function __construct(
        public CarRequest $car,
        public Employee $actionOwner,
        public int $dayNumber
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->sanitizeSubject(
                "[Reminder - Day {$this->dayNumber}] Action Required: CAR #{$this->car->car_no} Assigned to You"
            )
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.car.assigned-reminder');
    }
}
