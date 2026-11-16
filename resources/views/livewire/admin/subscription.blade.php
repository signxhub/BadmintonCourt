@php use App\Domain\Licensing\Plans; @endphp
<div class="space-y-5">
    <h1 class="text-3xl font-bold tracking-tight animate-fade-up">{{ __('ui.nav_subscription') }}</h1>

    {{-- Current plan --}}
    @if ($license)
        @php $left = $license->daysLeft(); $active = $license->isActive(); @endphp
        <div class="card-dark relative overflow-hidden animate-fade-up">
            <div aria-hidden="true" class="absolute -right-12 -top-12 size-48 rounded-full bg-brand/25 blur-2xl"></div>
            <div class="relative flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="text-sm text-white/60">{{ __('ui.sub_current') }}</p>
                    <p class="text-2xl font-extrabold mt-0.5">{{ $current['name'] ?? __('ui.sub_custom') }}</p>
                    <p class="text-sm text-white/60 mt-1 num">
                        @if ($license->period_from){{ $license->period_from->translatedFormat('j M Y') }} – @endif{{ $license->expires_at->translatedFormat('j M Y') }}
                    </p>
                </div>
                <div class="text-right">
                    <p class="text-4xl font-extrabold num {{ $active ? 'text-brand' : 'text-paper/50' }}">{{ bn_digits(max(0, $left)) }}</p>
                    <p class="text-sm text-white/60">{{ $active ? __('ui.sub_days_left') : __('ui.sub_expired') }}</p>
                </div>
            </div>
        </div>
    @endif

    @if ($pending)
        <div class="card flex items-center gap-3 ring-2! ring-brand! animate-fade-up">
            <span class="grid place-items-center size-11 rounded-2xl bg-brand shrink-0"><x-lucide-hourglass class="size-5" /></span>
            <div class="min-w-0">
                <p class="font-bold">{{ __('ui.sub_pending', ['plan' => Plans::find($pending->plan)['name'] ?? $pending->plan]) }}</p>
                <p class="text-sm text-ink-60 num">{{ taka($pending->amount) }} · {{ __('wallet.method_'.$pending->method) }} · <span class="font-mono">{{ $pending->trx_id }}</span></p>
            </div>
        </div>
    @endif

    @if ($chosenPlan)
        {{-- Payment step --}}
        <form wire:submit="submit" class="card space-y-4 animate-fade-up">
            <div class="flex items-center justify-between rounded-2xl bg-ink text-paper px-5 py-4">
                <div>
                    <p class="text-xs text-white/60">{{ __('ui.sub_pay_for', ['plan' => $chosenPlan['name'], 'kind' => __('ui.sub_kind_'.$kind)]) }}</p>
                    <p class="text-3xl font-extrabold num text-brand">{{ taka($pay) }}</p>
                </div>
                <button type="button" wire:click="back" class="text-sm text-white/60 hover:text-brand flex items-center gap-1"><x-lucide-arrow-left class="size-4" /> {{ __('ui.back') }}</button>
            </div>
            @if ($methods)
                <div class="grid grid-cols-3 gap-2">
                    @foreach ($methods as $m)
                        <button type="button" wire:click="$set('method', '{{ $m }}')" class="h-12 rounded-2xl text-sm font-semibold ring-1 transition active:scale-95 {{ $method === $m ? 'bg-ink text-paper ring-ink' : 'ring-ink-10' }}">{{ __('wallet.method_'.$m) }}</button>
                    @endforeach
                </div>
                @if ($method === 'bangla_qr' && $qr)
                    <div class="rounded-3xl bg-ink-3 p-4 text-center" x-data="qrImage({ fileName: 'plan-{{ $pay }}.png', caption: @js(taka($pay)), sub: 'CourtPilot' })" x-init="draw(@js($qr))" wire:key="qr-{{ md5($qr) }}">
                        <img :src="png" x-show="png" alt="Bangla QR" class="mx-auto w-52 rounded-2xl bg-paper ring-1 ring-ink-10">
                        <p class="text-xs text-ink-60 mt-2">{{ __('wallet.bangla_qr_scan') }}</p>
                        <button type="button" @click="save()" class="btn-dark btn-sm mt-2"><x-lucide-image-down class="size-4" /> {{ __('wallet.bangla_qr_save_image') }}</button>
                    </div>
                @elseif ($method)
                    <div class="rounded-2xl bg-brand-soft p-4 flex items-center justify-between gap-3" x-data>
                        <div><p class="text-xs text-ink-60">{{ __('site.send_money_to', ['method' => __('wallet.method_'.$method), 'amount' => taka($pay)]) }}</p>
                            <p class="font-bold num text-xl">{{ $payTo($method) }}</p></div>
                        <button type="button" class="btn-icon" @click="navigator.clipboard.writeText(@js($payTo($method))); toast(@js(__('ops.copied')))"><x-lucide-copy class="size-4" /></button>
                    </div>
                @endif
                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label class="label" for="s-trx">{{ __('wallet.trx_id') }}</label>
                        <input id="s-trx" wire:model="trx_id" class="input font-mono uppercase" autocomplete="off">
                        @error('trx_id') <p class="field-error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label" for="s-sender">{{ __('wallet.sender_number') }}</label>
                        <input type="tel" inputmode="numeric" maxlength="11" data-phone id="s-sender" wire:model="sender" class="input num">
                    </div>
                </div>
                <p class="text-xs text-ink-60 flex gap-1.5"><x-lucide-shield-check class="size-4 shrink-0" /> {{ __('ui.sub_pay_note') }}</p>
                <button class="btn-primary w-full">
                    <x-lucide-loader-circle wire:loading wire:target="submit" class="size-5 animate-spin" />
                    <x-lucide-badge-check wire:loading.remove wire:target="submit" class="size-5" /> {{ __('site.f_submit') }}
                </button>
            @else
                <p class="rounded-2xl bg-brand-soft p-4 text-sm">{{ __('ui.sub_no_methods') }}</p>
            @endif
        </form>
    @else
        {{-- Upgrades: pay only the difference --}}
        @if ($upgrades)
            <section class="space-y-3 animate-fade-up">
                <h2 class="font-bold flex items-center gap-2"><x-lucide-trending-up class="size-5" /> {{ __('ui.sub_upgrade') }}</h2>
                <p class="text-sm text-ink-60">{{ __('ui.sub_upgrade_help') }}</p>
                <div class="grid sm:grid-cols-2 gap-3">
                    @foreach ($upgrades as $p)
                        <button wire:click="choose('upgrade', '{{ $p['key'] }}')" class="card text-left transition hover:-translate-y-0.5 hover:ring-ink! group" wire:key="up-{{ $p['key'] }}">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-bold text-lg">{{ $p['name'] }}</p>
                                    <p class="text-sm text-ink-60">{{ Plans::duration($p) }} · {{ __('ui.sub_full_price', ['price' => taka($p['price'])]) }}</p>
                                </div>
                                <span class="rounded-2xl bg-brand px-3 py-1.5 text-right">
                                    <span class="block text-[11px] font-semibold">{{ __('ui.sub_pay_now') }}</span>
                                    <span class="block font-extrabold num">{{ taka($p['pay']) }}</span>
                                </span>
                            </div>
                            <p class="mt-3 text-sm font-semibold flex items-center gap-1">{{ __('ui.sub_choose') }} <x-lucide-arrow-right class="size-4 transition group-hover:translate-x-0.5" /></p>
                        </button>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Renewals: full price, added after the current period --}}
        <section class="space-y-3 animate-fade-up">
            <h2 class="font-bold flex items-center gap-2"><x-lucide-refresh-cw class="size-5" /> {{ __('ui.sub_renew') }}</h2>
            <p class="text-sm text-ink-60">{{ $license && $license->isActive() ? __('ui.sub_renew_help') : __('ui.sub_renew_help_expired') }}</p>
            <div class="grid sm:grid-cols-2 gap-3">
                @foreach ($renewals as $p)
                    <button wire:click="choose('renew', '{{ $p['key'] }}')" class="card text-left transition hover:-translate-y-0.5 hover:ring-ink! group" wire:key="re-{{ $p['key'] }}">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="font-bold text-lg">{{ $p['name'] }}</p>
                                <p class="text-sm text-ink-60">{{ Plans::duration($p) }}</p>
                            </div>
                            <span class="font-extrabold num text-xl">{{ taka($p['pay']) }}</span>
                        </div>
                        <p class="mt-3 text-sm font-semibold flex items-center gap-1">{{ __('ui.sub_choose') }} <x-lucide-arrow-right class="size-4 transition group-hover:translate-x-0.5" /></p>
                    </button>
                @endforeach
            </div>
        </section>
    @endif
</div>
