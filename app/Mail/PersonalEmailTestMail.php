<?php

namespace App\Mail;

use App\Models\Employee;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PersonalEmailTestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Employee $employee
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Email Test — CAR Automation'
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.profile.personal-email-test',
            with: [
                'car' => (object) ['id' => 0],
            ],
        );
    }
}
