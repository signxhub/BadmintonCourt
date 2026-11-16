<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Meta (Facebook / Instagram) Pixel for the product site only – never inside a club,
 * so members' data is not shared with Meta.
 *
 * The browser pixel (resources/views/site/meta-pixel.blade.php) tracks visits and clicks.
 * The order is also sent from the server through the Conversions API when a token is set,
 * so it still counts when the browser blocks the pixel (iOS, ad blockers). Both copies
 * carry the same event ID, and Meta keeps one.
 *
 * Settings (developer panel → সাইট): site.meta_enabled, site.meta_pixel_id, site.meta_capi_token, site.meta_test_code.
 */
class MetaPixel
{
    public const GRAPH = 'https://graph.facebook.com/v21.0/';

    /** The pixel ID when the product site should load the pixel, otherwise null. */
    public static function id(): ?string
    {
        if (! Tenancy::hq() || Tenancy::current() || ! setting('site.meta_enabled')) {
            return null;
        }
        $id = trim((string) setting('site.meta_pixel_id'));

        return preg_match('/^\d{10,20}$/', $id) ? $id : null;
    }

    /**
     * Send one event through the Conversions API, after the response has gone out.
     *
     * @param  array{phone?: ?string, email?: ?string, name?: ?string}  $user  plain values; hashed here
     */
    public static function server(string $event, string $eventId, array $custom = [], array $user = []): void
    {
        $id = self::id();
        $token = trim((string) setting('site.meta_capi_token'));
        if (! $id || $token === '') {
            return;
        }
        $request = request();
        $payload = [
            'data' => [[
                'event_name' => $event,
                'event_time' => time(),
                'event_id' => $eventId,
                'action_source' => 'website',
                'event_source_url' => (string) ($request->headers->get('referer') ?: url('/')),
                'user_data' => array_filter([
                    'ph' => self::hashPhone($user['phone'] ?? null),
                    'em' => self::hash($user['email'] ?? null),
                    'fn' => self::hash(isset($user['name']) ? strtok(trim((string) $user['name']), ' ') : null),
                    'country' => [self::hash('bd')],
                    'client_ip_address' => $request->ip(),
                    'client_user_agent' => $request->userAgent(),
                    'fbp' => $request->cookie('_fbp'),
                    'fbc' => $request->cookie('_fbc'),
                ]),
                'custom_data' => $custom ?: null,
            ]],
            'test_event_code' => trim((string) setting('site.meta_test_code')) ?: null,
        ];
        $payload['data'][0] = array_filter($payload['data'][0], fn ($v) => $v !== null);
        $payload = array_filter($payload, fn ($v) => $v !== null);

        $send = function () use ($id, $token, $payload, $event) {
            try {
                $res = Http::timeout(5)->asJson()->post(self::GRAPH.$id.'/events?access_token='.urlencode($token), $payload);
                if ($res->failed()) {
                    Log::warning('Meta Conversions API: '.$event.' failed', ['status' => $res->status(), 'body' => mb_substr($res->body(), 0, 500)]);
                }
            } catch (Throwable $e) {
                Log::warning('Meta Conversions API: '.$event.' failed – '.$e->getMessage());
            }
        };
        app()->runningUnitTests() ? $send() : app()->terminating($send);
    }

    /** Meta wants lower-case, trimmed values hashed with SHA-256, each in a list. */
    private static function hash(?string $v): ?array
    {
        $v = mb_strtolower(trim((string) $v));

        return $v === '' ? null : [hash('sha256', $v)];
    }

    /** Phone numbers in full international form, digits only: 01712… → 8801712… */
    private static function hashPhone(?string $phone): ?array
    {
        $p = Phone::normalize((string) $phone);
        if (! $p) {
            return null;
        }

        return self::hash(str_starts_with($p, '01') ? '88'.$p : preg_replace('/\D/', '', $p));
    }
}
