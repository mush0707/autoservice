<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

// Every page is an Inertia page (D-PX-973): no JSON API. The login is the only route without a permission;
// every other one is behind the session and names exactly one key of config/permissions.php.
Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'show'])->name('login');
    Route::post('login', [LoginController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', [PageController::class, 'home'])->middleware('permission:home.view')->name('home');
    foreach (['warehouse', 'orders', 'service', 'clients'] as $section) {
        Route::get($section, [PageController::class, 'section'])->defaults('section', $section)
            ->middleware("permission:{$section}.view")->name($section);
    }
    Route::get('ui', [PageController::class, 'kit'])->middleware('permission:ui.view')->name('ui');
});
