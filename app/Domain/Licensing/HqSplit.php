<?php

namespace App\Domain\Licensing;

use App\Enums\UserStatus;
use App\Models\License;
use App\Models\User;
use App\Support\Audit;
use App\Support\Tenancy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * One-time move to HQ mode (idempotent – the deploy runs it every time):
 *
 * - the original install's data stays exactly where it is (unprefixed tables)
 *   and is registered as the club at /{hq_club} (e.g. /chaapde);
 * - the site root gets its own tables (hq_…): licences and payments are copied
 *   over with the same ids (so existing folder clubs keep their tables), and the
 *   developer accounts are copied so they can still sign in to the panel.
 *
 * Must run in the HQ context (no club selected, landlord prefix active).
 */
class HqSplit
{
    /** @return string what happened */
    public function run(): string
    {
        if (Tenancy::current() !== null || Tenancy::landlordPrefix() === '') {
            return 'skipped: HQ mode is off';
        }
        $slug = (string) config('chapde.hq_club');
        if (Tenancy::entry($slug)) {
            return "already split: /{$slug}";
        }

        $legacy = fn (string $table) => DB::connection()->withoutTablePrefix(fn () => Schema::hasTable($table));
        // Reads must run while the prefix is off (a query builder only resolves its table when executed).
        $old = fn (string $table, ?\Closure $q = null) => DB::connection()->withoutTablePrefix(fn ($db) => ($q ? $q($db->table($table)) : $db->table($table))->get());

        // 1. Licences, same ids (club tables are named after the licence id).
        if ($legacy('licenses')) {
            foreach ($old('licenses') as $row) {
                if (! DB::table('licenses')->where('id', $row->id)->exists()) {
                    DB::table('licenses')->insert((array) $row);
                }
            }
        }
        $setting = fn (string $key) => $legacy('system_settings') ? $old('system_settings', fn ($q) => $q->where('key', $key))->first()?->value : null;
        if (($contact = $setting('license.contact')) !== null && ! DB::table('system_settings')->where('key', 'license.contact')->exists()) {
            DB::table('system_settings')->insert(['key' => 'license.contact', 'value' => $contact, 'created_at' => now(), 'updated_at' => now()]);
        }

        // 2. Developer accounts (same phone, same PIN).
        $developers = collect();
        if ($legacy('users') && $legacy('model_has_roles') && $legacy('roles')) {
            $roleId = $old('roles', fn ($q) => $q->where('name', 'developer'))->first()?->id;
            if ($roleId) {
                $ids = $old('model_has_roles', fn ($q) => $q->where('role_id', $roleId))->pluck('model_id');
                $developers = $old('users', fn ($q) => $q->whereIn('id', $ids));
            }
        }
        $map = []; // original user id → HQ user id
        foreach ($developers as $d) {
            $user = User::query()->where('phone', $d->phone)->first();
            if (! $user) {
                $user = new User;
                $user->forceFill([
                    'name' => $d->name, 'phone' => $d->phone, 'pin_length' => $d->pin_length,
                    'status' => UserStatus::Active, 'approved_at' => now(),
                ]);
                $user->setRawAttributes(['password' => $d->password] + $user->getAttributes()); // keep the PIN hash as is
                $user->save();
            }
            $user->assignRole(['developer', User::ROLE_ADMIN]);
            $map[$d->id] = $user->id;
        }

        // Payment history; "entered by" points at the HQ copy of that developer (or nobody).
        if ($legacy('license_payments')) {
            foreach ($old('license_payments') as $row) {
                if (! DB::table('license_payments')->where('id', $row->id)->exists()) {
                    $row->created_by = $map[$row->created_by] ?? null;
                    DB::table('license_payments')->insert((array) $row);
                }
            }
        }

        // 3. The original club as a folder club that never expires.
        $name = $setting('brand.name');
        $name = is_string($name) ? (json_decode($name, true) ?? $name) : null;
        $license = License::query()->create([
            'club_name' => $name ?: 'চাপদে', 'slug' => $slug,
            'domain' => rtrim(config('app.url'), '/').'/'.$slug,
            'key' => 'CHD-'.strtoupper(Str::random(24)), 'secret' => Str::random(64),
            'monthly_fee' => 0, 'status' => 'active', 'expires_at' => '2099-12-31',
            'note' => 'Original install (moved into a folder)',
        ]);

        // 4. From now on /{slug} is that club (its unprefixed tables and files).
        Tenancy::write(Tenancy::all() + [$slug => ['id' => $license->id, 'prefix' => '', 'legacy' => true]]);
        Audit::log('license.hq_split', $license, ['slug' => $slug, 'developers' => $developers->count()]);

        return "split: original club now at /{$slug}, {$developers->count()} developer account(s) copied";
    }
}
