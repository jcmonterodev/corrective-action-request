<?php

namespace App\Services;

use App\Models\CarCorrectiveAction;

class CarCorrectiveActionService
{
    public function syncOverdue(): void
    {
        CarCorrectiveAction::query()
            ->whereNotIn('status', ['completed', 'overdue', 'cancelled'])
            ->whereNotNull('timeline')
            ->whereDate('timeline', '<', today())
            ->update(['status' => 'overdue']);
    }
}
