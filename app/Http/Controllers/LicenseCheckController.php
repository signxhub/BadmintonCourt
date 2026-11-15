<?php

namespace App\Http\Controllers;

use App\Domain\Licensing\LicenseServer;
use Illuminate\Http\Request;

class LicenseCheckController
{
    public function __invoke(Request $request, LicenseServer $server)
    {
        $key = (string) $request->query('key', '');
        if (! preg_match('/^CHD-[A-Z0-9]{24}$/', $key)) {
            return response()->json(['error' => 'invalid'], 422);
        }
        $answer = $server->check($key, $request->ip());

        return $answer
            ? response()->json($answer)->header('Cache-Control', 'no-store')
            : response()->json(['error' => 'unknown'], 404);
    }
}
