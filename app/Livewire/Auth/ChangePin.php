<?php

namespace App\Livewire\Auth;

use App\Rules\SecurePin;
use App\Support\Audit;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class ChangePin extends Component
{
    public int $step = 1; // 1 current, 2 new, 3 confirm

    public int $pinLength = 4;

    public string $current = '';

    public string $pin = '';

    public string $pinConfirm = '';

    public function mount(): void
    {
        $user = auth()->user();
        $this->pinLength = $user->isStaff() ? 6 : $user->pin_length;
    }

    public function getForcedProperty(): bool
    {
        $u = auth()->user();

        return $u->must_change_pin || ($u->isStaff() && $u->pin_length < 6);
    }

    public function checkCurrent(): void
    {
        if (! Hash::check($this->current, auth()->user()->password)) {
            $this->reset('current');
            $this->addError('current', __('ui.current_pin_wrong'));
            $this->dispatch('pin-error');

            return;
        }
        $this->resetErrorBag();
        $this->step = 2;
    }

    public function setLength(int $len): void
    {
        if (auth()->user()->isStaff() || ! in_array($len, [4, 6], true)) {
            return;
        }
        $this->pinLength = $len;
        $this->reset('pin');
    }

    public function choosePin(): void
    {
        $user = auth()->user();
        $v = validator(['pin' => $this->pin], ['pin' => [new SecurePin($user->phone, $user->isStaff())]]);
        if ($v->fails() || Hash::check($this->pin, $user->password)) {
            $this->addError('pin', $v->errors()->first('pin') ?: __('ui.pin_rule_weak'));
            $this->reset('pin');
            $this->dispatch('pin-error');

            return;
        }
        $this->resetErrorBag();
        $this->step = 3;
    }

    public function confirmPin()
    {
        if (! hash_equals($this->pin, $this->pinConfirm)) {
            $this->reset('pin', 'pinConfirm');
            $this->addError('pin', __('ui.pin_mismatch'));
            $this->step = 2;
            $this->dispatch('pin-error');

            return;
        }

        $user = auth()->user();
        $user->forceFill([
            'password' => $this->pin,
            'pin_length' => strlen($this->pin),
            'must_change_pin' => false,
        ])->save();
        Audit::log('member.pin_changed', $user);

        session()->flash('toast', __('ui.pin_changed'));

        return $this->redirect($user->isStaff() ? route('admin.dashboard') : route('home'));
    }

    public function render()
    {
        return view('livewire.auth.change-pin')->title(__('ui.change_pin'));
    }
}
