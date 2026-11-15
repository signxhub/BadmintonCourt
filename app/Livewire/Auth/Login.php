<?php

namespace App\Livewire\Auth;

use App\Actions\Auth\AttemptPinLogin;
use App\Models\User;
use App\Support\Phone;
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

    public int $step = 1; // 1 = phone, 2 = PIN

    public int $pinLength = 4;

    public function continue(): void
    {
        $this->validate(['phone' => ['required', 'string', 'max:20']]);
        $phone = Phone::normalize($this->phone);
        if (! Phone::isValid($phone)) {
            $this->addError('phone', __('ui.phone_invalid'));

            return;
        }
        $this->phone = $phone;
        // Show the right number of dots without revealing whether the account exists.
        $this->pinLength = (int) (User::query()->where('phone', $phone)->value('pin_length') ?: 4);
        $this->step = 2;
    }

    public function back(): void
    {
        $this->reset('pin');
        $this->step = 1;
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

        return $this->redirectIntended($user->isStaff() ? route('admin.dashboard') : route('home'), navigate: false);
    }

    public function render()
    {
        return view('livewire.auth.login')->title(__('ui.login_title'));
    }
}
