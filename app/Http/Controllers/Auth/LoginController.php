<?php

namespace App\Http\Controllers\Auth;

use App\Http\Requests\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Login by e-mail + password only (D-PX-967), on Laravel's session (the web guard, D-PX-973). */
final class LoginController
{
    public const MAX_TRIES = 5;

    public function show(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $key = $request->throttleKey();
        if (RateLimiter::tooManyAttempts($key, self::MAX_TRIES)) {
            throw ValidationException::withMessages([
                'email' => __('app.auth.throttled', ['seconds' => RateLimiter::availableIn($key)]),
            ]);
        }

        $user = User::query()->where('email', $request->validated('email'))->first();
        if ($user === null || ! Hash::check($request->validated('password'), $user->password)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => __('app.auth.invalid_credentials')]);
        }
        if (! $user->is_active) {
            throw ValidationException::withMessages(['email' => __('app.auth.account_disabled')]);
        }

        RateLimiter::clear($key);
        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended('/admin');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // The login says «Դուք դուրս եկաք» (the approved design, AS-003).
        return redirect('/login')->with('flash', ['type' => 'info', 'message' => __('app.auth.signed_out')]);
    }
}
