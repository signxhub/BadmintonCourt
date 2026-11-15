<?php

use App\Http\Controllers\LogoutController;
use App\Http\Controllers\ManifestController;
use App\Livewire;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'home' : 'login'));
Route::get('/manifest.webmanifest', ManifestController::class)->name('manifest');
Route::view('/offline', 'offline')->name('offline');

Route::middleware('guest')->group(function () {
    Route::get('/login', Livewire\Auth\Login::class)->name('login');
    Route::get('/register', Livewire\Auth\Register::class)->name('register');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', LogoutController::class)->name('logout');
    Route::get('/pin/change', Livewire\Auth\ChangePin::class)->name('pin.change');

    Route::get('/home', Livewire\Member\Home::class)->name('home');
    Route::get('/profile', Livewire\Member\Profile::class)->name('profile');

    // Modules arriving in the next phases
    foreach (['queue' => 'nav_queue', 'live' => 'nav_live', 'leaderboard' => 'nav_leaderboard', 'wallet' => 'nav_wallet'] as $path => $title) {
        Route::get("/$path", Livewire\Member\ComingSoon::class)->name($path)->defaults('titleKey', $title);
    }

    Route::prefix('admin')->name('admin.')->middleware('role:admin|manager')->group(function () {
        Route::get('/', Livewire\Admin\Dashboard::class)->name('dashboard');
        Route::get('/members', Livewire\Admin\Members::class)->name('members');

        Route::middleware('role:admin')->group(function () {
            Route::get('/permissions', Livewire\Admin\Permissions::class)->name('permissions');
            Route::get('/settings', Livewire\Admin\Settings::class)->name('settings');
            Route::get('/texts', Livewire\Admin\Texts::class)->name('texts');
            Route::get('/audit', Livewire\Admin\AuditLog::class)->name('audit');
        });
    });
});
