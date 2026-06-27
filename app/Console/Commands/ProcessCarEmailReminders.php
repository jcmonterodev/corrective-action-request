<?php

namespace App\Console\Commands;

use App\Mail\ActionOwnerNoTimelineReminderMail;
use App\Mail\ActionOwnerNoTimelineMail;
use App\Mail\CarAssignedReminderMail;
use App\Mail\TimelineOverdueMail;
use App\Models\CarRequest;
use App\Traits\SendsCarEmails;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessCarEmailReminders extends Command
{
    use SendsCarEmails;

    protected $signature   = 'car:send-reminders';
    protected $description = 'Send all scheduled CAR email reminders (assigned, overdue, no-timeline)';

    public function handle(): void
    {
        $this->info('Processing CAR email reminders...');

        try {
            $this->remindAssignedActionOwners();
        } catch (\Throwable $e) {
            Log::error('[CAR Reminders] Scenario 1 failed: ' . $e->getMessage());
            $this->error('Scenario 1 error: ' . $e->getMessage());
        }

        try {
            $this->remindOverdueTimelines();
        } catch (\Throwable $e) {
            Log::error('[CAR Reminders] Scenario 2 failed: ' . $e->getMessage());
            $this->error('Scenario 2 error: ' . $e->getMessage());
        }

        try {
            $this->remindNoTimelineSet();
        } catch (\Throwable $e) {
            Log::error('[CAR Reminders] Scenario 6 failed: ' . $e->getMessage());
            $this->error('Scenario 6 error: ' . $e->getMessage());
        }

        try {
            $this->remindActionOwnerNoTimelineSet();
        } catch (\Throwable $e) {
            Log::error('[CAR Reminders] Scenario 7 failed: ' . $e->getMessage());
            $this->error('Scenario 7 error: ' . $e->getMessage());
        }
        $this->info('Done.');
    }

    private function remindAssignedActionOwners(): void
    {
        $this->info('  [1] Checking assigned action owner reminders...');

        $cars = CarRequest::with([
            'correctiveActions.actionOwner',
        ])
            ->where('created_at', '>=', now()->subDays(3)->startOfDay())
            ->whereIn('status', ['open', 'in-progress'])
            ->get();

        foreach ($cars as $car) {

            $daysSinceCreation = (int) $car->created_at->startOfDay()->diffInDays(now()->startOfDay());

            if ($daysSinceCreation < 1 || $daysSinceCreation > 3) {
                continue;
            }

            $owners = $car->correctiveActions
                ->pluck('actionOwner')
                ->filter(fn($owner) => $owner && !empty($owner->email))
                ->unique('id')
                ->values();
            #Log::info($owners);
            foreach ($owners as $employee) {

                $this->sendOnce(
                    car: $car,
                    emailType: "assigned_reminder_day_{$daysSinceCreation}",
                    recipientEmail: $employee->email,
                    mailable: new CarAssignedReminderMail($car, $employee, $daysSinceCreation)
                );

                $this->line("    → Sent assigned reminder (day {$daysSinceCreation}) to {$employee->email} for CAR #{$car->car_no}");
            }
        }
    }

    private function remindOverdueTimelines(): void
    {
        $this->info('  [2] Checking timeline overdue reminders...');

        $cars = CarRequest::with([
            'correctiveActions.actionOwner',
        ])
            ->whereIn('status', ['open', 'in-progress', 'escalated'])
            ->get();

        foreach ($cars as $car) {
            foreach ($car->correctiveActions as $action) {
                if (
                    empty($action->timeline) ||
                    ! $action->actionOwner ||
                    $action->status === 'completed'
                ) {
                    continue;
                }

                $employee     = $action->actionOwner; // already Employee
                $timelineDate = Carbon::parse($action->timeline)->startOfDay();
                $today        = now()->startOfDay();

                $daysUntilDue = (int) $today->diffInDays($timelineDate, false);

                if ($daysUntilDue < 0 || $daysUntilDue > 10) {
                    continue;
                }

                if (empty($employee->email)) {
                    continue;
                }

                $this->sendOnce(
                    car: $car,
                    emailType: "timeline_overdue_action_{$action->id}",
                    recipientEmail: $employee->email,
                    mailable: new TimelineOverdueMail($car, $action, $daysUntilDue)
                );

                $this->line("    → Sent timeline reminder ({$daysUntilDue} days left) to {$employee->email} for CAR #{$car->car_no}");
            }
        }
    }

    private function remindNoTimelineSet(): void
    {
        $this->info('  [6] Checking no-timeline-set reminders...');

        $cars = CarRequest::with(['creator', 'correctiveActions'])
            ->whereBetween('created_at', [
                now()->subDays(5)->startOfDay(),
                now()->subDays(3)->endOfDay(),
            ])
            ->whereIn('status', ['open', 'in-progress'])
            ->get();

        foreach ($cars as $car) {
            $hasActionWithNoTimeline = $car->correctiveActions
                ->whereNull('timeline')
                ->isNotEmpty();

            if (!$hasActionWithNoTimeline) {
                continue;
            }

            $creatorEmployee = $car->creator;

            if (empty($creatorEmployee?->email)) {
                Log::warning('[CAR Reminders] No-timeline: creator has no email', [
                    'car_no'     => $car->car_no,
                    'created_by' => $car->created_by,
                ]);
                continue;
            }

            $daysSinceCreation = (int) $car->created_at->startOfDay()->diffInDays(now()->startOfDay());

            if ($daysSinceCreation < 3 || $daysSinceCreation > 5) {
                continue;
            }

            $alertDay = $daysSinceCreation - 2;

            $this->sendOnce(
                car: $car,
                emailType: "no_timeline_day_{$alertDay}",
                recipientEmail: $creatorEmployee->email,
                mailable: new ActionOwnerNoTimelineMail($car, $alertDay)
            );

            $this->line("    → Sent no-timeline reminder (alert day {$alertDay}) to {$creatorEmployee->email} for CAR #{$car->car_no}");
        }
    }

    private function remindActionOwnerNoTimelineSet(): void
    {
        $this->info('  [7] Checking action owner no-timeline-set reminders (day 3+)...');

        $cars = CarRequest::with(['correctiveActions.actionOwner'])
            ->whereIn('status', ['open', 'in-progress'])
            ->where('created_at', '<=', now()->subDays(3)->endOfDay())
            ->get();

        foreach ($cars as $car) {
            $actionsWithNoTimeline = $car->correctiveActions
                ->whereNull('timeline')
                ->filter(fn($action) => $action->status !== 'completed');

            if ($actionsWithNoTimeline->isEmpty()) {
                continue;
            }

            $daysSinceCreation = (int) $car->created_at->startOfDay()->diffInDays(now()->startOfDay());

            $owners = $actionsWithNoTimeline
                ->pluck('actionOwner')
                ->filter(fn($owner) => $owner && !empty($owner->email))
                ->unique('id')
                ->values();
            $today = now()->toDateString();
            foreach ($owners as $employee) {
                $this->sendOnce(
                    car: $car,
                    emailType: "no_timeline_owner_{$today}_{$employee->id}",
                    recipientEmail: $employee->email,
                    mailable: new ActionOwnerNoTimelineReminderMail($car, $employee, $daysSinceCreation)
                );

                $this->line("    → Sent no-timeline owner reminder (day {$daysSinceCreation}) to {$employee->email} for CAR #{$car->car_no}");
            }
        }
    }
}
