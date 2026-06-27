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
use Illuminate\Support\Str;

/**
 * Scenario 2: Sent to action owner daily during the 10-day window before timeline is overdue.
 */
class TimelineOverdueMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, SendsCarEmails;

    public int $tries   = 3;
    public int $backoff = 60;

    public function __construct(
        public CarRequest $car,
        public CarCorrectiveAction $action,
        public int $daysUntilDue
    ) {}

    public function envelope(): Envelope
    {
        $days = Str::plural('Day', $this->daysUntilDue);

        $subject = $this->daysUntilDue === 0
            ? "[Due Today] CAR #{$this->car->car_no} — Timeline Due Today"
            : "[Action Needed] CAR #{$this->car->car_no} — Timeline Due in {$this->daysUntilDue} {$days}";

        return new Envelope(subject: $this->sanitizeSubject($subject));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.car.timeline-overdue');
    }
}
