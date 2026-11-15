<?php

namespace App\Livewire\Auth;

use App\Support\Audit;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class ConfirmPin extends Component
{
    public string $pin = '';

    public function confirm()
    {
        $user = auth()->user();
        $key = 'pin-confirm:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->reset('pin');
            $this->addError('pin', __('ui.too_many_requests'));
            $this->dispatch('pin-error');

            return;
        }
        if (! Hash::check($this->pin, $user->password)) {
            RateLimiter::hit($key, 900);
            $this->reset('pin');
            $this->addError('pin', __('ui.current_pin_wrong'));
            $this->dispatch('pin-error');
            if (RateLimiter::tooManyAttempts($key, 5)) {
                Audit::log('auth.pin_confirm_locked', $user);
            }

            return;
        }
        RateLimiter::clear($key);
        session()->put('pin_confirmed_at', time());

        return $this->redirect(session()->pull('url.pin_intended', route('admin.dashboard')));
    }

    public function render()
    {
        return view('livewire.auth.confirm-pin')->title(__('ui.pin_confirm_title'));
    }
}
