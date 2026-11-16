<?php

namespace App\Livewire\Admin;

use App\Rules\BdPhone;
use App\Support\Audit;
use App\Support\EmvQr;
use App\Support\ImageStore;
use App\Support\Settings as SettingsStore;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.admin')]
class Settings extends Component
{
    use WithFileUploads;

    public string $brand_name = '';

    public string $brand_name_bn = '';

    public string $brand_tagline = '';

    public string $match_fee = '30';

    public string $day_fee = '0';

    public int $qualified_min = 5;

    public bool $registration_open = true;

    public $logo;

    public $ogImage;

    public int $points_per_game = 21;

    public int $best_of = 1;

    public bool $deuce = true;

    public string $serve_mode = 'side_out';

    public bool $first_hand_single = true;

    public int $last_point = 0;

    public int $margin = 2;

    public int $max_points = 30;

    public int $shutout_points = 15;

    public string $pay_bkash = '';

    public string $pay_nagad = '';

    public function mount(): void
    {
        $this->brand_name = (string) setting('brand.name');
        $this->brand_name_bn = (string) setting('brand.name_bn');
        $this->brand_tagline = (string) setting('brand.tagline');
        $this->match_fee = (string) (float) setting('club.match_fee');
        $this->day_fee = (string) (float) setting('club.day_fee', 0);
        $this->qualified_min = (int) setting('club.qualified_min_matches');
        $this->registration_open = (bool) setting('registration.open');
        $this->points_per_game = (int) setting('scoring.points_per_game');
        $this->best_of = (int) setting('scoring.best_of');
        $this->deuce = (bool) setting('scoring.deuce');
        $this->serve_mode = setting('scoring.serve_mode', 'side_out') === 'rally' ? 'rally' : 'side_out';
        $this->first_hand_single = (bool) setting('scoring.first_hand_single', true);
        $this->last_point = (int) setting('scoring.last_point', 0);
        $this->margin = (int) setting('scoring.margin');
        $this->max_points = (int) setting('scoring.max_points');
        $this->shutout_points = (int) setting('scoring.shutout_points');
        $this->pay_bkash = (string) setting('payment.bkash');
        $this->pay_nagad = (string) setting('payment.nagad');
    }

    public function updatedLogo(): void
    {
        $this->validate(['logo' => ['file', 'mimes:png,jpg,jpeg,webp,avif', 'max:4096']]);
        $store = app(SettingsStore::class);
        $old = setting('brand.logo');
        $path = ImageStore::store($this->logo, 'brand', 512);
        $store->set('brand.logo', $path, auth()->id());
        $store->set('brand.logo_version', (int) setting('brand.logo_version', 1) + 1, auth()->id());
        if ($old) {
            Storage::disk('public')->delete($old);
        }
        Audit::log('settings.updated', null, ['key' => 'brand.logo']);
        $this->reset('logo');
        $this->dispatch('toast', message: __('ui.settings_saved'));
        $this->redirectRoute('admin.settings', navigate: true); // refresh logo everywhere
    }

    /** Link-preview image (Facebook/WhatsApp). Best at 1200×630. */
    public function updatedOgImage(): void
    {
        $this->validate(['ogImage' => ['file', 'mimes:png,jpg,jpeg,webp', 'max:4096']]);
        $store = app(SettingsStore::class);
        $old = setting('brand.og_image');
        $store->set('brand.og_image', ImageStore::store($this->ogImage, 'brand', 1200), auth()->id());
        $store->set('brand.og_version', (int) setting('brand.og_version', 1) + 1, auth()->id());
        if ($old) {
            Storage::disk('public')->delete($old);
        }
        Audit::log('settings.updated', null, ['key' => 'brand.og_image']);
        $this->reset('ogImage');
        $this->dispatch('toast', message: __('ui.settings_saved'));
    }

    public function removeOgImage(): void
    {
        $old = setting('brand.og_image');
        app(SettingsStore::class)->set('brand.og_image', null, auth()->id());
        if ($old) {
            Storage::disk('public')->delete($old);
        }
        $this->dispatch('toast', message: __('ui.settings_saved'));
    }

    /** The QR text the browser read from the uploaded image. */
    public function saveBanglaQr(string $payload): void
    {
        $payload = trim($payload);
        if (strlen($payload) > 600 || ! EmvQr::isValid($payload)) {
            $this->dispatch('toast', message: __('wallet.bangla_qr_invalid'), type: 'error');

            return;
        }
        app(SettingsStore::class)->set('payment.bangla_qr', $payload, auth()->id());
        Audit::log('settings.updated', null, ['key' => 'payment.bangla_qr', 'account' => EmvQr::parse($payload)->account()]);
        $this->dispatch('toast', message: __('wallet.bangla_qr_saved'));
    }

    public function removeBanglaQr(): void
    {
        app(SettingsStore::class)->set('payment.bangla_qr', null, auth()->id());
        Audit::log('settings.updated', null, ['key' => 'payment.bangla_qr', 'after' => null]);
        $this->dispatch('toast', message: __('wallet.bangla_qr_removed'));
    }

    public function removeLogo(): void
    {
        $old = setting('brand.logo');
        app(SettingsStore::class)->set('brand.logo', null, auth()->id());
        if ($old) {
            Storage::disk('public')->delete($old);
        }
        Audit::log('settings.updated', null, ['key' => 'brand.logo', 'after' => null]);
        $this->redirectRoute('admin.settings', navigate: true);
    }

    public function save(): void
    {
        $data = $this->validate([
            'brand_name' => ['required', 'string', 'max:40'],
            'brand_name_bn' => ['nullable', 'string', 'max:40'],
            'brand_tagline' => ['nullable', 'string', 'max:120'],
            'match_fee' => ['required', 'numeric', 'min:0', 'max:100000'],
            'day_fee' => ['required', 'numeric', 'min:0', 'max:100000'],
            'qualified_min' => ['required', 'integer', 'min:1', 'max:100'],
            'registration_open' => ['boolean'],
            'points_per_game' => ['required', 'integer', 'min:5', 'max:50'],
            'best_of' => ['required', 'in:1,3,5'],
            'deuce' => ['boolean'],
            'serve_mode' => ['required', 'in:side_out,rally'],
            'first_hand_single' => ['boolean'],
            'last_point' => ['required', 'integer', 'min:0', 'lt:points_per_game'],
            'margin' => ['required', 'integer', 'min:1', 'max:5'],
            'max_points' => ['required', 'integer', 'gte:points_per_game', 'max:60'],
            'shutout_points' => ['required', 'integer', 'min:0', 'lte:points_per_game'],
            'pay_bkash' => ['nullable', new BdPhone],
            'pay_nagad' => ['nullable', new BdPhone],
        ]);

        $map = [
            'brand.name' => trim($data['brand_name']),
            'brand.name_bn' => trim((string) $data['brand_name_bn']),
            'brand.tagline' => trim((string) $data['brand_tagline']),
            'club.match_fee' => number_format((float) $data['match_fee'], 2, '.', ''),
            'club.day_fee' => number_format((float) $data['day_fee'], 2, '.', ''),
            'club.qualified_min_matches' => (int) $data['qualified_min'],
            'registration.open' => (bool) $data['registration_open'],
            'scoring.points_per_game' => (int) $data['points_per_game'],
            'scoring.best_of' => (int) $data['best_of'],
            'scoring.deuce' => (bool) $data['deuce'],
            'scoring.serve_mode' => $data['serve_mode'],
            'scoring.first_hand_single' => (bool) $data['first_hand_single'],
            'scoring.last_point' => (int) $data['last_point'],
            'scoring.margin' => (int) $data['margin'],
            'scoring.max_points' => (int) $data['max_points'],
            'scoring.shutout_points' => (int) $data['shutout_points'],
            'payment.bkash' => trim((string) $data['pay_bkash']),
            'payment.nagad' => trim((string) $data['pay_nagad']),
        ];

        $store = app(SettingsStore::class);
        $changes = [];
        foreach ($map as $key => $value) {
            $before = setting($key);
            if ($before !== $value) {
                $store->set($key, $value, auth()->id());
                $changes[$key] = ['before' => $before, 'after' => $value];
            }
        }

        if ($changes) {
            Audit::log('settings.updated', null, ['changes' => $changes]);
        }

        $this->dispatch('toast', message: __('ui.settings_saved'));
        if (isset($changes['brand.name'])) {
            $this->redirectRoute('admin.settings', navigate: true);
        }
    }

    public function render()
    {
        return view('livewire.admin.settings')->title(__('ui.settings_title'));
    }
}
