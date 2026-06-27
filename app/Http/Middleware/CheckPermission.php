<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class CheckPermission
{
    public function handle($request, Closure $next, $requiredPermission)
    {
        $user = Auth::user();
        // Safety checks
        if (!$user || !$user->permission || !is_array($user->permission->permissions)) {
            return Inertia::render('Errors/NoPermission', [
                'message' => 'Sorry! You do not have permission to access this page.'
            ])->toResponse($request)
                ->setStatusCode(403);
        }

        // Check if required permission exists in the array
        if (!in_array($requiredPermission, $user->permission->permissions)) {
            return Inertia::render('Errors/NoPermission', [
                'message' => 'Sorry! You do not have permission to access this page.'
            ])->toResponse($request)
                ->setStatusCode(403);
        }

        return $next($request);
    }
}