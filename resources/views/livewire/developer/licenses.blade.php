<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3 animate-fade-up">
        <div>
            <h1 class="text-3xl font-bold tracking-tight">{{ __('developer.title') }}</h1>
            <p class="text-ink-60">{{ __('developer.subtitle') }}</p>
        </div>
        <button x-data @click="$dispatch('open-modal', 'new-club')" class="btn-primary"><x-lucide-plus class="size-5" /> {{ __('developer.new_club') }}</button>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 stagger">
        <div class="card-dark"><p class="text-sm text-white/60">{{ __('developer.clubs') }}</p><p class="text-3xl font-bold num">{{ bn_digits($stats['clubs']) }}</p></div>
        <div class="card-yellow"><p class="text-sm opacity-70">{{ __('developer.active') }}</p><p class="text-3xl font-bold num">{{ bn_digits($stats['active']) }}</p></div>
        <div class="card"><p class="text-sm text-ink-60">{{ __('developer.expired') }}</p><p class="text-3xl font-bold num">{{ bn_digits($stats['expired']) }}</p></div>
        <div class="card"><p class="text-sm text-ink-60">{{ __('developer.mrr') }}</p><p class="text-3xl font-bold num">{{ taka($stats['mrr']) }}</p></div>
        <div class="card"><p class="text-sm text-ink-60">{{ __('developer.month_income') }}</p><p class="text-3xl font-bold num">{{ taka($stats['month_income']) }}</p></div>
    </div>

    <div class="flex gap-2">
        @foreach (['all', 'active', 'expiring', 'expired'] as $f)
            <button wire:click="$set('filter', '{{ $f }}')" class="chip {{ $filter === $f ? 'chip-active' : '' }}">{{ __('developer.filter_'.$f) }}</button>
        @endforeach
    </div>

    <div class="card p-0! divide-y divide-ink-5">
        @forelse ($licenses as $l)
            @php $days = $l->daysLeft(); $on = $l->isActive(); @endphp
            <button wire:click="open({{ $l->id }})" class="w-full flex items-center gap-4 px-5 py-4 text-left hover:bg-ink-3 transition">
                <span class="grid place-items-center size-11 rounded-2xl {{ $on ? 'bg-brand' : 'bg-ink text-paper' }}"><x-lucide-building-2 class="size-5" /></span>
                <div class="flex-1 min-w-0">
                    <p class="font-bold truncate">{{ $l->club_name }}</p>
                    <p class="text-xs text-ink-60 truncate">{{ $l->domain ?: '–' }} · {{ $l->contact_name }} {{ $l->contact_phone }}</p>
                </div>
                <div class="text-right">
                    <p class="text-sm font-semibold num">{{ bn_digits($l->expires_at->format('d/m/Y')) }}</p>
                    <p class="text-xs {{ $on ? ($days <= 7 ? 'font-bold' : 'text-ink-60') : 'font-bold' }}">
                        @if ($l->status === 'suspended') {{ __('developer.suspended') }}
                        @elseif (! $on) {{ __('developer.expired') }}
                        @else {{ __('developer.days_left', ['n' => bn_digits($days)]) }} @endif
                    </p>
                </div>
                <span class="{{ $on ? 'badge-yellow' : 'badge-black' }}">{{ taka($l->monthly_fee) }}</span>
                <span class="hidden md:block text-[11px] text-ink-40 w-24 text-right">{{ $l->last_seen_at ? ago($l->last_seen_at) : '–' }}</span>
            </button>
        @empty
            <x-empty icon="building-2" :title="__('developer.no_clubs')" />
        @endforelse
    </div>

    <div class="card flex flex-wrap items-end gap-3">
        <div class="flex-1 min-w-60"><label class="label">{{ __('developer.contact') }}</label><input wire:model="contact" class="input" placeholder="01XXXXXXXXX / email"></div>
        <button wire:click="saveContact" class="btn-dark">{{ __('ui.save') }}</button>
        <p class="w-full text-xs text-ink-60">{{ __('developer.contact_help') }}</p>
    </div>

    <x-modal name="new-club" :title="__('developer.new_club')">
        <form wire:submit="create" class="space-y-3">
            <input wire:model="club_name" class="input" placeholder="{{ __('developer.club_name') }}">
            @error('club_name') <p class="field-error">{{ $message }}</p> @enderror
            <div class="grid grid-cols-2 gap-2">
                <input wire:model="contact_name" class="input" placeholder="{{ __('developer.contact_name') }}">
                <input wire:model="contact_phone" class="input" placeholder="{{ __('ui.phone') }}">
            </div>
            <input wire:model="domain" class="input" placeholder="club.example.com">
            <x-money-input model="monthly_fee" :label="__('developer.monthly_fee')" />
            <p class="text-xs text-ink-60">{{ __('developer.new_club_help') }}</p>
            <button class="btn-primary w-full">{{ __('developer.new_club') }}</button>
        </form>
    </x-modal>

    <x-modal name="club" max-width="max-w-2xl" :title="$selected?->club_name">
        @if ($selected)
            <div class="space-y-5" wire:key="club-{{ $selected->id }}">
                <div class="grid grid-cols-3 gap-2 text-sm">
                    <div class="rounded-2xl bg-ink-3 p-3"><p class="text-xs text-ink-60">{{ __('developer.expires') }}</p><p class="font-bold num">{{ bn_digits($selected->expires_at->format('d/m/Y')) }}</p></div>
                    <div class="rounded-2xl bg-ink-3 p-3"><p class="text-xs text-ink-60">{{ __('developer.status') }}</p><p class="font-bold">{{ $selected->isActive() ? __('developer.active') : ($selected->status === 'suspended' ? __('developer.suspended') : __('developer.expired')) }}</p></div>
                    <div class="rounded-2xl bg-ink-3 p-3"><p class="text-xs text-ink-60">{{ __('developer.last_seen') }}</p><p class="font-bold">{{ $selected->last_seen_at ? ago($selected->last_seen_at) : '–' }}</p></div>
                </div>

                {{-- Mark paid --}}
                <form wire:submit="pay" class="card-yellow space-y-3">
                    <p class="font-bold flex items-center gap-2"><x-lucide-badge-check class="size-5" /> {{ __('developer.mark_paid') }}</p>
                    <div class="grid grid-cols-3 gap-2">
                        <input wire:model="amount" type="number" step="0.01" class="input bg-paper! num" placeholder="{{ __('wallet.amount') }}">
                        <select wire:model="months" class="input bg-paper!">@foreach ([1, 2, 3, 6, 12] as $m)<option value="{{ $m }}">{{ __('developer.months', ['n' => bn_digits($m)]) }}</option>@endforeach</select>
                        <select wire:model="method" class="input bg-paper!">@foreach (['bkash', 'nagad', 'bank', 'cash'] as $m)<option value="{{ $m }}">{{ __('wallet.method_'.$m) }}</option>@endforeach</select>
                    </div>
                    <input wire:model="reference" class="input bg-paper!" placeholder="{{ __('wallet.trx_id') }}">
                    <button class="btn-dark w-full"><x-lucide-calendar-plus class="size-5" /> {{ __('developer.extend') }}</button>
                </form>

                {{-- Install details --}}
                <div x-data class="rounded-2xl bg-ink text-brand p-4 text-xs font-mono space-y-1 relative">
                    <p>CHAPDE_LICENSE_URL={{ $serverUrl }}</p>
                    <p>CHAPDE_LICENSE_KEY={{ $selected->key }}</p>
                    <p>CHAPDE_LICENSE_SECRET={{ $selected->secret }}</p>
                    <button type="button" class="absolute top-3 right-3 text-white/60 hover:text-brand" @click="navigator.clipboard.writeText(@js("CHAPDE_LICENSE_URL={$serverUrl}\nCHAPDE_LICENSE_KEY={$selected->key}\nCHAPDE_LICENSE_SECRET={$selected->secret}")); toast(@js(__('ops.copied')))"><x-lucide-copy class="size-4" /></button>
                </div>
                <p class="text-xs text-ink-60">{{ __('developer.env_help') }}</p>

                <div class="grid sm:grid-cols-2 gap-3">
                    <div class="space-y-2">
                        <label class="label">{{ __('developer.set_expiry') }}</label>
                        <input wire:model="expiry" type="date" class="input">
                        <input wire:model="note" class="input" placeholder="{{ __('ui.reason_placeholder') }}">
                        @error('note') <p class="field-error">{{ $message }}</p> @enderror
                        <button wire:click="saveExpiry" class="btn-outline btn-sm w-full">{{ __('ui.save') }}</button>
                    </div>
                    <div class="space-y-2">
                        <label class="label">{{ __('developer.actions') }}</label>
                        <button wire:click="toggle" wire:confirm="{{ __('ui.confirm') }}?" class="{{ $selected->status === 'active' ? 'btn-dark' : 'btn-primary' }} btn-sm w-full">
                            {{ $selected->status === 'active' ? __('developer.suspend') : __('developer.resume') }}
                        </button>
                        <button wire:click="rotate" wire:confirm="{{ __('developer.rotate_confirm') }}" class="btn-ghost btn-sm w-full"><x-lucide-key-round class="size-4" /> {{ __('developer.rotate') }}</button>
                    </div>
                </div>

                <div>
                    <p class="font-bold mb-2">{{ __('developer.payments') }}</p>
                    @forelse ($selected->payments as $p)
                        <div class="flex items-center justify-between py-2 border-t border-ink-5 text-sm">
                            <span>{{ bn_digits($p->period_from->format('d/m/y')) }} → {{ bn_digits($p->period_to->format('d/m/y')) }} · {{ $p->method ? __('wallet.method_'.$p->method) : '' }} {{ $p->reference }}</span>
                            <span class="font-bold num">{{ taka($p->amount) }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-ink-40">–</p>
                    @endforelse
                </div>
            </div>
        @endif
    </x-modal>
</div>
