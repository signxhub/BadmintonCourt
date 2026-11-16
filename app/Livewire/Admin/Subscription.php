<?php

namespace App\Livewire\Admin;

use App\Domain\Licensing\Plans;
use App\Models\License;
use App\Models\Order;
use App\Rules\BdPhone;
use App\Support\EmvQr;
use App\Support\Tenancy;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * A club's own plan: what it is on, until when, and upgrading (pay the
 * difference) or renewing – paid by bKash/Nagad/Bangla QR, confirmed by the
 * developer in /developer → Orders. Reachable even after the plan has ended.
 */
#[Layout('layouts.admin')]
class Subscription extends Component
{
    #[Locked]
    public ?string $kind = null;          // upgrade | renew

    #[Locked]
    public ?string $plan = null;

    public string $method = '';

    public string $trx_id = '';

    public string $sender = '';

    public function mount(): void
    {
        $slug = Tenancy::current();
        abort_unless($slug && ! (Tenancy::entry($slug)['legacy'] ?? false), 404);
    }

    private function license(): ?License
    {
        return Tenancy::landlord(fn () => License::query()->find(Tenancy::id(Tenancy::current())));
    }

    /** @return array{0: ?array, 1: int} the chosen plan and what to pay now */
    private function chosen(?License $l): array
    {
        $list = $this->kind === 'upgrade' && $l ? Plans::upgrades($l) : Plans::renewals();
        $p = collect($list)->firstWhere('key', $this->plan);

        return [$p, (int) ($p['pay'] ?? 0)];
    }

    public static function methods(): array
    {
        return array_values(array_filter([
            Plans::hq('site.pay_bkash') ? 'bkash' : null,
            Plans::hq('site.pay_nagad') ? 'nagad' : null,
            EmvQr::isValid((string) Plans::hq('site.bangla_qr')) ? 'bangla_qr' : null,
        ]));
    }

    public function choose(string $kind, string $key): void
    {
        abort_unless(in_array($kind, ['upgrade', 'renew'], true), 422);
        $this->kind = $kind;
        $this->plan = $key;
        abort_unless($this->chosen($this->license())[0], 422);
        $this->method = self::methods()[0] ?? '';
        $this->reset('trx_id', 'sender');
        $this->resetErrorBag();
    }

    public function back(): void
    {
        $this->reset('kind', 'plan', 'method', 'trx_id', 'sender');
    }

    public function submit(): void
    {
        $l = $this->license();
        [$p, $pay] = $this->chosen($l);
        abort_unless($l && $p, 422);
        $methods = self::methods();
        $this->validate([
            'method' => ['required', 'in:'.implode(',', $methods ?: ['none'])],
            'trx_id' => 'required|string|min:6|max:40|alpha_num',
            'sender' => ['nullable', new BdPhone],
        ]);
        $trx = strtoupper(trim($this->trx_id));
        if (Tenancy::landlord(fn () => Order::query()->where('method', $this->method)->where('trx_id', $trx)->exists())) {
            $this->addError('trx_id', __('site.trx_used'));

            return;
        }
        if (! RateLimiter::attempt('plan-order:'.$l->id, 5, fn () => true, 3600)) {
            $this->addError('trx_id', __('ui.too_many_requests'));

            return;
        }
        $user = auth()->user();
        Tenancy::landlord(fn () => Order::query()->create([
            'kind' => $this->kind, 'license_id' => $l->id, 'club_name' => $l->club_name, 'slug' => $l->slug,
            'contact_name' => $user->name, 'phone' => $user->phone,
            'plan' => $p['key'], 'from_plan' => $this->kind === 'upgrade' ? $l->plan : null,
            'amount' => $pay, 'months' => (int) ($p['months'] ?? 0), 'days' => (int) ($p['days'] ?? 0) ?: null,
            'method' => $this->method, 'trx_id' => $trx, 'sender' => trim($this->sender) ?: null, 'status' => 'pending',
        ]));
        $this->back();
        $this->dispatch('toast', message: __('ui.plan_request_sent'));
    }

    public function render()
    {
        $l = $this->license();
        [$p, $pay] = $this->chosen($l);
        $pending = $l ? Tenancy::landlord(fn () => Order::query()->where('license_id', $l->id)->whereIn('kind', ['upgrade', 'renew'])
            ->whereIn('status', ['pending', 'paid'])->latest('id')->first()) : null;
        $qr = null;
        if ($p && $this->method === 'bangla_qr' && EmvQr::isValid((string) Plans::hq('site.bangla_qr'))) {
            $qr = EmvQr::parse((string) Plans::hq('site.bangla_qr'))->withAmount($pay);
        }

        return view('livewire.admin.subscription', [
            'license' => $l,
            'current' => $l?->plan ? Plans::find($l->plan) : null,
            'upgrades' => $l ? Plans::upgrades($l) : [],
            'renewals' => Plans::renewals(),
            'chosenPlan' => $p,
            'pay' => $pay,
            'methods' => self::methods(),
            'qr' => $qr,
            'pending' => $pending,
            'payTo' => fn (string $m) => (string) Plans::hq('site.pay_'.$m),
        ])->title(__('ui.nav_subscription'));
    }
}
