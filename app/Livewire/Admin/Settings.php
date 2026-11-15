<?php

namespace App\Livewire\Admin;

use App\Support\Audit;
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

    public int $qualified_min = 5;

    public bool $registration_open = true;

    public $logo;

    public function mount(): void
    {
        $this->brand_name = (string) setting('brand.name');
        $this->brand_name_bn = (string) setting('brand.name_bn');
        $this->brand_tagline = (string) setting('brand.tagline');
        $this->match_fee = (string) (float) setting('club.match_fee');
        $this->qualified_min = (int) setting('club.qualified_min_matches');
        $this->registration_open = (bool) setting('registration.open');
    }

    public function updatedLogo(): void
    {
        $this->validate(['logo' => ['file', 'mimes:png,jpg,jpeg,webp', 'max:1024']]);
        $store = app(SettingsStore::class);
        $old = setting('brand.logo');
        $path = $this->logo->store('brand', 'public');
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
            'qualified_min' => ['required', 'integer', 'min:1', 'max:100'],
            'registration_open' => ['boolean'],
        ]);

        $map = [
            'brand.name' => trim($data['brand_name']),
            'brand.name_bn' => trim((string) $data['brand_name_bn']),
            'brand.tagline' => trim((string) $data['brand_tagline']),
            'club.match_fee' => number_format((float) $data['match_fee'], 2, '.', ''),
            'club.qualified_min_matches' => (int) $data['qualified_min'],
            'registration.open' => (bool) $data['registration_open'],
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
