<?php

namespace App\Domain\Licensing;

use App\Support\Settings;
use App\Support\Tenancy;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Runs inside a rented copy. Asks the licence server how long this copy may run,
 * verifies the signed answer, and remembers it locally. Enforcement uses the
 * stored expiry date, so blocking the server does not keep an unpaid copy alive.
 * Copies without CHAPDE_LICENSE_KEY (your own install) are never limited.
 */
class LicenseClient
{
    public function __construct(private Settings $settings) {}

    /** A club hosted in a folder of this app reads its licence row directly (no network). */
    private ?object $row = null;

    private function tenantRow(): ?object
    {
        if (! Tenancy::current()) {
            return null;
        }
        if ($this->row === null) {
            $id = Tenancy::all()[Tenancy::current()] ?? 0;
            $this->row = DB::connection()->withoutTablePrefix(fn ($db) => $db->table('licenses')->where('id', $id)->first()) ?: (object) ['status' => 'suspended', 'expires_at' => today()->subDay()->toDateString()];
            // "Last contact" on the developer dashboard, at most every 10 minutes.
            if (isset($this->row->id) && Cache::add('license.seen', 1, 600)) {
                DB::connection()->withoutTablePrefix(fn ($db) => $db->table('licenses')->where('id', $this->row->id)->update(['last_seen_at' => now(), 'last_seen_ip' => request()->ip()]));
            }
        }

        return $this->row;
    }

    public function enabled(): bool
    {
        return Tenancy::current() !== null || (bool) config('chapde.license.key');
    }

    public function expiresAt(): ?Carbon
    {
        $d = $this->tenantRow()?->expires_at ?? $this->settings->get('license.expires_at');

        return $d ? Carbon::parse($d)->endOfDay() : null;
    }

    public function status(): string
    {
        return (string) ($this->tenantRow()?->status ?? $this->settings->get('license.status', 'unknown'));
    }

    public function allowed(): bool
    {
        if (! $this->enabled()) {
            return true;
        }
        if (Tenancy::current()) {
            return $this->status() === 'active' && $this->expiresAt()?->isFuture() === true;
        }
        if (! $this->expiresAt()) {
            $this->refresh(); // first run: ask once before deciding
        }

        return $this->status() === 'active' && $this->expiresAt()?->isFuture() === true;
    }

    public function daysLeft(): ?int
    {
        return $this->expiresAt() ? (int) today()->diffInDays($this->expiresAt()->startOfDay(), false) : null;
    }

    public function contact(): string
    {
        if (Tenancy::current()) {
            $raw = DB::connection()->withoutTablePrefix(fn ($db) => $db->table('system_settings')->where('key', 'license.contact')->value('value'));

            return is_string($raw) ? (string) (json_decode($raw, true) ?? $raw) : '';
        }

        return (string) $this->settings->get('license.contact', '');
    }

    /** @return bool whether a valid, signed answer was received */
    public function refresh(): bool
    {
        if (Tenancy::current()) {
            $this->row = null; // re-read on next use

            return true;
        }
        if (! $this->enabled()) {
            return false;
        }
        try {
            $res = Http::timeout(8)->acceptJson()
                ->get(rtrim((string) config('chapde.license.url'), '/').'/api/license/check', ['key' => config('chapde.license.key')]);

            if ($res->status() === 404) {
                // The server no longer knows this key: treat as suspended.
                $this->store('suspended', $this->settings->get('license.expires_at') ?? today()->subDay()->toDateString(), null);

                return true;
            }
            $data = $res->json();
            if (! $res->ok() || ! is_array($data) || ! isset($data['sig'], $data['key'], $data['status'], $data['expires_at'], $data['server_time'])) {
                return false;
            }
            $expected = LicenseServer::sign($data + ['contact' => $data['contact'] ?? ''], (string) config('chapde.license.secret'));
            if (! hash_equals($expected, (string) $data['sig']) || $data['key'] !== config('chapde.license.key')) {
                return false; // forged or wrong secret: keep the last known state
            }
            $this->store($data['status'], $data['expires_at'], $data['contact'] ?? '');

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    private function store(string $status, string $expiresAt, ?string $contact): void
    {
        $this->settings->set('license.status', $status);
        $this->settings->set('license.expires_at', $expiresAt);
        $this->settings->set('license.checked_at', now()->toIso8601String());
        if ($contact !== null) {
            $this->settings->set('license.contact', $contact);
        }
    }
}
