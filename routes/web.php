<?php

use App\Domain\Licensing\LicenseClient;
use App\Domain\Match\LiveFeed;
use App\Http\Controllers\AutoOgController;
use App\Http\Controllers\LogoutController;
use App\Http\Controllers\ManifestController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReportController;
use App\Http\Middleware\EnsureLicensed;
use App\Livewire;
use App\Models\Court;
use App\Support\Tenancy;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// HQ mode: the site root is the product's own site; inside a club it is the club's start page.
Route::get('/', function () {
    if (Tenancy::hq() && ! Tenancy::current()) {
        return view('site.landing');
    }

    return redirect()->route(auth()->check() ? 'home' : 'login');
})->name('root');
// Files the browser fetches on its own (app manifest, service worker) run without a
// session: otherwise Laravel would remember them as the "previous page" and a back
// button could open the raw file.
$sessionless = [StartSession::class, ShareErrorsFromSession::class, ValidateCsrfToken::class, AddQueuedCookiesToResponse::class, EnsureLicensed::class];
Route::get('/manifest.webmanifest', ManifestController::class)->withoutMiddleware($sessionless)->name('manifest');
// The service worker of a club folder (/clubone/sw.js); the site root serves public/sw.js directly.
Route::get('/sw.js', fn () => response()->file(public_path('sw.js'), [
    'Content-Type' => 'application/javascript; charset=utf-8',
    'Cache-Control' => 'no-cache',
    'X-Robots-Tag' => 'noindex',
]))->withoutMiddleware($sessionless)->name('sw');

// Shown by rented copies whose subscription has ended.
Route::match(['get', 'post'], '/subscription', function (LicenseClient $license) {
    if (! $license->enabled() || $license->allowed()) {
        return redirect('/');
    }
    if (request()->isMethod('post')) {
        RateLimiter::attempt('license-recheck', 6, fn () => $license->refresh(), 60);
        if ($license->allowed()) {
            return redirect('/');
        }
        session()->flash('toast', __('developer.still_locked'));
    }

    return view('license-locked', ['license' => $license]);
})->name('license.locked');
Route::view('/offline', 'offline')->name('offline');

// Public big-screen scoreboard for a TV/projector at the court.
Route::middleware('club')->get('/tv', function () {
    $court = Court::main();
    if (! is_file(LiveFeed::path($court))) {
        app(LiveFeed::class)->publish($court);
    }

    return view('tv', ['court' => $court]);
})->name('tv');

Route::middleware('guest')->group(function () {
    Route::get('/login', Livewire\Auth\Login::class)->name('login');
    Route::get('/register', Livewire\Auth\Register::class)->middleware('club')->name('register');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', LogoutController::class)->name('logout');
    Route::get('/pin/change', Livewire\Auth\ChangePin::class)->name('pin.change');
    Route::post('/push/subscribe', PushSubscriptionController::class)->middleware('club')->name('push.subscribe');
    Route::get('/files/receipt/{kind}/{id}', ReceiptController::class)->middleware('club')->whereIn('kind', ['topup', 'finance'])->whereNumber('id')->name('files.receipt');
    Route::post('/og-auto', AutoOgController::class)->middleware(['club', 'throttle:6,1'])->name('og.auto');
    Route::get('/pin/confirm', Livewire\Auth\ConfirmPin::class)->name('pin.confirm');
    Route::get('/developer', Livewire\Developer\Licenses::class)->middleware(['hq', 'role:developer', 'pin.confirm'])->name('developer');
});

// Club pages. On the HQ root they forward to the original club's folder.
Route::middleware(['club', 'auth', 'active'])->group(function () {
    Route::get('/home', Livewire\Member\Home::class)->name('home');
    Route::get('/profile', Livewire\Member\Profile::class)->name('profile');
    Route::get('/queue', Livewire\Member\Queue::class)->name('queue');
    Route::get('/live', Livewire\Member\Live::class)->name('live');
    Route::get('/leaderboard', Livewire\Member\Leaderboard::class)->name('leaderboard');
    Route::get('/wallet', Livewire\Member\Wallet::class)->name('wallet');
    Route::get('/players/{user}', Livewire\Member\PlayerProfile::class)->name('players.show');
    Route::get('/matches/{match}', Livewire\Member\MatchShow::class)->name('matches.show');
    Route::get('/tournaments', Livewire\Member\Tournaments::class)->name('tournaments');
    Route::get('/tournaments/{tournament}', Livewire\Member\TournamentShow::class)->name('tournaments.show');
    Route::get('/notifications', Livewire\Member\Notifications::class)->name('notifications');

    Route::prefix('admin')->name('admin.')->middleware('role:admin|manager')->group(function () {
        Route::get('/', Livewire\Admin\Dashboard::class)->name('dashboard');
        Route::get('/console', Livewire\Admin\Console::class)->name('console');
        Route::get('/matches', Livewire\Admin\Matches::class)->name('matches');
        Route::get('/members', Livewire\Admin\Members::class)->name('members');
        Route::get('/topups', Livewire\Admin\Topups::class)->name('topups');
        Route::middleware('pin.confirm')->group(function () {
            Route::get('/wallets', Livewire\Admin\Wallets::class)->name('wallets');
            Route::get('/finance', Livewire\Admin\Finance::class)->name('finance');
            Route::get('/reports', Livewire\Admin\Reports::class)->name('reports');
            Route::get('/reports/download', ReportController::class)->name('reports.download');
        });
        Route::get('/tournaments', Livewire\Admin\Tournaments::class)->name('tournaments');
        Route::get('/tournaments/{tournament}', Livewire\Admin\TournamentManage::class)->name('tournaments.show');
        Route::get('/inventory', Livewire\Admin\Inventory::class)->name('inventory');
        Route::get('/maintenance', Livewire\Admin\Maintenance::class)->name('maintenance');
        Route::get('/notices', Livewire\Admin\Notices::class)->name('notices');

        Route::middleware('role:admin')->group(function () {
            Route::get('/permissions', Livewire\Admin\Permissions::class)->middleware('pin.confirm')->name('permissions');
            Route::get('/settings', Livewire\Admin\Settings::class)->middleware('pin.confirm')->name('settings');
            Route::get('/texts', Livewire\Admin\Texts::class)->name('texts');
            Route::get('/audit', Livewire\Admin\AuditLog::class)->name('audit');
            Route::get('/subscription', Livewire\Admin\Subscription::class)->name('subscription');
        });
    });
});
