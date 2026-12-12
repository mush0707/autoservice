<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\DemoDataService;
use App\Warehouse\Exit\RequestService;
use Illuminate\Http\Request;
use Inertia\Middleware;

/** What every page receives: the signed-in person (name, roles, permission keys — scenarios.md 0.1), the locale, the flash note,
 *  the warehouse's waiting requests, the demo's counts. */
class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /** The public site has its own page and bundle (resources/views/site.blade.php, resources/js/site.ts — B-SITE-3). */
    public function rootView(Request $request): string
    {
        return self::isSite($request) ? 'site' : 'app';
    }

    public function share(Request $request): array
    {
        if (self::isSite($request)) {
            // a visitor's page carries nothing of the management: no account, no counts (B-SITE-3)
            return ['errors' => parent::share($request)['errors']];
        }

        return [
            ...parent::share($request),
            'auth' => ['user' => fn () => $request->user() ? self::person($request->user()) : null],
            'locale' => fn () => app()->getLocale(),
            // What the last action did (AS-002): {type, message, …} for one page view, else null.
            'flash' => fn () => $request->hasSession() ? $request->session()->get('flash') : null,
            // The warehouse's nav badge (D-AS-37 Q4, B-EXIT-2): the requests waiting for «Ելք» — only to those who answer them.
            'exitRequests' => fn () => $request->user()?->hasPermission('warehouse.exit') ? RequestService::openCount() : null,
            // The header's «Հեռացնել փորձնական տվյալները» (AS-026, B-DEMO-6): the demo's counts per kind — only to the one who may
            // remove it, and null once nothing is left (the button is then gone).
            'demoRows' => fn () => $request->user()?->hasPermission('system.demo.purge') ? (DemoDataService::counts() ?: null) : null,
        ];
    }

    /** A page of the public site (the routes named `site.…`, the 404 of any address nobody answers). */
    public static function isSite(Request $request): bool
    {
        return str_starts_with((string) $request->route()?->getName(), 'site.');
    }

    /** @return array{id: int, name: string, email: string, roles: list<array{key: string, name_hy: string}>, permissions: list<string>} */
    public static function person(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'roles' => $user->roles()->orderBy('key')->get(['key', 'name_hy'])
                ->map(fn ($role) => ['key' => $role->key, 'name_hy' => $role->name_hy])->all(),
            'permissions' => $user->permissionKeys(),
        ];
    }
}
