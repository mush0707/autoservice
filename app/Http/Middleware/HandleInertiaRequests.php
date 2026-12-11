<?php

namespace App\Http\Middleware;

use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

/** What every page receives: the signed-in person (name, roles, permission keys — scenarios.md 0.1), the locale, the flash note. */
class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => ['user' => fn () => $request->user() ? self::person($request->user()) : null],
            'locale' => fn () => app()->getLocale(),
            // What the last action did (AS-002): {type, message, …} for one page view, else null.
            'flash' => fn () => $request->hasSession() ? $request->session()->get('flash') : null,
        ];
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
