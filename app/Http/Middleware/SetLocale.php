<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const LOCALES = Locales::SUPPORTED;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $allowed = Locales::allowedFor($user);

        $locale = $request->session()->get('locale');

        if (! $locale && $user) {
            $locale = $user->preferences['locale'] ?? null;
        }

        if (! in_array($locale, $allowed, true)) {
            $locale = in_array(config('app.locale'), $allowed, true) ? config('app.locale') : 'en';
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
