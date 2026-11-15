<?php

namespace App\Actions\Members;

use App\Domain\Wallet\WalletLedger;
use App\Enums\UserStatus;
use App\Models\User;
use App\Rules\SecurePin;
use App\Support\Audit;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ManageMember
{
    /**
     * Staff adds a member at the desk: active immediately, with a one-time PIN
     * the member must change at first login. Only an Admin may create staff.
     *
     * @return array{0: User, 1: string} the member and their temporary PIN
     */
    public function addMember(string $name, string $phoneInput, string $role, User $actor): array
    {
        abort_unless($actor->isAdmin() || $actor->can('member.approve'), 403);
        if ($role !== User::ROLE_MEMBER) {
            abort_unless($actor->isAdmin(), 403);
        }
        abort_unless(in_array($role, [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_MEMBER], true), 422);

        $phone = Phone::normalize($phoneInput);
        if (! Phone::isValid($phone)) {
            throw ValidationException::withMessages(['newPhone' => __('ui.phone_invalid')]);
        }
        if (User::query()->where('phone', $phone)->exists()) {
            throw ValidationException::withMessages(['newPhone' => __('ui.phone_taken')]);
        }

        $length = $role === User::ROLE_MEMBER ? 4 : 6;
        do {
            $temp = str_pad((string) random_int(0, 10 ** $length - 1), $length, '0', STR_PAD_LEFT);
        } while (SecurePin::isWeak($temp, $phone));

        $user = DB::transaction(function () use ($name, $phone, $temp, $length, $role, $actor) {
            $user = User::query()->create([
                'name' => trim($name), 'phone' => $phone, 'password' => $temp, 'pin_length' => $length,
                'status' => UserStatus::Active, 'must_change_pin' => true,
            ]);
            $user->forceFill(['approved_at' => now(), 'approved_by' => $actor->id])->save();
            $user->assignRole($role);
            app(WalletLedger::class)->walletFor($user);

            return $user;
        });
        Audit::log('member.added', $user, ['role' => $role]);

        return [$user, $temp];
    }

    /**
     * Staff add someone by phone number only (no account yet) – e.g. straight into
     * the queue. The account is active with no usable PIN; the first time the
     * person logs in with that number they give their name and choose a PIN.
     * An existing number returns that member instead.
     */
    public function addByPhone(string $phoneInput, ?string $name, User $actor): User
    {
        abort_unless($actor->can('booking.manage') || $actor->can('match.start') || $actor->isAdmin(), 403);
        $phone = Phone::normalize($phoneInput);
        if (! Phone::isValid($phone)) {
            throw ValidationException::withMessages(['phone' => __('ui.phone_invalid')]);
        }
        if ($existing = User::query()->where('phone', $phone)->first()) {
            return $existing;
        }
        $name = trim((string) $name) ?: __('ui.guest_name', ['phone' => bn_digits(substr($phone, -4))]);

        $user = DB::transaction(function () use ($name, $phone, $actor) {
            $user = User::query()->create([
                'name' => mb_substr($name, 0, 120), 'phone' => $phone,
                'password' => Str::random(40), // never shown, never usable: the PIN is set on first login
                'pin_length' => 4, 'status' => UserStatus::Active, 'needs_setup' => true,
            ]);
            $user->forceFill(['approved_at' => now(), 'approved_by' => $actor->id])->save();
            $user->assignRole(User::ROLE_MEMBER);
            app(WalletLedger::class)->walletFor($user);

            return $user;
        });
        Audit::log('member.added_by_phone', $user, ['by' => $actor->id]);

        return $user;
    }

    public function approve(User $member, User $actor): void
    {
        abort_unless($actor->can('member.approve'), 403);
        if ($member->status !== UserStatus::Pending) {
            return;
        }

        $member->forceFill(['status' => UserStatus::Active, 'approved_at' => now(), 'approved_by' => $actor->id])->save();
        Audit::log('member.approved', $member);
    }

    public function setStatus(User $member, UserStatus $status, User $actor, ?string $reason): void
    {
        abort_unless($actor->isAdmin(), 403);
        $this->guardSelf($member, $actor);

        $before = $member->status->value;
        $member->forceFill(['status' => $status])->save();
        Audit::log('member.status_changed', $member, ['before' => $before, 'after' => $status->value], $reason);
    }

    /** Issue a temporary PIN the member must change at next login. */
    public function resetPin(User $member, User $actor): string
    {
        abort_unless($actor->can('member.reset_pin'), 403);
        if ($member->isAdmin() && ! $actor->isAdmin()) {
            abort(403);
        }

        $length = $member->isStaff() ? 6 : 4;
        do {
            $temp = str_pad((string) random_int(0, 10 ** $length - 1), $length, '0', STR_PAD_LEFT);
        } while (SecurePin::isWeak($temp, $member->phone));

        $member->forceFill([
            'password' => $temp,
            'pin_length' => $length,
            'must_change_pin' => true,
            'failed_pin_attempts' => 0,
            'pin_lockouts' => 0,
            'locked_until' => null,
            'security_locked' => false,
        ])->save();

        Audit::log('member.pin_reset', $member);

        return $temp;
    }

    public function unlock(User $member, User $actor): void
    {
        abort_unless($actor->can('member.reset_pin'), 403);
        $member->forceFill(['failed_pin_attempts' => 0, 'pin_lockouts' => 0, 'locked_until' => null, 'security_locked' => false])->save();
        Audit::log('member.unlocked', $member);
    }

    public function setRole(User $member, string $role, User $actor, ?string $reason): void
    {
        abort_unless($actor->isAdmin(), 403);
        $this->guardSelf($member, $actor);
        abort_unless(in_array($role, [User::ROLE_ADMIN, User::ROLE_MANAGER, User::ROLE_MEMBER], true), 422);

        // Staff must use 6-digit PINs: force a change if theirs is 4 digits.
        $before = $member->getRoleNames()->implode(',');
        DB::transaction(function () use ($member, $role) {
            $member->syncRoles([$role]);
            if ($role !== User::ROLE_MANAGER) {
                $member->syncPermissions([]);
            }
            if ($role !== User::ROLE_MEMBER && $member->pin_length < 6) {
                $member->forceFill(['must_change_pin' => true])->save();
            }
        });

        Audit::log('member.role_changed', $member, ['before' => $before, 'after' => $role], $reason);
    }

    public function setManagerPermissions(User $manager, array $permissions, User $actor): void
    {
        abort_unless($actor->isAdmin(), 403);
        if (! $manager->isManager()) {
            throw ValidationException::withMessages(['permissions' => __('ui.not_a_manager')]);
        }

        $allowed = collect(config('chapde.permissions'))->flatten()->all();
        $permissions = array_values(array_intersect($permissions, $allowed));

        $before = $manager->getDirectPermissions()->pluck('name')->sort()->values()->all();
        $manager->syncPermissions($permissions);
        Audit::log('manager.permissions_changed', $manager, ['before' => $before, 'after' => $permissions]);
    }

    private function guardSelf(User $member, User $actor): void
    {
        if ($member->is($actor)) {
            throw ValidationException::withMessages(['member' => __('ui.cannot_change_self')]);
        }
    }
}
