<?php

namespace App\Domain\Licensing;

use App\Domain\Wallet\WalletLedger;
use App\Enums\UserStatus;
use App\Models\License;
use App\Models\User;
use App\Rules\SecurePin;
use App\Support\Audit;
use App\Support\Phone;
use App\Support\Settings;
use App\Support\Tenancy;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Creates a rented club entirely from the developer panel – no cPanel work:
 * a licence, its folder URL (/slug/), its own set of tables, the default data
 * and its first admin with a one-time PIN.
 */
class ClubProvisioner
{
    public function __construct(private LicenseServer $server) {}

    /**
     * @param  array{club_name:string, slug:string, contact_name?:?string, contact_phone?:?string, monthly_fee:string|float, admin_name:string, admin_phone:string}  $data
     * @return array{0: License, 1: string} the licence and the admin's one-time PIN
     */
    public function create(array $data, User $actor): array
    {
        abort_unless($actor->hasRole('developer'), 403);
        abort_if(Tenancy::current() !== null, 404);

        $slug = strtolower(trim($data['slug']));
        if (! Tenancy::validSlug($slug)) {
            throw ValidationException::withMessages(['slug' => __('developer.slug_invalid')]);
        }
        if (isset(Tenancy::all()[$slug]) || License::query()->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['slug' => __('developer.slug_taken')]);
        }
        $phone = Phone::normalize($data['admin_phone']);
        if (! Phone::isValid($phone)) {
            throw ValidationException::withMessages(['admin_phone' => __('ui.phone_invalid')]);
        }

        $license = $this->server->create([
            'club_name' => $data['club_name'], 'contact_name' => $data['contact_name'] ?? null,
            'contact_phone' => $data['contact_phone'] ?? null, 'monthly_fee' => $data['monthly_fee'],
            'slug' => $slug, 'domain' => rtrim(config('app.url'), '/').'/'.$slug,
        ], $actor);

        do {
            $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (SecurePin::isWeak($pin, $phone));

        // Register first (so the club's own requests resolve), then build its tables.
        Tenancy::write(Tenancy::all() + [$slug => $license->id]);
        try {
            Tenancy::run($slug, function () use ($data, $phone, $pin) {
                Artisan::call('migrate', ['--force' => true]);
                Artisan::call('db:seed', ['--force' => true]);
                $settings = app(Settings::class);
                $settings->set('brand.name', $data['club_name']);
                $settings->set('brand.name_bn', $data['club_name']);

                $admin = User::query()->create([
                    'name' => trim($data['admin_name']), 'phone' => $phone, 'password' => $pin, 'pin_length' => 6,
                    'status' => UserStatus::Active, 'must_change_pin' => true,
                ]);
                $admin->forceFill(['approved_at' => now()])->save();
                $admin->assignRole(User::ROLE_ADMIN);
                app(WalletLedger::class)->walletFor($admin);
            });
        } catch (\Throwable $e) {
            // Leave nothing half-made behind: unregister the folder and drop the licence.
            $all = Tenancy::all();
            unset($all[$slug]);
            Tenancy::write($all);
            $license->delete();
            throw $e;
        }
        Audit::log('license.club_created', $license, ['slug' => $slug, 'admin' => $phone]);

        return [$license, $pin];
    }

    /**
     * Permanently remove a club: its tables, uploads, sessions and live feed, the
     * folder registration and the licence with its payment history.
     */
    public function delete(License $license, User $actor): void
    {
        abort_unless($actor->hasRole('developer'), 403);
        abort_if(Tenancy::current() !== null, 404);
        $slug = $license->slug;
        // The original install's own club (unprefixed tables) can't be deleted from here.
        abort_if($slug && (Tenancy::entry($slug)['legacy'] ?? false), 403);

        if ($slug) {
            $prefix = Tenancy::prefix($slug);
            // Unregister first: from now on no request reaches the club.
            $all = Tenancy::all();
            unset($all[$slug]);
            Tenancy::write($all);

            if ($prefix !== '') {
                // Only this app's database (the hosting account may hold other databases).
                $db = DB::connection()->getDatabaseName();
                $tables = collect(Schema::getTables())
                    ->filter(fn ($t) => in_array($t['schema'] ?? null, [null, $db, 'main'], true))
                    ->pluck('name')->filter(fn ($t) => str_starts_with($t, $prefix));
                Schema::withoutForeignKeyConstraints(fn () => DB::connection()->withoutTablePrefix(function () use ($tables) {
                    foreach ($tables as $t) {
                        Schema::dropIfExists($t);
                    }
                }));
            }
            foreach ([storage_path('app/public/t/'.$slug), storage_path('app/private/t/'.$slug), storage_path('framework/sessions/t/'.$slug), public_path('feed/t/'.$slug)] as $dir) {
                File::deleteDirectory($dir);
            }
        }

        Audit::log('license.club_deleted', null, ['club' => $license->club_name, 'slug' => $slug, 'license_id' => $license->id]);
        $license->delete();
    }

    /** Re-issue a one-time PIN for a club's admin (e.g. they forgot it before first login). */
    public function resetAdminPin(License $license, string $phoneInput, User $actor): string
    {
        abort_unless($actor->hasRole('developer'), 403);
        $phone = Phone::normalize($phoneInput);

        return Tenancy::run($license->slug, function () use ($phone) {
            $user = User::query()->where('phone', $phone)->first();
            if (! $user || ! $user->isAdmin()) {
                throw ValidationException::withMessages(['admin_phone' => __('developer.admin_not_found')]);
            }
            do {
                $pin = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            } while (SecurePin::isWeak($pin, $phone));
            $user->forceFill(['password' => $pin, 'pin_length' => 6, 'must_change_pin' => true, 'failed_pin_attempts' => 0, 'locked_until' => null, 'security_locked' => false])->save();

            return $pin;
        });
    }
}
