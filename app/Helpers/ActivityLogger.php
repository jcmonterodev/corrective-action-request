<?php

namespace App\Helpers;

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    public static function log($action, $page = null, $description = null, $oldValues = null, $newValues = null)
    {
        ActivityLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'page' => $page ?? request()->path(),
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }
}