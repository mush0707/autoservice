<?php

namespace App\Http\Controllers\Site;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public site's pages (AS-024, D-AS-48; program/analysis/landing/scenarios.md P1–P11): no login, Armenian at `/`,
 * Russian under `/ru` (B-SITE-1). The pages get only their address — the locale, the record's id, the query; their data comes
 * from the site's client layer `resources/js/site/api/` (mocked now, the server answers it later — B-SITE-2).
 */
final class PageController
{
    public function home(Request $request): Response
    {
        return $this->page($request, 'Home');
    }

    public function cars(Request $request): Response
    {
        return $this->page($request, 'Cars');
    }

    public function car(Request $request, int $car): Response
    {
        return $this->page($request, 'Car', ['id' => $car]);
    }

    public function parts(Request $request): Response
    {
        return $this->page($request, 'Parts', ['section' => 'parts']);
    }

    public function accessories(Request $request): Response
    {
        return $this->page($request, 'Parts', ['section' => 'accessories']);
    }

    public function part(Request $request, int $part): Response
    {
        return $this->page($request, 'Part', ['id' => $part]);
    }

    public function services(Request $request): Response
    {
        return $this->page($request, 'Services');
    }

    public function service(Request $request, int $service): Response
    {
        return $this->page($request, 'Service', ['id' => $service]);
    }

    public function about(Request $request): Response
    {
        return $this->page($request, 'About');
    }

    public function contacts(Request $request): Response
    {
        return $this->page($request, 'Contacts');
    }

    /** P8: a request — its kind and what it is about come in the query (`kind`, `car`, `service`). */
    public function request(Request $request): Response
    {
        return $this->page($request, 'Request');
    }

    /** P10: any address nobody answers — the site's 404 with a search and the assistant (B-SITE-24). */
    public function notFound(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        return $this->page($request, 'NotFound')->toResponse($request)->setStatusCode(404);
    }

    /** @param array<string, mixed> $props */
    private function page(Request $request, string $page, array $props = []): Response
    {
        $locale = self::locale($request);
        app()->setLocale($locale === 'ru' ? 'hy' : $locale);
        // the site's own page and bundle, also for the 404 that no route's middleware prepared (B-SITE-3)
        Inertia::setRootView('site');

        return Inertia::render('Site/'.$page, [
            'locale' => $locale,
            // the filters of a list live in the address (B-SITE-9): only plain strings, never an array
            'query' => array_filter($request->query(), fn ($v) => is_string($v) && $v !== '' && strlen($v) <= 100),
            ...$props,
        ]);
    }

    /** `ru` under the `/ru` prefix, else Armenian (B-SITE-1). */
    public static function locale(Request $request): string
    {
        return $request->segment(1) === 'ru' ? 'ru' : 'hy';
    }
}
