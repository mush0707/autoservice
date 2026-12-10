<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The server's messages follow the language the page chose (the cookie `locale`, written by the front): hy or en, hy by default. */
final class SetLocale
{
    public const COOKIE = 'locale';

    /** The first is the default (config('app.locale') itself changes with setLocale, so it is not read here). */
    public const LOCALES = ['hy', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie(self::COOKIE);
        app()->setLocale(in_array($locale, self::LOCALES, true) ? $locale : self::LOCALES[0]);

        return $next($request);
    }
}
