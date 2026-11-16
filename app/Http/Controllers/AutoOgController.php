<?php

namespace App\Http\Controllers;

use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

/**
 * Receives the club's automatic link-preview image, drawn in a staff member's
 * browser (see resources/js/components/og-auto.js).
 */
class AutoOgController
{
    public function __invoke(Request $request, Settings $settings): Response
    {
        abort_unless($request->user()?->isStaff(), 403);
        $data = $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg', 'max:1024', 'dimensions:width=1200,height=630'],
            'sig' => ['required', 'string', 'size:32'],
        ]);
        // Only the drawing for the club's current name/logo is kept.
        if ($data['sig'] !== og_auto_sig() || setting('brand.og_image')) {
            return response()->noContent();
        }

        $old = setting('brand.og_auto');
        $path = 'brand/og-auto-'.substr($data['sig'], 0, 12).'.jpg';
        Storage::disk('public')->putFileAs('brand', $request->file('image'), basename($path));
        $settings->set('brand.og_auto', $path);
        $settings->set('brand.og_auto_sig', $data['sig']);
        if ($old && $old !== $path) {
            Storage::disk('public')->delete($old);
        }

        return response()->noContent();
    }
}
