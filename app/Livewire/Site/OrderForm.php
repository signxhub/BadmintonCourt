<?php

namespace App\Livewire\Site;

use App\Models\Order;
use App\Support\Phone;
use App\Support\Tenancy;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

/** "Order now" on the product site → a new order in the developer panel. */
class OrderForm extends Component
{
    public string $club_name = '';

    public string $area = '';

    public string $contact_name = '';

    public string $phone = '';

    public string $email = '';

    public string $slug = '';

    public string $plan = '';

    public string $message = '';

    /** Honeypot: people never see or fill it. */
    public string $website = '';

    #[Locked]
    public bool $sent = false;

    public function mount(): void
    {
        abort_if(Tenancy::current() !== null, 404);
        $plans = (array) setting('site.plans', []);
        $this->plan = collect($plans)->firstWhere('popular', true)['key'] ?? ($plans[0]['key'] ?? '');
    }

    #[On('choose-plan')]
    public function choosePlan(string $key): void
    {
        $this->plan = $key;
    }

    public function submit(): void
    {
        abort_if(Tenancy::current() !== null, 404);
        $this->slug = strtolower(trim($this->slug));
        $data = $this->validate([
            'club_name' => 'required|string|min:2|max:150',
            'area' => 'nullable|string|max:190',
            'contact_name' => 'required|string|min:2|max:120',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:190',
            'slug' => ['nullable', 'regex:/^[a-z][a-z0-9-]{2,29}$/'],
            'plan' => 'nullable|string|max:40',
            'message' => 'nullable|string|max:1000',
        ], [], [
            'club_name' => __('site.f_club'), 'contact_name' => __('site.f_name'), 'phone' => __('ui.phone'), 'slug' => __('site.f_slug'),
        ]);
        $phone = Phone::normalize($data['phone']);
        if (! Phone::isValid($phone)) {
            $this->addError('phone', __('ui.phone_invalid'));

            return;
        }
        if ($this->website !== '') { // bots
            $this->sent = true;

            return;
        }
        $key = 'site-order:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('message', __('ui.too_many_requests'));

            return;
        }
        RateLimiter::hit($key, 3600);

        Order::query()->create(['phone' => $phone, 'ip' => request()->ip(), 'status' => 'new'] + array_map(fn ($v) => $v === '' ? null : $v, $data));
        $this->sent = true;
        $this->dispatch('celebrate');
    }

    public function render()
    {
        return view('livewire.site.order-form', ['plans' => (array) setting('site.plans', [])]);
    }
}
