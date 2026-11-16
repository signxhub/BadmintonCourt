<?php

namespace App\Domain\Licensing;

use App\Models\License;
use App\Models\LicensePayment;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Runs on the licence server (your main install): rented copies are managed here. */
class LicenseServer
{
    public function create(array $data, User $actor): License
    {
        $license = License::query()->create($data + [
            'key' => 'CHD-'.strtoupper(Str::random(24)),
            'secret' => Str::random(64),
            'status' => 'active',
            'expires_at' => today()->addMonth(),
        ]);
        Audit::log('license.created', $license, ['club' => $license->club_name]);

        return $license;
    }

    /** Payment received: extend from the later of today or the current expiry. */
    public function recordPayment(License $license, string $amount, int $months, ?string $method, ?string $reference, ?string $note, User $actor): LicensePayment
    {
        return DB::transaction(function () use ($license, $amount, $months, $method, $reference, $note, $actor) {
            $l = License::query()->lockForUpdate()->findOrFail($license->id);
            $from = $l->expires_at->isPast() ? today() : $l->expires_at->copy();
            $to = $from->copy()->addMonthsNoOverflow($months);

            $payment = LicensePayment::query()->create([
                'license_id' => $l->id, 'amount' => $amount, 'months' => $months, 'method' => $method,
                'reference' => $reference, 'note' => $note, 'period_from' => $from, 'period_to' => $to,
                'created_by' => $actor->id,
            ]);
            $l->forceFill(['expires_at' => $to, 'status' => 'active'])->save();
            Audit::log('license.paid', $l, ['amount' => $amount, 'months' => $months, 'until' => $to->toDateString()]);

            return $payment;
        });
    }

    /**
     * A plan was paid for. new: starts today · upgrade: the dearer plan counts
     * from the start of the current period · renew: starts when the current
     * period ends (or today if it already has).
     */
    public function applyPlan(License $license, array $plan, string $kind, string $amount, ?string $method, ?string $reference, ?string $note, User $actor): LicensePayment
    {
        return DB::transaction(function () use ($license, $plan, $kind, $amount, $method, $reference, $note, $actor) {
            $l = License::query()->lockForUpdate()->findOrFail($license->id);
            $from = match ($kind) {
                'upgrade' => Carbon::parse($l->period_from ?? today()),
                'renew' => $l->expires_at->isPast() ? today() : $l->expires_at->copy(),
                default => today(),
            };
            $to = Plans::end($from, $plan);

            $payment = LicensePayment::query()->create([
                'license_id' => $l->id, 'amount' => $amount, 'months' => (int) ($plan['months'] ?? 0), 'days' => (int) ($plan['days'] ?? 0) ?: null,
                'method' => $method, 'reference' => $reference, 'note' => $note, 'period_from' => $from, 'period_to' => $to,
                'created_by' => $actor->id,
            ]);
            $l->forceFill(['expires_at' => $to, 'status' => 'active', 'plan' => $plan['key'], 'plan_price' => $plan['price'], 'period_from' => $from])->save();
            Audit::log('license.plan_'.$kind, $l, ['plan' => $plan['key'], 'amount' => $amount, 'until' => $to->toDateString()]);

            return $payment;
        });
    }

    public function setStatus(License $license, string $status, User $actor, ?string $reason = null): void
    {
        $license->forceFill(['status' => $status])->save();
        Audit::log('license.'.$status, $license, [], $reason);
    }

    public function setExpiry(License $license, string $date, User $actor, string $reason): void
    {
        $before = $license->expires_at->toDateString();
        $license->forceFill(['expires_at' => Carbon::parse($date)])->save();
        Audit::log('license.expiry_changed', $license, ['before' => $before, 'after' => $date], $reason);
    }

    public function regenerateSecret(License $license, User $actor): void
    {
        $license->forceFill(['secret' => Str::random(64)])->save();
        Audit::log('license.secret_rotated', $license);
    }

    /** Signed answer to a rented copy asking "am I still allowed to run?". */
    public function check(string $key, ?string $ip): ?array
    {
        $license = License::query()->where('key', $key)->first();
        if (! $license) {
            return null;
        }
        $license->forceFill(['last_seen_at' => now(), 'last_seen_ip' => $ip])->saveQuietly();

        $payload = [
            'key' => $license->key,
            'club' => $license->club_name,
            'status' => $license->status,
            'expires_at' => $license->expires_at->toDateString(),
            'contact' => (string) setting('license.contact', ''),
            'server_time' => now()->toIso8601String(),
        ];

        return $payload + ['sig' => self::sign($payload, $license->secret)];
    }

    public static function sign(array $payload, string $secret): string
    {
        return hash_hmac('sha256', implode('|', [
            $payload['key'], $payload['status'], $payload['expires_at'], $payload['server_time'], $payload['contact'],
        ]), $secret);
    }
}
