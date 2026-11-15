<?php

use App\Http\Middleware\EnsureActiveMember;
use App\Http\Middleware\EnsureLicensed;
use App\Http\Middleware\RequirePinConfirmation;
use App\Http\Middleware\SecurityHeaders;
use App\Support\Tenancy;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

// Which club is this? (/clubone/... or CHAPDE_TENANT=clubone for commands)
Tenancy::detect(dirname(__DIR__));

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [EnsureLicensed::class]);
        $middleware->alias([
            'active' => EnsureActiveMember::class,
            'pin.confirm' => RequirePinConfirmation::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

// On cPanel the web root (~/badminton.icardbangladesh.com) lives outside the
// app directory. Deploy writes bootstrap/public_path.php pointing to it.
if (is_file(__DIR__.'/public_path.php')) {
    $app->usePublicPath(require __DIR__.'/public_path.php');
}

// Per-club tables, sessions, cache, uploads and feed – right after config loads.
$app->afterBootstrapping(LoadConfiguration::class, fn ($app) => Tenancy::apply($app));

return $app;
