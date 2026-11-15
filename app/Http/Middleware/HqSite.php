<?php

namespace App\Http\Middleware;

use App\Support\Tenancy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pages of the product's own site (orders, developer panel): never inside a club. */
class HqSite
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(Tenancy::current() !== null, 404);

        return $next($request);
    }
}
