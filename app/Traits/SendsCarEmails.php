<?php

namespace App\Traits;

use App\Models\CarEmailLog;
use App\Models\CarRequest;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Provides two email-sending strategies:
 *
 * sendOnce()  — deduplicates via DB log; used for scheduled reminders (daily commands)
 * sendNow()   — fires immediately with no dedup; used for event-driven notifications
 */
trait SendsCarEmails
{
    /**
     * Queue an email only once per type/recipient/day.
     *
     * Deduplication is enforced via the car_email_logs table.
     * Intended for scheduled reminders where the same email must not fire twice in a day.
     */
    protected function sendOnce(
        CarRequest $car,
        string $emailType,
        string $recipientEmail,
        Mailable $mailable
    ): void {
        if (!$this->isValidEmail($recipientEmail, $emailType, $car->car_no)) {
            return;
        }

        $today = now()->toDateString();

        $alreadySent = CarEmailLog::where([
            'car_request_id'  => $car->id,
            'email_type'      => $emailType,
            'recipient_email' => $recipientEmail,
            'sent_date'       => $today,
        ])->exists();

        if ($alreadySent) {
            return;
        }

        try {
            Mail::to($recipientEmail)->queue($mailable);

            CarEmailLog::create([
                'car_request_id'  => $car->id,
                'email_type'      => $emailType,
                'recipient_email' => $recipientEmail,
                'sent_date'       => $today,
            ]);
        } catch (\Throwable $e) {
            Log::error('[CAR Email] Failed to queue email (sendOnce)', [
                'car_no'     => $car->car_no,
                'email_type' => $emailType,
                'email'      => $recipientEmail,
                'error'      => $e->getMessage(),
            ]);
        }
    }

    /**
     * Queue an email immediately with no deduplication.
     *
     * Intended for event-driven notifications (creation, updates, escalation, completion).
     * Caller is responsible for ensuring this is not called redundantly.
     */
    protected function sendNow(string $recipientEmail, Mailable $mailable, CarRequest $car, string $emailType): void
    {
        if (!$this->isValidEmail($recipientEmail)) {
            return;
        }

        $today = now()->toDateString();

        try {
            Mail::to($recipientEmail)->queue($mailable);
            CarEmailLog::create([
                'car_request_id'  => $car->id,
                'email_type'      => $emailType,
                'recipient_email' => $recipientEmail,
                'sent_date'       => $today,
            ]);
        } catch (\Throwable $e) {
            Log::error('[CAR Email] Failed to queue email (sendNow)', [
                'email' => $recipientEmail,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Validate an email address and log a warning if invalid.
     */
    private function isValidEmail(string $email, string $emailType = '', string $carNo = ''): bool
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return true;
        }

        Log::warning('[CAR Email] Invalid email skipped', array_filter([
            'email'      => $email,
            'email_type' => $emailType ?: null,
            'car_no'     => $carNo ?: null,
        ]));

        return false;
    }

    /**
     * Sanitize a string for use in email subject lines.
     * Prevents header injection via newline characters.
     */
    protected function sanitizeSubject(string $value): string
    {
        return str_replace(["\r", "\n", "\t"], ' ', trim($value));
    }
}
