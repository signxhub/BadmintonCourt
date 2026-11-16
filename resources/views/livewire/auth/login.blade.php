<div class="animate-fade-up">
    <div class="mb-10">
        <x-brand size="xl" class="mb-8" />
        @php
            $titles = [1 => __('ui.welcome_title'), 2 => __('ui.enter_pin'), 3 => __('ui.setup_title'), 4 => __('ui.setup_pin_title'), 5 => __('ui.confirm_pin')];
            $subs = [1 => __('ui.login_subtitle'), 3 => __('ui.setup_subtitle')];
        @endphp
        <h1 class="text-4xl font-extrabold tracking-tight">{{ $titles[$step] }}</h1>
        <p class="text-ink-60 mt-2">{{ $subs[$step] ?? bn_digits($phone) }}</p>
    </div>

    @if ($step === 1)
        <form wire:submit="continue" class="space-y-5 stagger" wire:key="step-phone">
            <div>
                <label class="label" for="phone">{{ __('ui.phone') }}</label>
                <div class="relative">
                    <x-lucide-smartphone class="absolute left-4 top-1/2 -translate-y-1/2 size-5 text-ink-40" />
                    <input type="tel" inputmode="numeric" maxlength="11" data-phone id="phone" autocomplete="tel" autofocus wire:model="phone"
                           placeholder="{{ __('ui.phone_placeholder') }}" class="input pl-12 text-lg tracking-wide num">
                </div>
                @error('phone') <p class="field-error"><x-lucide-circle-alert class="size-4" />{{ $message }}</p> @enderror
            </div>
            <button class="btn-primary w-full text-base" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="continue">{{ __('ui.next') }}</span>
                <x-lucide-loader-circle wire:loading wire:target="continue" class="size-5 animate-spin" />
                <x-lucide-arrow-right wire:loading.remove wire:target="continue" class="size-5" />
            </button>
            <p class="text-center text-sm text-ink-60">
                {{ __('ui.no_account') }}
                <a href="{{ route('register') }}" wire:navigate class="font-semibold text-ink underline decoration-brand decoration-[3px] underline-offset-4">{{ __('ui.register_link') }}</a>
            </p>
        </form>
    @elseif ($step === 3)
        {{-- First login of a number staff added: name first --}}
        <form wire:submit="setupName" class="space-y-5 animate-fade-up" wire:key="step-setup-name">
            <div class="rounded-2xl bg-brand-soft p-4 text-sm flex gap-3"><x-lucide-party-popper class="size-5 shrink-0" /> {{ __('ui.setup_hint', ['phone' => bn_digits($phone)]) }}</div>
            <div>
                <label class="label" for="name">{{ __('ui.full_name') }}</label>
                <input id="name" wire:model="name" autofocus autocomplete="name" class="input text-lg">
                @error('name') <p class="field-error"><x-lucide-circle-alert class="size-4" />{{ $message }}</p> @enderror
            </div>
            <button class="btn-primary w-full text-base">{{ __('ui.next') }} <x-lucide-arrow-right class="size-5" /></button>
            <button type="button" wire:click="back" class="btn-ghost btn-sm -ml-3"><x-lucide-arrow-left class="size-4" /> {{ __('ui.back') }}</button>
        </form>
    @elseif ($step === 4 || $step === 5)
        <div wire:key="step-setup-pin-{{ $step }}" class="animate-fade-up">
            <x-pin-pad :model="$step === 4 ? 'newPin' : 'newPinConfirm'" :length="4" :submit="$step === 4 ? 'setupPin' : 'setupConfirm'" />
            <div class="h-8 mt-4 text-center">
                @error('newPin') <p class="text-sm font-semibold animate-fade-in">{{ $message }}</p> @enderror
                @error('newPinConfirm') <p class="text-sm font-semibold animate-fade-in">{{ $message }}</p> @enderror
                @if ($step === 4)<p class="text-xs text-ink-60">{{ __('ui.pin_rule_hint') }}</p>@endif
            </div>
            <button type="button" wire:click="back" class="btn-ghost btn-sm -ml-3 mt-2"><x-lucide-arrow-left class="size-4" /> {{ __('ui.back') }}</button>
        </div>
    @else
        <div wire:key="step-pin" class="animate-fade-up">
            <x-pin-pad model="pin" :length="$pinLength" submit="login" />
            <div class="h-8 mt-4 text-center">
                @error('pin') <p class="text-sm font-semibold animate-fade-in">{{ $message }}</p> @enderror
                <p wire:loading wire:target="login" class="text-sm text-ink-60"><x-lucide-loader-circle class="inline size-4 animate-spin" /> {{ __('ui.loading') }}</p>
            </div>
            <div class="flex items-center justify-between mt-2">
                <button type="button" wire:click="back" class="btn-ghost btn-sm -ml-3"><x-lucide-arrow-left class="size-4" /> {{ __('ui.back') }}</button>
                <label class="inline-flex items-center gap-2 text-sm text-ink-60 cursor-pointer">
                    <input type="checkbox" wire:model="remember" class="size-4 accent-black rounded"> {{ __('ui.remember_device') }}
                </label>
            </div>
            <div x-data="{ help: false }" class="mt-6 text-center">
                <button type="button" class="text-sm font-medium text-ink-60 hover:text-ink" @click="help = ! help">{{ __('ui.forgot_pin') }}</button>
                <p x-show="help" x-collapse x-cloak class="mt-2 text-sm text-ink-60 bg-brand-soft rounded-2xl p-3">{{ __('ui.forgot_pin_help') }}</p>
            </div>
        </div>
    @endif
</div>
