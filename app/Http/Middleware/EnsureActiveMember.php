<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Logs out anyone suspended after login and forces temporary-PIN changes. */
class EnsureActiveMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && (! $user->isActive() || $user->security_locked)) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('toast', __('ui.login_inactive'));
        }

        $needsSix = $user && $user->isStaff() && $user->pin_length < 6;
        if ($user && ($user->must_change_pin || $needsSix) && ! $request->routeIs('pin.change', 'logout', 'livewire.*')) {
            return redirect()->route('pin.change');
        }

        return $next($request);
    }
}
