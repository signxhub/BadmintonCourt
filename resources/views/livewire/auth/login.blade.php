<div class="animate-fade-up">
    <div class="mb-10">
        <x-brand size="xl" :show-name="false" class="mb-6 animate-pop" />
        <h1 class="text-4xl font-extrabold tracking-tight">{{ $step === 1 ? __('ui.welcome_title') : __('ui.enter_pin') }}</h1>
        <p class="text-ink-60 mt-2">{{ $step === 1 ? __('ui.login_subtitle') : bn_digits($phone) }}</p>
    </div>

    @if ($step === 1)
        <form wire:submit="continue" class="space-y-5 stagger" wire:key="step-phone">
            <div>
                <label class="label" for="phone">{{ __('ui.phone') }}</label>
                <div class="relative">
                    <x-lucide-smartphone class="absolute left-4 top-1/2 -translate-y-1/2 size-5 text-ink-40" />
                    <input id="phone" type="tel" inputmode="numeric" autocomplete="tel" autofocus wire:model="phone"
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
