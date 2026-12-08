<?php

namespace App\Domains\Identity\Infrastructure\Middleware;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            throw new AuthenticationException();
        }

        if (! $request->user()->isAdmin()) {
            throw new AuthorizationException();
        }

        return $next($request);
    }
}