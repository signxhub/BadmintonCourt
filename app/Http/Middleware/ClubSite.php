<?php

namespace App\Http\Middleware;

use App\Support\Tenancy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Club pages (home, queue, admin, TV …). In HQ mode the site root is not a
 * club any more: old links and installed apps are forwarded to the original
 * club's folder, e.g. /home → /chaapde/home.
 */
class ClubSite
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Tenancy::hq() && Tenancy::current() === null) {
            abort_unless($request->isMethod('GET') || $request->isMethod('HEAD'), 404);

            return redirect('/'.config('chapde.hq_club').$request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
