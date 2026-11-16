<?php

namespace App\Livewire\Developer;

use App\Domain\Licensing\ClubProvisioner;
use App\Domain\Licensing\LicenseServer;
use App\Domain\Licensing\Plans;
use App\Models\License;
use App\Models\LicensePayment;
use App\Models\Order;
use App\Rules\BdPhone;
use App\Support\Audit;
use App\Support\EmvQr;
use App\Support\Phone;
use App\Support\Settings;
use App\Support\Tenancy;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.developer')]
class Licenses extends Component
{
    #[Url]
    public string $filter = 'all';

    #[Url]
    public string $tab = 'clubs'; // clubs | orders | site

    /** Order being turned into a club (marked converted when the club is created). */
    public ?int $fromOrder = null;

    // Product site settings
    public string $site_name = '';

    public string $site_tagline = '';

    public string $demo_url = '';

    public string $demo_phone = '';

    public string $demo_pin = '';

    public string $whatsapp = '';

    public string $site_email = '';

    public string $pay_bkash = '';

    public string $pay_nagad = '';

    public string $facebook = '';

    public bool $meta_enabled = false;

    public string $meta_pixel_id = '';

    /** Write-only: the saved token is never sent to the browser; blank keeps it. */
    public string $meta_capi_token = '';

    public bool $meta_capi_clear = false;

    public string $meta_test_code = '';

    public string $meta_domain_verify = '';

    /** @var array<int, array{key:string, name:string, price:int|string, per:string, note:string, popular:bool}> */
    public array $plans = [];

    public ?int $selectedId = null;

    // New club
    public string $club_name = '';

    public string $contact_name = '';

    public string $contact_phone = '';

    public string $slug = '';

    public string $admin_name = '';

    public string $admin_phone = '';

    /** Shown once after a club is created: where it lives and the admin's one-time PIN. */
    public ?array $created = null;

    /** Typed folder (or club) name to confirm a permanent delete. */
    public string $confirmDelete = '';

    public string $monthly_fee = '';

    // Payment
    public string $amount = '';

    public int $months = 1;

    public string $method = 'bkash';

    public string $reference = '';

    public string $note = '';

    public string $expiry = '';

    public string $contact = '';

    /** The plan a club is on (older clubs have none until it is set here). */
    public string $clubPlan = '';

    public string $clubPlanFrom = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->hasRole('developer'), 403);
        abort_if(Tenancy::current() !== null, 404); // only on the main site
        $this->contact = (string) setting('license.contact', '');
        $this->site_name = (string) setting('site.name');
        $this->site_tagline = (string) setting('site.tagline');
        $this->demo_url = (string) setting('site.demo_url');
        $this->demo_phone = (string) setting('site.demo_phone');
        $this->demo_pin = (string) setting('site.demo_pin');
        $this->whatsapp = (string) setting('site.whatsapp');
        $this->site_email = (string) setting('site.email');
        $this->pay_bkash = (string) setting('site.pay_bkash');
        $this->pay_nagad = (string) setting('site.pay_nagad');
        $this->facebook = (string) setting('site.facebook');
        $this->meta_enabled = (bool) setting('site.meta_enabled');
        $this->meta_pixel_id = (string) setting('site.meta_pixel_id');
        $this->meta_test_code = (string) setting('site.meta_test_code');
        $this->meta_domain_verify = (string) setting('site.meta_domain_verify');
        $this->plans = array_values((array) setting('site.plans', []));
    }

    // ── Orders ─────────────────────────────────────────────────────────────

    public function orderStatus(int $id, string $status): void
    {
        abort_unless(in_array($status, Order::STATUSES, true), 422);
        $o = Order::query()->findOrFail($id);
        abort_if($o->status === 'converted', 422);
        $o->update(['status' => $status, 'verified_at' => $status === 'paid' ? now() : $o->verified_at]);
        Audit::log('order.'.$status, $o, ['amount' => $o->amount, 'trx' => $o->trx_id]);

        // An existing club's upgrade or renewal takes effect as soon as the payment is confirmed.
        if ($status === 'paid' && in_array($o->kind, ['upgrade', 'renew'], true) && $o->license) {
            $plan = Plans::find($o->plan);
            if (! $plan) {
                $this->dispatch('toast', message: __('developer.plan_missing'), type: 'error');

                return;
            }
            app(LicenseServer::class)->applyPlan($o->license, $plan, $o->kind, (string) $o->amount, $o->method, $o->trx_id,
                __('developer.order_payment_note', ['id' => $o->id]), auth()->user());
            $o->update(['status' => 'converted']);
            $this->dispatch('toast', message: __('developer.plan_applied', ['club' => $o->club_name]));
        }
    }

    /** Open "new club" filled in from an order. */
    public function orderToClub(int $id): void
    {
        $o = Order::query()->findOrFail($id);
        $plans = collect((array) setting('site.plans', []));
        $this->fromOrder = $o->id;
        $this->club_name = $o->club_name;
        $this->contact_name = $o->contact_name;
        $this->contact_phone = $o->phone;
        $this->admin_name = $o->contact_name;
        $this->admin_phone = $o->phone;
        $this->slug = (string) $o->slug;
        $this->monthly_fee = (string) ($plans->firstWhere('key', 'monthly')['price'] ?? $plans->first()['price'] ?? '');
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'new-club');
    }

    // ── Product site ───────────────────────────────────────────────────────

    /** Bangla QR for order payments (the browser reads the uploaded image). */
    public function saveSiteQr(string $payload, Settings $settings): void
    {
        $payload = trim($payload);
        if (strlen($payload) > 600 || ! EmvQr::isValid($payload)) {
            $this->dispatch('toast', message: __('wallet.bangla_qr_invalid'), type: 'error');

            return;
        }
        $settings->set('site.bangla_qr', $payload, auth()->id());
        $this->dispatch('toast', message: __('wallet.bangla_qr_saved'));
    }

    public function removeSiteQr(Settings $settings): void
    {
        $settings->set('site.bangla_qr', null, auth()->id());
    }

    public function addPlan(): void
    {
        $this->plans[] = ['key' => 'plan'.(count($this->plans) + 1), 'name' => '', 'price' => '', 'months' => 1, 'days' => 0, 'per' => 'মাস', 'note' => '', 'popular' => false, 'first_only' => false];
    }

    public function removePlan(int $i): void
    {
        unset($this->plans[$i]);
        $this->plans = array_values($this->plans);
    }

    public function saveSite(Settings $settings): void
    {
        $this->validate([
            'site_name' => 'required|string|max:60', 'site_tagline' => 'nullable|string|max:120',
            'demo_url' => 'nullable|string|max:190', 'demo_phone' => ['nullable', new BdPhone], 'demo_pin' => 'nullable|string|max:10',
            'whatsapp' => ['nullable', new BdPhone], 'site_email' => 'nullable|email|max:190',
            'pay_bkash' => ['nullable', new BdPhone], 'pay_nagad' => ['nullable', new BdPhone],
            'plans' => 'array|max:6', 'plans.*.name' => 'required|string|max:40', 'plans.*.price' => 'required|numeric|min:0',
            'plans.*.months' => 'required|integer|min:0|max:36', 'plans.*.days' => 'nullable|integer|min:0|max:90',
            'plans.*.per' => 'required|string|max:20', 'plans.*.note' => 'nullable|string|max:80',
            'facebook' => ['nullable', 'url:https', 'max:190', 'regex:#^https://(www\.|m\.)?(facebook|fb)\.com/#i'],
            'meta_pixel_id' => [$this->meta_enabled ? 'required' : 'nullable', 'regex:/^\d{10,20}$/'],
            'meta_capi_token' => 'nullable|string|min:20|max:500', 'meta_test_code' => 'nullable|alpha_num|max:40',
            'meta_domain_verify' => 'nullable|string|max:300',
        ], [], ['facebook' => __('developer.site_facebook'), 'meta_pixel_id' => __('developer.meta_pixel_id'), 'meta_capi_token' => __('developer.meta_capi_token')]);
        $plans = collect($this->plans)->values()->map(fn ($p, $i) => [
            'key' => preg_replace('/[^a-z0-9_-]/', '', strtolower((string) ($p['key'] ?? ''))) ?: 'plan'.($i + 1),
            'name' => trim($p['name']), 'price' => (int) round((float) $p['price']),
            // Days win when set (e.g. a 7-day starter); otherwise months (at least one).
            'months' => (int) ($p['days'] ?? 0) > 0 ? 0 : max(1, (int) ($p['months'] ?? 1)), 'days' => (int) ($p['days'] ?? 0),
            'per' => trim($p['per']), 'note' => trim((string) ($p['note'] ?? '')), 'popular' => (bool) ($p['popular'] ?? false),
            'first_only' => (bool) ($p['first_only'] ?? false),
        ])->all();
        foreach ([
            'site.name' => trim($this->site_name), 'site.tagline' => trim($this->site_tagline), 'site.demo_url' => trim($this->demo_url),
            'site.demo_phone' => trim($this->demo_phone), 'site.demo_pin' => trim($this->demo_pin), 'site.whatsapp' => trim($this->whatsapp),
            'site.email' => trim($this->site_email), 'site.plans' => $plans,
            'site.pay_bkash' => trim($this->pay_bkash), 'site.pay_nagad' => trim($this->pay_nagad),
            'site.facebook' => trim($this->facebook),
            'site.meta_enabled' => $this->meta_enabled, 'site.meta_pixel_id' => trim($this->meta_pixel_id),
            'site.meta_test_code' => strtoupper(trim($this->meta_test_code)),
            // Accept the whole <meta …> tag Meta shows, or just its code.
            'site.meta_domain_verify' => $this->meta_domain_verify = preg_match('/content="([^"]+)"/', $this->meta_domain_verify, $m) ? $m[1] : preg_replace('/[^A-Za-z0-9]/', '', $this->meta_domain_verify),
        ] as $k => $v) {
            $settings->set($k, $v, auth()->id());
        }
        if ($this->meta_capi_clear || trim($this->meta_capi_token) !== '') {
            $settings->set('site.meta_capi_token', $this->meta_capi_clear ? '' : trim($this->meta_capi_token), auth()->id());
        }
        $this->meta_capi_token = '';
        $this->meta_capi_clear = false;
        $this->meta_test_code = strtoupper(trim($this->meta_test_code));
        $this->plans = $plans;
        $this->dispatch('toast', message: __('ui.saved'));
    }

    public function create(ClubProvisioner $clubs): void
    {
        $this->slug = strtolower(trim($this->slug));
        $data = $this->validate([
            'club_name' => 'required|string|max:150', 'contact_name' => 'nullable|string|max:120',
            'contact_phone' => ['nullable', new BdPhone], 'slug' => 'required|string|min:3|max:30',
            'monthly_fee' => 'required|numeric|min:0',
            'admin_name' => 'required|string|min:2|max:120', 'admin_phone' => ['required', new BdPhone],
        ]);
        try {
            [$license, $pin] = $clubs->create($data, auth()->user());
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field, $messages[0]);
            }

            return;
        }
        if ($this->fromOrder && ($order = Order::query()->find($this->fromOrder))) {
            // Paid order: the club runs exactly the months that were paid for (no trial).
            if ($order->amount !== null && $order->status === 'paid') {
                $plan = Plans::find($order->plan) ?? ['key' => $order->plan ?: 'custom', 'price' => (float) $order->amount, 'months' => max(0, (int) $order->months), 'days' => (int) $order->days];
                app(LicenseServer::class)->applyPlan($license, $plan, 'new', (string) $order->amount, $order->method,
                    $order->trx_id, __('developer.order_payment_note', ['id' => $order->id]), auth()->user());
                $license->refresh();
            }
            $order->update(['status' => 'converted', 'license_id' => $license->id]);
            $this->fromOrder = null;
        }
        $this->created = ['club' => $license->club_name, 'url' => $license->domain, 'phone' => $license->contact_phone ?: Phone::normalize($data['admin_phone']), 'admin_phone' => Phone::normalize($data['admin_phone']), 'pin' => $pin];
        $this->reset('club_name', 'contact_name', 'contact_phone', 'slug', 'monthly_fee', 'admin_name', 'admin_phone');
        $this->dispatch('close-modal', name: 'new-club');
        $this->dispatch('open-modal', name: 'club-created');
    }

    public function deleteClub(ClubProvisioner $clubs): void
    {
        $this->resetErrorBag('confirmDelete');
        $l = $this->sel();
        if (trim(mb_strtolower($this->confirmDelete)) !== mb_strtolower($l->slug ?: $l->club_name)) {
            $this->addError('confirmDelete', __('developer.delete_mismatch', ['name' => $l->slug ?: $l->club_name]));

            return;
        }
        $name = $l->club_name;
        $clubs->delete($l, auth()->user());
        $this->reset('confirmDelete', 'selectedId');
        $this->dispatch('close-modal', name: 'club');
        $this->dispatch('toast', message: __('developer.club_deleted', ['club' => $name]));
    }

    public function resetAdminPin(ClubProvisioner $clubs): void
    {
        $l = $this->sel();
        abort_unless($l->slug, 404);
        $this->validate(['admin_phone' => ['required', new BdPhone]]);
        try {
            $pin = $clubs->resetAdminPin($l, $this->admin_phone, auth()->user());
        } catch (ValidationException $e) {
            $this->addError('admin_phone', collect($e->errors())->flatten()->first());

            return;
        }
        $this->created = ['club' => $l->club_name, 'url' => $l->domain, 'admin_phone' => Phone::normalize($this->admin_phone), 'pin' => $pin, 'reset' => true];
        $this->reset('admin_phone');
        $this->dispatch('close-modal', name: 'club');
        $this->dispatch('open-modal', name: 'club-created');
    }

    public function open(int $id): void
    {
        $this->selectedId = $id;
        $l = License::query()->findOrFail($id);
        $this->amount = (string) (float) $l->monthly_fee;
        $this->months = 1;
        $this->reset('reference', 'note');
        $this->expiry = $l->expires_at->toDateString();
        $this->clubPlan = (string) $l->plan;
        $this->clubPlanFrom = (string) $l->period_from?->toDateString();
        $this->dispatch('open-modal', name: 'club');
    }

    /** Picking a plan suggests the period that ends on the current expiry date. */
    public function updatedClubPlan(): void
    {
        if ($p = Plans::find($this->clubPlan)) {
            $end = $this->sel()->expires_at->copy();
            $this->clubPlanFrom = ((int) ($p['days'] ?? 0) > 0 ? $end->subDays((int) $p['days']) : $end->subMonthsNoOverflow(max(1, (int) $p['months'])))->toDateString();
        }
    }

    public function savePlan(): void
    {
        $this->validate(['clubPlan' => 'required|string', 'clubPlanFrom' => 'required|date|before_or_equal:'.$this->sel()->expires_at->toDateString()]);
        $p = Plans::find($this->clubPlan);
        abort_unless($p, 422);
        $l = $this->sel();
        $l->forceFill(['plan' => $p['key'], 'plan_price' => $p['price'], 'period_from' => $this->clubPlanFrom])->save();
        Audit::log('license.plan_set', $l, ['plan' => $p['key'], 'from' => $this->clubPlanFrom]);
        $this->dispatch('toast', message: __('developer.saved'));
    }

    public function pay(LicenseServer $server): void
    {
        $this->validate(['amount' => 'required|numeric|min:0', 'months' => 'required|integer|min:1|max:24', 'reference' => 'nullable|string|max:120', 'note' => 'nullable|string|max:300']);
        $server->recordPayment($this->sel(), (string) $this->amount, $this->months, $this->method, $this->reference ?: null, $this->note ?: null, auth()->user());
        $this->expiry = $this->sel()->expires_at->toDateString();
        $this->reset('reference', 'note');
        $this->dispatch('toast', message: __('developer.paid'));
        $this->dispatch('celebrate');
    }

    public function toggle(LicenseServer $server): void
    {
        $l = $this->sel();
        $server->setStatus($l, $l->status === 'active' ? 'suspended' : 'active', auth()->user());
        $this->dispatch('toast', message: __('developer.saved'));
    }

    public function saveExpiry(LicenseServer $server): void
    {
        $this->validate(['expiry' => 'required|date', 'note' => 'required|string|max:300']);
        $server->setExpiry($this->sel(), $this->expiry, auth()->user(), $this->note);
        $this->reset('note');
        $this->dispatch('toast', message: __('developer.saved'));
    }

    public function rotate(LicenseServer $server): void
    {
        $server->regenerateSecret($this->sel(), auth()->user());
        $this->dispatch('toast', message: __('developer.secret_rotated'));
    }

    public function saveContact(Settings $settings): void
    {
        $this->validate(['contact' => 'nullable|string|max:150']);
        $settings->set('license.contact', $this->contact, auth()->id());
        $this->dispatch('toast', message: __('developer.saved'));
    }

    private function sel(): License
    {
        return License::query()->findOrFail($this->selectedId);
    }

    public function render()
    {
        $all = License::query()->orderBy('expires_at')->get();
        $list = $all->filter(fn ($l) => match ($this->filter) {
            'active' => $l->isActive(),
            'expiring' => $l->isActive() && $l->daysLeft() <= 7,
            'expired' => ! $l->isActive(),
            default => true,
        });
        $active = $all->filter->isActive();

        return view('livewire.developer.licenses', [
            'licenses' => $list,
            'stats' => [
                'clubs' => $all->count(),
                'active' => $active->count(),
                'expired' => $all->count() - $active->count(),
                'mrr' => $active->sum(fn ($l) => (float) $l->monthly_fee),
                'month_income' => (float) LicensePayment::query()->where('created_at', '>=', now()->startOfMonth())->sum('amount'),
            ],
            'selected' => $this->selectedId ? License::query()->with('payments.creator')->find($this->selectedId) : null,
            'orders' => $this->tab === 'orders' ? Order::query()->latest()->limit(100)->get() : collect(),
            'newOrders' => Order::query()->whereIn('status', ['new', 'pending'])->count(),
            'serverUrl' => url('/'),
        ])->title(__('developer.title'));
    }
}
