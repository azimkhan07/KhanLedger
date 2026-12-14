<?php

namespace App\Http\Middleware;

use App\Support\Access;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleAccess
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = $request->user() ?? \Illuminate\Support\Facades\Auth::guard('admin')->user() ?? \Illuminate\Support\Facades\Auth::guard('web')->user();
        if (!$user) {
            abort(403);
        }
        if (!Access::can($user, $module)) {
            if ($request->expectsJson()) {
                abort(403, 'This module is disabled for your account.');
            }
            abort(403, 'This module is disabled for your account.');
        }
        return $next($request);
    }
}
