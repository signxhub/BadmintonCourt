<?php

namespace App\Http\Middleware;

use App\Domain\Licensing\LicenseClient;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Rented copies stop working the moment their subscription has expired. */
class EnsureLicensed
{
    public function __construct(private LicenseClient $license) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->license->enabled() || $request->routeIs('license.locked', 'up', 'login', 'logout', 'admin.subscription') || $this->renewing($request)) {
            return $next($request);
        }
        if (! $this->license->allowed()) {
            if ($request->expectsJson() || $request->hasHeader('X-Livewire')) {
                return response()->json(['message' => 'subscription expired'], 402);
            }

            return redirect()->route('license.locked');
        }

        return $next($request);
    }

    /** An expired club can still sign in and pay for a plan (its Livewire requests too). */
    private function renewing(Request $request): bool
    {
        $components = $request->isMethod('POST') && $request->hasHeader('X-Livewire') ? $request->input('components') : null;
        if (! is_array($components) || ! $components) {
            return false;
        }
        foreach ($components as $c) {
            $name = json_decode((string) ($c['snapshot'] ?? ''), true)['memo']['name'] ?? null;
            if (! in_array($name, ['admin.subscription', 'auth.login'], true)) {
                return false;
            }
        }

        return true;
    }
}
