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

class ActionOwnerNoTimelineReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, SendsCarEmails;

    public int $tries   = 3;
    public int $backoff = 60;

    public function __construct(
        public CarRequest $car,
        public Employee $actionOwner,
        public int $daysSinceCreation
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->sanitizeSubject(
                "[Action Required] CAR #{$this->car->car_no} — Please Set a Timeline for Your Corrective Action"
            )
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.car.action-owner-no-timeline-reminder');
    }
}
