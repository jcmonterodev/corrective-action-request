<?php

namespace App\Http\Middleware;

use App\Services\CarCorrectiveActionService;
use Closure;
use Illuminate\Http\Request;

class SyncOverdueActions
{
    public function handle(Request $request, Closure $next)
    {
        app(CarCorrectiveActionService::class)->syncOverdue();
        return $next($request);
    }
}
