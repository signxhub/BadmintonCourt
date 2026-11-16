<?php

namespace App\Http\Controllers;

use App\Models\FinanceEntry;
use App\Models\TopupRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Payment receipts are private files: shown only to staff who handle them
 * (and to the member who sent a top-up), never by a public link.
 */
class ReceiptController
{
    public function __invoke(Request $request, string $kind, int $id): Response
    {
        $user = $request->user();
        [$path, $allowed] = match ($kind) {
            'topup' => (function () use ($id, $user) {
                $r = TopupRequest::query()->findOrFail($id);

                return [$r->receipt_path, $user->id === $r->user_id || $user->can('topup.verify') || $user->isAdmin()];
            })(),
            'finance' => (function () use ($id, $user) {
                $e = FinanceEntry::query()->findOrFail($id);

                return [$e->receipt_path, $user->can('finance.view') || $user->can('finance.manage') || $user->isAdmin()];
            })(),
            default => abort(404),
        };
        abort_unless($allowed && $path, 404);

        // New receipts live on the private disk; older ones may still be on the public one.
        $disk = Storage::disk('local')->exists($path) ? Storage::disk('local') : (Storage::disk('public')->exists($path) ? Storage::disk('public') : null);
        abort_unless($disk, 404);

        return $disk->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Robots-Tag' => 'noindex',
            'Content-Disposition' => 'inline',
        ]);
    }
}
