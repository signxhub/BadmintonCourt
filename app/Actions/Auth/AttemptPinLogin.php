<?php

namespace App\Actions\Auth;

use App\Enums\UserStatus;
use App\Models\User;
use App\Support\Audit;
use App\Support\Phone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AttemptPinLogin
{
    /**
     * @throws ValidationException with a user-facing message on any failure
     */
    public function handle(string $phoneInput, string $pinInput, bool $remember): User
    {
        $phone = Phone::normalize($phoneInput);
        $pin = Phone::asciiDigits($pinInput);
        $cfg = config('chapde.pin');

        $user = User::query()->where('phone', $phone)->first();

        // Same generic message for unknown phone and wrong PIN.
        $fail = fn (string $key, array $r = []) => throw ValidationException::withMessages(['pin' => __($key, $r)]);

        if (! $user) {
            Hash::check($pin, Hash::make('timing-equaliser')); // keep response time similar
            $fail('ui.login_failed');
        }

        if ($user->security_locked) {
            $fail('ui.login_security_locked');
        }

        if ($user->isTemporarilyLocked()) {
            $fail('ui.login_temp_locked', ['minutes' => bn_digits(max(1, (int) ceil(now()->diffInSeconds($user->locked_until) / 60)))]);
        }

        if (! Hash::check($pin, $user->password)) {
            DB::transaction(function () use ($user, $cfg) {
                $u = User::query()->lockForUpdate()->find($user->id);
                $u->failed_pin_attempts++;
                if ($u->failed_pin_attempts >= $cfg['max_attempts']) {
                    $u->failed_pin_attempts = 0;
                    $u->pin_lockouts++;
                    $u->locked_until = now()->addMinutes($cfg['lockout_minutes']);
                    if ($u->pin_lockouts >= $cfg['lockouts_before_admin_unlock']) {
                        $u->security_locked = true;
                    }
                    Audit::log($u->security_locked ? 'auth.account_locked' : 'auth.temp_locked', $u, ['attempts' => $cfg['max_attempts']]);
                }
                $u->save();
            });
            $fail('ui.login_failed');
        }

        if ($user->status === UserStatus::Pending) {
            $fail('ui.login_pending');
        }

        if ($user->status !== UserStatus::Active) {
            $fail('ui.login_inactive');
        }

        $user->forceFill([
            'failed_pin_attempts' => 0,
            'pin_lockouts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
        ])->save();

        $guard = Auth::guard('web');
        $guard->setRememberDuration($cfg['remember_days'] * 24 * 60);
        $guard->login($user, $remember);
        if (request()->hasSession()) {
            request()->session()->regenerate();
        }

        Audit::log('auth.login', $user);

        return $user;
    }
}
