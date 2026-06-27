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
 * Scenario 3: Sent to action owner when CAR has 4+ follow-ups (escalated).
 */
class CarEscalatedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels, SendsCarEmails;

    public int $tries   = 3;
    public int $backoff = 60;

    public function __construct(
        public CarRequest $car,
        public CarCorrectiveAction $action,
        public int $followUpCount
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->sanitizeSubject(
                "[Escalated] CAR #{$this->car->car_no} Has Been Escalated — Immediate Action Required"
            )
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.car.escalated');
    }
}
