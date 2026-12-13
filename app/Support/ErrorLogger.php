<?php

namespace App\Support;

use App\Models\SystemError;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Persists unexpected runtime errors so the super admin can review and
 * mark them as fixed from the dashboard.
 */
class ErrorLogger
{
    public static function capture(Throwable $e): void
    {
        if (self::shouldIgnore($e)) {
            return;
        }

        try {
            if (! Schema::hasTable('system_errors')) {
                return;
            }

            $fingerprint = hash('sha256', implode('|', [
                $e::class,
                $e->getMessage(),
                $e->getFile(),
                $e->getLine(),
            ]));

            $method = null;
            $url = null;
            $userId = null;

            if (! app()->runningInConsole()) {
                try {
                    $request = app('request');
                    $method = $request->getMethod();
                    $url = $request->fullUrl();
                    $userId = optional($request->user())->id;
                } catch (Throwable) {
                    // ignore request resolution issues
                }
            }

            $existing = SystemError::query()
                ->where('fingerprint', $fingerprint)
                ->where('status', 'open')
                ->where('updated_at', '>=', now()->subDay())
                ->first();

            if ($existing) {
                $existing->forceFill([
                    'occurrences' => $existing->occurrences + 1,
                    'user_id' => $existing->user_id ?: $userId,
                    'url' => $url ?: $existing->url,
                    'trace' => self::trimTrace($e->getTraceAsString()),
                ])->save();

                return;
            }

            SystemError::create([
                'fingerprint' => $fingerprint,
                'class' => $e::class,
                'message' => mb_substr($e->getMessage(), 0, 5000),
                'file' => mb_substr($e->getFile(), 0, 255),
                'line' => $e->getLine(),
                'method' => $method,
                'url' => $url ? mb_substr($url, 0, 2000) : null,
                'user_id' => $userId,
                'occurrences' => 1,
                'trace' => self::trimTrace($e->getTraceAsString()),
                'status' => 'open',
            ]);
        } catch (Throwable) {
            // Never let error logging break the application.
        }
    }

    private static function shouldIgnore(Throwable $e): bool
    {
        if ($e instanceof ValidationException
            || $e instanceof AuthenticationException
            || $e instanceof AuthorizationException
            || $e instanceof TokenMismatchException
            || $e instanceof NotFoundHttpException
            || $e instanceof MethodNotAllowedHttpException) {
            return true;
        }

        if ($e instanceof HttpExceptionInterface && $e->getStatusCode() < 500) {
            return true;
        }

        return false;
    }

    private static function trimTrace(string $trace): string
    {
        return mb_substr($trace, 0, 20000);
    }
}
