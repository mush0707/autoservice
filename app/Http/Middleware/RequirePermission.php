<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** `permission:<key>` — the signed-in user's roles must hold the key; otherwise 403. */
final class RequirePermission
{
    public function handle(Request $request, Closure $next, string $key): Response
    {
        $user = $request->user();
        if ($user === null) {
            throw new AuthenticationException;
        }
        if (! method_exists($user, 'hasPermission') || ! $user->hasPermission($key)) {
            throw new AuthorizationException;
        }

        return $next($request);
    }
}
