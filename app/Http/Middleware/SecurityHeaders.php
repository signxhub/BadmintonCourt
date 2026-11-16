<?php

namespace App\Http\Middleware;

use App\Support\MetaPixel;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Browser-side protections on every page.
 * CSP: only our own scripts/styles/images may load (plus Meta's, on the product site with the pixel on). 'unsafe-eval' is required by
 * Alpine (Livewire) expressions; 'unsafe-inline' by Livewire's boot script.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // The product site's Meta Pixel (developer panel → সাইট) loads from Facebook.
        $meta = MetaPixel::id() ? ['script' => ' https://connect.facebook.net', 'img' => ' https://www.facebook.com', 'connect' => ' https://www.facebook.com https://connect.facebook.net'] : [];
        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'".($meta['script'] ?? ''),
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob:".($meta['img'] ?? ''),
            "font-src 'self' data:",
            "connect-src 'self'".($meta['connect'] ?? ''),
            "media-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "manifest-src 'self'",
            "worker-src 'self'",
        ]);
        if (app()->environment('local') && is_file(public_path('hot'))) {
            $csp = ''; // Vite dev server
        }

        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), interest-cohort=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];
        if ($csp) {
            $headers['Content-Security-Policy'] = $csp;
        }
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }
        foreach ($headers as $k => $v) {
            if (! $response->headers->has($k)) {
                $response->headers->set($k, $v);
            }
        }
        $response->headers->remove('X-Powered-By');

        return $response;
    }
}
