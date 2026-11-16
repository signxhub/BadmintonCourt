<?php

namespace App\Livewire\Auth;

use App\Actions\Auth\AttemptPinLogin;
use App\Models\User;
use App\Rules\BdPhone;
use App\Rules\SecurePin;
use App\Support\Audit;
use App\Support\Phone;
use App\Support\Tenancy;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class Login extends Component
{
    public string $phone = '';

    public string $pin = '';

    public bool $remember = true;

    public int $step = 1; // 1 = phone, 2 = PIN, 3 = first-time name, 4 = new PIN, 5 = confirm PIN

    public string $name = '';

    public string $newPin = '';

    public string $newPinConfirm = '';

    public int $pinLength = 4;

    public function continue(): void
    {
        $this->validate(['phone' => ['required', new BdPhone]]);
        $phone = Phone::normalize($this->phone);
        if (! Phone::isValid($phone)) {
            $this->addError('phone', __('ui.phone_invalid'));

            return;
        }
        $this->phone = $phone;
        // Added by staff with just this number: ask for a name and a new PIN first.
        if (User::query()->where('phone', $phone)->where('needs_setup', true)->exists()) {
            $this->step = 3;

            return;
        }
        // Show the right number of dots without revealing whether the account exists.
        $this->pinLength = (int) (User::query()->where('phone', $phone)->value('pin_length') ?: 4);
        $this->step = 2;
    }

    public function back(): void
    {
        $this->reset('pin', 'name', 'newPin', 'newPinConfirm');
        $this->resetErrorBag();
        $this->step = 1;
    }

    public function setupName(): void
    {
        $this->validate(['name' => ['required', 'string', 'min:2', 'max:120']]);
        $this->step = 4;
    }

    public function setupPin(): void
    {
        $this->resetErrorBag();
        $v = validator(['pin' => $this->newPin], ['pin' => ['required', 'digits:4', new SecurePin($this->phone)]]);
        if ($v->fails()) {
            $this->addError('newPin', $v->errors()->first('pin'));
            $this->reset('newPin');
            $this->dispatch('pin-error');

            return;
        }
        $this->step = 5;
        $this->dispatch('pin-clear');
    }

    public function setupConfirm()
    {
        if (! hash_equals($this->newPin, $this->newPinConfirm)) {
            $this->addError('newPinConfirm', __('ui.pin_mismatch'));
            $this->reset('newPin', 'newPinConfirm');
            $this->step = 4;
            $this->dispatch('pin-error');

            return;
        }
        $key = 'pin-setup:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('newPinConfirm', __('ui.too_many_requests'));

            return;
        }
        RateLimiter::hit($key, 3600);

        $user = User::query()->where('phone', $this->phone)->where('needs_setup', true)->first();
        if (! $user) { // already set up meanwhile
            $this->back();

            return;
        }
        $user->forceFill([
            'name' => trim($this->name), 'password' => $this->newPin, 'pin_length' => 4,
            'needs_setup' => false, 'must_change_pin' => false, 'last_login_at' => now(),
        ])->save();
        Audit::log('member.setup_done', $user);
        Auth::login($user, $this->remember);
        session()->regenerate();

        return $this->redirect(route('home'), navigate: false);
    }

    public function login(AttemptPinLogin $action)
    {
        $key = 'pin-login:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 20)) {
            $this->addError('pin', __('ui.too_many_requests'));
            $this->dispatch('pin-error');

            return;
        }
        RateLimiter::hit($key, 60);

        try {
            $user = $action->handle($this->phone, $this->pin, $this->remember);
        } catch (ValidationException $e) {
            $this->reset('pin');
            $this->addError('pin', $e->validator->errors()->first('pin'));
            $this->dispatch('pin-error');

            return;
        }

        // The HQ root only has the developer panel; everything else lives in a club folder.
        if (Tenancy::hq() && ! Tenancy::current()) {
            return $this->redirectIntended(route('developer'), navigate: false);
        }

        return $this->redirectIntended($user->isStaff() ? route('admin.dashboard') : route('home'), navigate: false);
    }

    public function render()
    {
        return view('livewire.auth.login')->title(__('ui.login_title'));
    }
}
