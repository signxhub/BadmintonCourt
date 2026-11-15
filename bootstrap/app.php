<?php

use App\Http\Middleware\EnsureActiveMember;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->web(append: [\App\Http\Middleware\EnsureLicensed::class]);
        $middleware->alias([
            'active' => EnsureActiveMember::class,
            'pin.confirm' => \App\Http\Middleware\RequirePinConfirmation::class,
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

return $app;
