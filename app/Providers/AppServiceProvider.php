<?php

namespace App\Providers;

use App\Http\Middleware\RequirePinConfirmation;
use App\Models\User;
use App\Support\DemoGuard;
use App\Support\InputNormalizer;
use App\Support\Settings;
use App\Support\Translation\OverridableLoader;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);

        // Admin-editable texts: DB overrides on top of lang/*.php files.
        $this->app->extend('translation.loader', fn ($loader) => new OverridableLoader($loader));
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Admins can do everything; managers only what was granted to them.
        Gate::before(fn (User $user) => $user->isAdmin() ? true : null);

        RateLimiter::for('pin-login', fn (Request $request) => Limit::perMinute(20)->by($request->ip()));

        // Sensitive pages keep asking for the PIN on every Livewire action too.
        Livewire::addPersistentMiddleware([RequirePinConfirmation::class]);
        // Demo club: only the court console saves anything.
        DemoGuard::register();
        // Phone numbers: always 11 English digits; folder links: no spaces.
        InputNormalizer::register();

        View::composer('*', function ($view) {
            static $shared = null;
            $shared ??= ['brandName' => brand_name(), 'brandLogo' => brand_logo_url()];
            $view->with($shared);
        });
    }
}
