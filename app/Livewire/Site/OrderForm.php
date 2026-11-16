<?php

namespace App\Livewire\Site;

use App\Models\Order;
use App\Rules\BdPhone;
use App\Support\EmvQr;
use App\Support\MetaPixel;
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

    /** 1 = details, 2 = payment */
    public int $step = 1;

    public string $method = '';

    public string $trx_id = '';

    public string $sender = '';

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

    /** Payment options the developer has set up: bkash, nagad, bangla_qr. */
    public static function methods(): array
    {
        return array_values(array_filter([
            setting('site.pay_bkash') ? 'bkash' : null,
            setting('site.pay_nagad') ? 'nagad' : null,
            EmvQr::isValid(setting('site.bangla_qr')) ? 'bangla_qr' : null,
        ]));
    }

    private function chosenPlan(): ?array
    {
        return collect((array) setting('site.plans', []))->firstWhere('key', $this->plan);
    }

    /** Step 1 → 2: details are fine, now pay. */
    public function next(): void
    {
        abort_if(Tenancy::current() !== null, 404);
        if (! $this->validDetails()) {
            return;
        }
        if (! $this->chosenPlan()) {
            $this->addError('plan', __('site.choose_a_plan'));

            return;
        }
        $this->method = $this->method ?: (self::methods()[0] ?? '');
        $this->step = 2;
        $this->toTop();
        $this->pixel('InitiateCheckout', $this->chosenPlan());
    }

    public function back(): void
    {
        $this->step = 1;
        $this->toTop();
    }

    /**
     * Each step has a different height (the details form is long, the payment step
     * short): bring the form's top into view so the visitor isn't left in the footer.
     */
    private function toTop(): void
    {
        $this->dispatch('order-form-top');
    }

    private function validDetails(): bool
    {
        $this->slug = strtolower(trim($this->slug));
        $this->validate([
            'club_name' => 'required|string|min:2|max:150',
            'area' => 'nullable|string|max:190',
            'contact_name' => 'required|string|min:2|max:120',
            'phone' => ['required', new BdPhone],
            'email' => 'nullable|email|max:190',
            'slug' => ['nullable', 'regex:/^[a-z][a-z0-9-]{2,29}$/'],
            'plan' => 'nullable|string|max:40',
            'message' => 'nullable|string|max:1000',
        ], [], [
            'club_name' => __('site.f_club'), 'contact_name' => __('site.f_name'), 'phone' => __('ui.phone'), 'slug' => __('site.f_slug'),
        ]);
        if (! Phone::isValid(Phone::normalize($this->phone))) {
            $this->addError('phone', __('ui.phone_invalid'));

            return false;
        }

        return true;
    }

    public function submit(): void
    {
        abort_if(Tenancy::current() !== null, 404);
        if (! $this->validDetails() || ! ($plan = $this->chosenPlan())) {
            $this->step = 1;
            $this->toTop();

            return;
        }
        $methods = self::methods();
        if ($methods) {
            $this->validate([
                'method' => ['required', 'in:'.implode(',', $methods)],
                'trx_id' => ['required', 'string', 'min:4', 'max:60'],
                'sender' => ['nullable', new BdPhone],
            ], [], ['trx_id' => __('wallet.trx_id')]);
            if (Order::query()->where('method', $this->method)->where('trx_id', strtoupper(trim($this->trx_id)))->exists()) {
                $this->addError('trx_id', __('site.trx_used'));

                return;
            }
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

        $order = Order::query()->create([
            'club_name' => trim($this->club_name), 'area' => trim($this->area) ?: null, 'contact_name' => trim($this->contact_name),
            'phone' => Phone::normalize($this->phone), 'email' => trim($this->email) ?: null, 'slug' => $this->slug ?: null,
            'message' => trim($this->message) ?: null, 'plan' => $plan['key'], 'amount' => $plan['price'], 'months' => (int) ($plan['months'] ?? 1), 'days' => (int) ($plan['days'] ?? 0) ?: null,
            'method' => $methods ? $this->method : null, 'trx_id' => $methods ? strtoupper(trim($this->trx_id)) : null,
            'sender' => trim($this->sender) ?: null, 'status' => 'pending', 'ip' => request()->ip(),
        ]);
        $this->sent = true;
        $this->toTop();
        $this->dispatch('celebrate');
        // Browser and server send the same event ID: Meta counts the order once.
        $this->pixel('Purchase', $plan, 'order-'.$order->id);
        MetaPixel::server('Purchase', 'order-'.$order->id, $this->pixelData($plan),
            ['phone' => $order->phone, 'email' => $order->email, 'name' => $order->contact_name]);
    }

    /** A Meta Pixel event in the visitor's browser (no-op when the pixel is off). */
    private function pixel(string $event, ?array $plan, ?string $id = null): void
    {
        if (MetaPixel::id() && $plan) {
            $this->dispatch('meta-pixel', name: $event, data: $this->pixelData($plan), id: $id);
        }
    }

    private function pixelData(array $plan): array
    {
        return [
            'value' => (float) $plan['price'], 'currency' => 'BDT', 'content_type' => 'product',
            'content_ids' => [(string) $plan['key']], 'content_name' => (string) $plan['name'], 'num_items' => 1,
        ];
    }

    public function render()
    {
        $plan = $this->chosenPlan();
        $qr = null;
        if ($this->step === 2 && $plan && $this->method === 'bangla_qr' && EmvQr::isValid(setting('site.bangla_qr'))) {
            $qr = EmvQr::parse(setting('site.bangla_qr'))->withAmount($plan['price']);
        }

        return view('livewire.site.order-form', [
            'plans' => (array) setting('site.plans', []), 'chosen' => $plan, 'methods' => self::methods(), 'qr' => $qr,
        ]);
    }
}
