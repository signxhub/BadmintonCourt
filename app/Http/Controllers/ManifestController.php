<?php

namespace App\Http\Controllers;

class ManifestController
{
    public function __invoke()
    {
        $logo = brand_logo_url();
        $icons = $logo
            ? [['src' => $logo, 'sizes' => 'any', 'type' => match (strtolower(pathinfo((string) setting('brand.logo'), PATHINFO_EXTENSION))) {
                'jpg', 'jpeg' => 'image/jpeg', 'webp' => 'image/webp', 'avif' => 'image/avif', default => 'image/png',
            }, 'purpose' => 'any']]
            : [];

        $icons = array_merge($icons, [
            ['src' => asset('icons/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => asset('icons/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => asset('icons/maskable-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ]);

        return response()->json([
            'id' => url('/').'/',
            'name' => brand_name(),
            'short_name' => brand_name(),
            'description' => (string) setting('brand.tagline'),
            'start_url' => url('/home'),
            'scope' => url('/').'/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'background_color' => '#FFFFFF',
            'theme_color' => '#000000',
            'lang' => 'bn',
            'icons' => $icons,
        ], 200, ['Content-Type' => 'application/manifest+json'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
