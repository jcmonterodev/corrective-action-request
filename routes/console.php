<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\CarCorrectiveActionService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');


Schedule::call(function () {
    Log::info('SyncOverdueActions: started');

    try {
        app(CarCorrectiveActionService::class)->syncOverdue();
        Log::info('SyncOverdueActions: completed successfully');
    } catch (\Throwable $e) {
        Log::error('SyncOverdueActions: failed', [
            'message' => $e->getMessage(),
            'trace'   => $e->getTraceAsString(),
        ]);
    }
})->dailyAt('06:00');

Schedule::command('car:send-reminders')
    ->dailyAt('07:00')
    ->appendOutputTo(storage_path('logs/car-reminders.log'));

Schedule::call(function () {
    DB::table('car_sessions')
        ->where('last_activity', '<', now()->subMinutes(config('session.lifetime'))->timestamp)
        ->delete();
})->daily();

/* Schedule::call(function () {
    Log::info('✅ Scheduler is running at ' . now());
})->everyMinute(); */