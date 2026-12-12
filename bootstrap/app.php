<?php

use App\Http\Controllers\Site;
use App\Http\Middleware\EnsureActive;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequirePermission;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The language cookie is written by the front in plain text (resources/js/i18n), so it is not encrypted.
        $middleware->encryptCookies(except: [SetLocale::COOKIE]);
        $middleware->web(append: [SetLocale::class, HandleInertiaRequests::class]);
        $middleware->alias(['permission' => RequirePermission::class, 'active' => EnsureActive::class]);
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/admin');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // P10 (AS-024, B-SITE-24): an address no route answers is the public site's 404 with its search and the assistant;
        // a management page's own 404 (a record that is gone) stays as it is.
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->route() === null && $request->isMethod('GET') && ! $request->expectsJson()) {
                return app(Site\PageController::class)->notFound($request);
            }

            return null;
        });
    })->create();
