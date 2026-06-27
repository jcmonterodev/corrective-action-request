<?php

namespace App\Services;

use App\Mail\AllActionsCompletedMail;
use App\Mail\CarAssignedReminderMail;
use App\Mail\CarEscalatedMail;
use App\Mail\CarUpdatedActionOwnerMail;
use App\Mail\CarUpdatedCreatorMail;
use App\Mail\FollowUpAddedMail;
use App\Models\CarRequest;
use App\Models\Employee;
use App\Traits\SendsCarEmails;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Log;

/**
 * Central service for all CAR email notifications.
 *
 * Scheduled reminders (Scenarios 1, 2, 6) are handled by ProcessCarEmailReminders command.
 * Event-driven emails (Scenarios 3, 4, 5, 7) are called from controllers via this service.
 *
 * Scenario 1 — Action owner notified immediately on CAR creation
 * Scenario 3 — Action owner notified when CAR is escalated (4+ outstanding follow-ups)
 * Scenario 4 — Action owner notified when CAR is updated (CarRequestController only)
 * Scenario 5 — Creator notified when all corrective actions are completed
 * Scenario 7 — Action owners notified when a new follow-up is added
 * Scenario 8 — Creator notified when action owner updates timeline or remarks (MyActionController only)
 */
class CarEmailService
{
    use SendsCarEmails;

    // -------------------------------------------------------------------------
    // Scenario 1: Notify each action owner immediately on CAR creation
    // Called from: CarRequestController::store()
    // -------------------------------------------------------------------------
    public function notifyActionOwnersOnCreation(CarRequest $car): void
    {
        $car->loadMissing('correctiveActions.actionOwner');

        $car->correctiveActions
            ->pluck('actionOwner')
            ->filter(fn(Employee $owner) => !empty($owner?->email))
            ->unique('id')
            ->each(function (Employee $owner) use ($car) {
                $this->sendNow(
                    recipientEmail: $owner->email,
                    mailable: new CarAssignedReminderMail($car, $owner, 0),
                    car: $car,
                    emailType: "Notify Action Owners On Creation",
                );
            });
    }

    // -------------------------------------------------------------------------
    // Scenario 3: Notify action owners when CAR is escalated (4+ outstanding follow-ups)
    // Called from: CarRequestController::update()
    // -------------------------------------------------------------------------
    public function notifyEscalated(CarRequest $car): void
    {
        $car->loadMissing('correctiveActions.actionOwner');

        $followUpCount = $car->followUps()->count();

        $car->correctiveActions
            ->filter(fn($action) => !empty($action->actionOwner?->email))
            ->unique(fn($action) => $action->actionOwner->id)
            ->each(function ($action) use ($car, $followUpCount) {
                $this->sendNow(
                    recipientEmail: $action->actionOwner->email,
                    mailable: new CarEscalatedMail($car, $action, $followUpCount),
                    car: $car,
                    emailType: "Notify Action Owners for Escalated CAR",
                );
            });
    }

    // -------------------------------------------------------------------------
    // Scenario 4: Notify action owners when a CAR is updated by an admin/creator
    // Called from: CarRequestController::update()
    // -------------------------------------------------------------------------
    public function notifyActionOwnersOnUpdate(CarRequest $car, ?Authenticatable $updatedBy): void
    {
        if (!$updatedBy) {
            return;
        }

        $car->loadMissing('correctiveActions.actionOwner');

        $car->correctiveActions
            ->filter(fn($action) => !empty($action->actionOwner?->email))
            ->unique(fn($action) => $action->actionOwner->id)
            ->each(function ($action) use ($car, $updatedBy) {
                $this->sendNow(
                    recipientEmail: $action->actionOwner->email,
                    mailable: new CarUpdatedActionOwnerMail($car, $updatedBy, $action->actionOwner),
                    car: $car,
                    emailType: "Notify Action Owners when CAR is Updated by Creator",
                );
            });
    }

    // -------------------------------------------------------------------------
    // Scenario 5: Notify creator when all corrective actions are completed
    // Called from: CarRequestController::update(), MyActionController::update()
    // -------------------------------------------------------------------------
    public function notifyCreatorOnCompletion(CarRequest $car): void
    {
        $car->loadMissing('creator');

        $creator = $car->creator;

        if (empty($creator?->email)) {
            Log::warning('[CAR Email] Completion notify: creator has no email', [
                'car_no' => $car->car_no,
            ]);
            return;
        }

        $this->sendNow(
            recipientEmail: $creator->email,
            mailable: new AllActionsCompletedMail($car),
            car: $car,
            emailType: "Notify Creator when all Corrective Action is Completed",
        );
    }

    // -------------------------------------------------------------------------
    // Scenario 7: Notify action owners when a new follow-up is added
    // Called from: CarRequestController::update()
    // -------------------------------------------------------------------------
    public function notifyFollowUpAdded(CarRequest $car): void
    {
        $car->loadMissing('correctiveActions.actionOwner');

        $car->correctiveActions
            ->filter(fn($action) => !empty($action->actionOwner?->email))
            ->unique(fn($action) => $action->actionOwner->id)
            ->each(function ($action) use ($car) {
                $this->sendNow(
                    recipientEmail: $action->actionOwner->email,
                    mailable: new FollowUpAddedMail($car, $action),
                    car: $car,
                    emailType: "Notify Action Owners when CAR has new follow-up",
                );
            });
    }

    // -------------------------------------------------------------------------
    // Scenario 8: Notify creator when action owner updates timeline or remarks
    // Called from: MyActionController::update()
    // -------------------------------------------------------------------------
    public function notifyCreatorOnActionOwnerUpdate(
        CarRequest $car,
        ?Authenticatable $updatedBy,
        array $timelineChanges,
        array $remarksChanges,
    ): void {
        if (!$updatedBy || (empty($timelineChanges) && empty($remarksChanges))) {
            return;
        }

        $car->loadMissing('creator');

        $creator = $car->creator;

        if (empty($creator?->email)) {
            Log::warning('[CAR Email] Action owner update: creator has no email', [
                'car_no' => $car->car_no,
            ]);
            return;
        }

        $this->sendNow(
            recipientEmail: $creator->email,
            mailable: new CarUpdatedCreatorMail($car, $updatedBy, $timelineChanges, $remarksChanges),
            car: $car,
            emailType: "Notify Creator when action owner updates timeline or remarks",
        );
    }
}
