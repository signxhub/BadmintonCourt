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
        if (! $this->license->enabled() || $request->routeIs('license.locked', 'up')) {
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
}
