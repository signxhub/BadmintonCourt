<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Sudo mode" for sensitive screens (money, permissions, settings, licences):
 * the user re-enters their PIN if they haven't in the last 30 minutes, so an
 * unlocked phone left on the court can't be used to move money.
 */
class RequirePinConfirmation
{
    public const TTL = 1800;

    public function handle(Request $request, Closure $next): Response
    {
        $at = (int) $request->session()->get('pin_confirmed_at', 0);
        if (time() - $at > self::TTL) {
            if ($request->hasHeader('X-Livewire')) {
                return response()->json(['message' => 'pin confirmation required'], 423);
            }
            $request->session()->put('url.pin_intended', $request->fullUrl());

            return redirect()->route('pin.confirm');
        }

        return $next($request);
    }
}
