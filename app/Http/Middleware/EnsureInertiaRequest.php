<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureInertiaRequest
{
    public function handle(Request $request, Closure $next)
    {
        // Only enforce on non-GET requests (POST, PUT, PATCH, DELETE)
        if (!$request->isMethod('GET') && !$request->header('X-Inertia')) {
            abort(403, 'Direct form submission not allowed.');
        }

        return $next($request);
    }
}
