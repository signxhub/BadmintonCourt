<?php

namespace App\Domain\Licensing;

use App\Models\License;
use App\Support\Tenancy;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * The product's plans (set in the developer panel → Website) and what a club
 * may switch to:
 *  - upgrade: while a period runs, move to a dearer plan by paying the price
 *    difference; the new plan counts from the start of the current period;
 *  - renew: any plan except first-time-only ones (the starter), at full price,
 *    added after the current expiry (that is also how a club moves down).
 */
final class Plans
{
    /** A main-site (HQ) setting, read from inside a club too. */
    public static function hq(string $key, mixed $default = null): mixed
    {
        if (! Tenancy::current()) {
            return setting($key, $default);
        }
        $raw = Tenancy::landlord(fn ($db) => $db->table('system_settings')->where('key', $key)->value('value'));
        if ($raw === null) {
            return config('chapde.defaults')[$key] ?? $default;   // keys contain dots
        }

        return json_decode((string) $raw, true) ?? $default;
    }

    /** @return list<array<string, mixed>> */
    public static function all(): array
    {
        return array_values(array_filter((array) self::hq('site.plans', []), fn ($p) => is_array($p) && isset($p['key'], $p['price'])));
    }

    public static function find(?string $key): ?array
    {
        return collect(self::all())->firstWhere('key', $key);
    }

    public static function end(CarbonInterface $from, array $plan): Carbon
    {
        $from = Carbon::instance($from)->startOfDay();

        return (int) ($plan['days'] ?? 0) > 0 ? $from->copy()->addDays((int) $plan['days']) : $from->copy()->addMonthsNoOverflow(max(1, (int) ($plan['months'] ?? 1)));
    }

    /** Dearer plans the club can move to now, each with what is left to pay. */
    public static function upgrades(License $license): array
    {
        if (! $license->plan || ! $license->isActive()) {
            return [];
        }
        $paid = (float) $license->plan_price;

        return collect(self::all())
            ->filter(fn ($p) => (float) $p['price'] > $paid && $p['key'] !== $license->plan)
            ->map(fn ($p) => $p + ['pay' => (int) round((float) $p['price'] - $paid)])
            ->values()->all();
    }

    /** Plans to renew on (after expiry, or added on top of the current period). */
    public static function renewals(): array
    {
        return collect(self::all())->reject(fn ($p) => ! empty($p['first_only']))
            ->map(fn ($p) => $p + ['pay' => (int) $p['price']])->values()->all();
    }

    /** "৭ দিন" / "৩ মাস" */
    public static function duration(array $plan): string
    {
        return (int) ($plan['days'] ?? 0) > 0
            ? __('developer.days_n', ['n' => bn_digits((string) $plan['days'])])
            : __('developer.months', ['n' => bn_digits((string) max(1, (int) ($plan['months'] ?? 1)))]);
    }
}
