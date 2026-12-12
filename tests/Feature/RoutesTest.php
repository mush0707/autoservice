<?php

namespace Tests\Feature;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\TestCase;

/**
 * Every route but the login, the logout, /up and the public site (`site.…`, AS-024) is behind the session and names exactly
 * one key of config/permissions.php; the public site is behind neither (B-SITE-1).
 */
final class RoutesTest extends TestCase
{
    private const OPEN = ['login', 'login.store', 'logout'];

    private static function isSite(Route $route): bool
    {
        return str_starts_with((string) $route->getName(), 'site.');
    }

    public function test_every_page_is_behind_the_session_and_one_listed_permission(): void
    {
        $listed = array_keys(config('permissions'));
        $checked = 0;

        foreach (Router::getRoutes()->getRoutes() as $route) {
            /** @var Route $route */
            if ($route->uri() === 'up' || str_starts_with($route->uri(), 'storage/') || in_array($route->getName(), self::OPEN, true) || self::isSite($route)) {
                continue;
            }
            $middleware = $route->gatherMiddleware();
            $this->assertContains('auth', $middleware, $route->uri().' is not behind the session');
            $this->assertContains('active', $middleware, $route->uri().' does not stop a switched-off account');
            $permissions = array_values(array_filter($middleware, fn ($m) => is_string($m) && str_starts_with($m, 'permission:')));
            $this->assertCount(1, $permissions, $route->uri().' must name exactly one permission');
            $this->assertContains(substr($permissions[0], strlen('permission:')), $listed, $route->uri().' names an unlisted permission');
            $checked++;
        }

        // the shell's 4 + the warehouse's 37 (AS-002, AS-006: the price, AS-007: the code) + the orders' 18 and the suppliers' 3 (AS-008)
        // + the order's form pages, new and edit (AS-009) + the import's leave and its sample (AS-017)
        // + the clients' 9, the service's 11 and the library's 5, the shell's two sections now among them (AS-020)
        // + «Ելք»'s 5, «Հանձնել», the missing ordered and the general «Մնացած»'s «attach» (AS-021)
        // + S2's new work order page (AS-022)
        // (the management's home moved from `/` to `/admin`, AS-024 — the same count) + the demo data's removal (AS-026)
        $this->assertSame(99, $checked);
    }

    public function test_the_public_site_is_open_to_anyone_and_names_no_permission(): void
    {
        $site = 0;
        foreach (Router::getRoutes()->getRoutes() as $route) {
            /** @var Route $route */
            if (! self::isSite($route)) {
                continue;
            }
            $middleware = $route->gatherMiddleware();
            $this->assertNotContains('auth', $middleware, $route->uri());
            $this->assertEmpty(array_filter($middleware, fn ($m) => is_string($m) && str_starts_with($m, 'permission:')), $route->uri());
            $this->assertSame(['GET', 'HEAD'], $route->methods(), $route->uri().' — the site writes nothing through the server yet (D-AS-48)');
            $site++;
        }
        // 11 pages in Armenian and the same 11 under /ru (the 404 of an address nobody answers is no route — bootstrap/app.php)
        $this->assertSame(22, $site);
    }

    public function test_every_listed_permission_guards_a_route(): void
    {
        $used = [];
        foreach (Router::getRoutes()->getRoutes() as $route) {
            foreach ($route->gatherMiddleware() as $m) {
                if (is_string($m) && str_starts_with($m, 'permission:')) {
                    $used[] = substr($m, strlen('permission:'));
                }
            }
        }

        $this->assertEqualsCanonicalizing(array_keys(config('permissions')), array_values(array_unique($used)));
    }

    public function test_there_is_no_json_api(): void
    {
        foreach (Router::getRoutes()->getRoutes() as $route) {
            $this->assertFalse(str_starts_with($route->uri(), 'api'), $route->uri());
        }
    }
}
