<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyCronToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $secret = (string) config('services.cron.secret');
        $token = $request->query('token');

        abort_if($secret === '' || ! is_string($token) || ! hash_equals($secret, $token), 403);

        return $next($request);
    }
}
