<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyTelegramWebhook
{
    /**
     * The webhook route is registered by the romanlazko/telegram package,
     * so this middleware runs on the whole "api" group and checks the path.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('api/telegram/*')) {
            $secret = (string) config('services.telegram.webhook_secret');
            $token = (string) $request->header('X-Telegram-Bot-Api-Secret-Token');

            abort_if($secret === '' || ! hash_equals($secret, $token), 403);
        }

        return $next($request);
    }
}
