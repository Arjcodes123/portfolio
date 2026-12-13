<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Symfony\Component\HttpFoundation\Response;

/**
 * Starts the session only for a request that already carries the session cookie. Visitors never get one this way.
 */
class StartSessionIfPresent extends StartSession
{
    public function handle($request, Closure $next): Response
    {
        /** @var Request $request */
        if (! $request->cookies->has((string) config('session.cookie'))) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }
}
