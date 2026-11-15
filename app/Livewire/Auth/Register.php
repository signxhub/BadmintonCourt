<?php

namespace App\Livewire\Auth;

use App\Actions\Members\RegisterMember;
use App\Models\User;
use App\Rules\SecurePin;
use App\Support\Phone;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class Register extends Component
{
    public string $name = '';

    public string $phone = '';

    public int $pinLength = 4;

    public string $pin = '';

    public string $pinConfirm = '';

    public int $step = 1; // 1 details, 2 create PIN, 3 confirm PIN, 4 done

    public function details(): void
    {
        abort_unless(setting('registration.open'), 403);

        $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string'],
            'pinLength' => ['required', 'in:4,6'],
        ]);

        $phone = Phone::normalize($this->phone);
        if (! Phone::isValid($phone)) {
            $this->addError('phone', __('ui.phone_invalid'));

            return;
        }
        if ($existing = User::query()->where('phone', $phone)->first()) {
            $this->addError('phone', $existing->needs_setup ? __('ui.phone_claim_hint') : __('ui.phone_taken'));

            return;
        }

        $this->phone = $phone;
        $this->step = 2;
    }

    public function choosePin(): void
    {
        $this->resetErrorBag();
        $validator = validator(['pin' => $this->pin], ['pin' => [new SecurePin($this->phone)]]);
        if ($validator->fails() || strlen($this->pin) !== $this->pinLength) {
            $this->addError('pin', $validator->errors()->first('pin') ?: __('ui.pin_rule_length'));
            $this->reset('pin');
            $this->dispatch('pin-error');

            return;
        }
        $this->step = 3;
        $this->dispatch('pin-clear');
    }

    public function confirmPin(RegisterMember $action): void
    {
        if (! hash_equals($this->pin, $this->pinConfirm)) {
            $this->addError('pinConfirm', __('ui.pin_mismatch'));
            $this->reset('pin', 'pinConfirm');
            $this->step = 2;
            $this->dispatch('pin-error');

            return;
        }

        // Max 5 new accounts per hour from one network (stops sign-up spam).
        if (RateLimiter::tooManyAttempts('register:'.request()->ip(), 5)) {
            $this->addError('pinConfirm', __('ui.too_many_requests'));
            $this->step = 2;

            return;
        }
        RateLimiter::hit('register:'.request()->ip(), 3600);

        if (User::query()->where('phone', $this->phone)->exists()) {
            $this->step = 1;
            $this->addError('phone', __('ui.phone_taken'));

            return;
        }

        $action->handle($this->name, $this->phone, $this->pin);
        $this->reset('pin', 'pinConfirm');
        $this->step = 4;
        $this->dispatch('celebrate');
    }

    public function back(): void
    {
        $this->reset('pin', 'pinConfirm');
        $this->step = max(1, $this->step - 1);
    }

    public function render()
    {
        return view('livewire.auth.register')->title(__('ui.register_title'));
    }
}
