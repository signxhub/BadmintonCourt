<?php

namespace App\Http\Middleware;

use App\Support\Demo;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Demo club: every request runs in a database transaction that is rolled back,
 * except Livewire requests that only touch the court console (and signing in).
 * Sessions and cache use their own connection there, so they still persist.
 */
class DemoLock
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Demo::active()) {
            return $next($request);
        }

        $db = DB::connection();
        $db->beginTransaction();
        try {
            $response = $next($request);
        } catch (Throwable $e) {
            $db->rollBack();
            throw $e;
        }
        $this->saves($request) ? $db->commit() : $db->rollBack();

        return $response;
    }

    private function saves(Request $request): bool
    {
        if ($request->isMethod('POST') && $request->is('og-auto')) {
            return true;                                    // the club's automatic preview image
        }
        $components = $request->isMethod('POST') && $request->hasHeader('X-Livewire') ? $request->input('components') : null;
        if (! is_array($components) || ! $components) {
            return false;
        }
        foreach ($components as $c) {
            $name = json_decode((string) ($c['snapshot'] ?? ''), true)['memo']['name'] ?? null;
            if (! is_string($name) || ! Demo::open($name)) {
                return false;
            }
        }

        return true;
    }
}
