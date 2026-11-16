<div class="animate-fade-up">
    @if (! setting('registration.open'))
        <x-empty icon="lock-keyhole" :title="__('ui.registration_closed')">
            <a href="{{ route('login') }}" wire:navigate class="btn-dark mt-5">{{ __('ui.login_link') }}</a>
        </x-empty>
    @elseif ($step === 4)
        <div class="text-center" wire:key="done">
            <span class="mx-auto grid place-items-center size-24 rounded-full bg-brand animate-pop mb-6">
                <x-lucide-badge-check class="size-12" stroke-width="2" />
            </span>
            <h1 class="text-3xl font-extrabold">{{ __('ui.register_done_title') }}</h1>
            <p class="text-ink-60 mt-2">{{ __('ui.register_done_body') }}</p>
            <a href="{{ route('login') }}" wire:navigate class="btn-dark w-full mt-8">{{ __('ui.login_link') }}</a>
        </div>
    @else
        {{-- Progress --}}
        <div class="flex gap-1.5 mb-8">
            @foreach ([1, 2, 3] as $s)
                <span class="h-1.5 flex-1 rounded-full transition-all duration-500 {{ $step >= $s ? 'bg-ink' : 'bg-ink-10' }}"></span>
            @endforeach
        </div>

        <div class="mb-8">
            <h1 class="text-3xl font-extrabold tracking-tight">
                {{ match ($step) { 1 => __('ui.register_title'), 2 => __('ui.create_pin'), default => __('ui.confirm_pin') } }}
            </h1>
            <p class="text-ink-60 mt-2">{{ $step === 1 ? __('ui.register_subtitle') : __('ui.pin_rule_length') }}</p>
        </div>

        @if ($step === 1)
            <form wire:submit="details" class="space-y-5 stagger" wire:key="s1">
                <div>
                    <label class="label" for="name">{{ __('ui.full_name') }}</label>
                    <div class="relative">
                        <x-lucide-user-round class="absolute left-4 top-1/2 -translate-y-1/2 size-5 text-ink-40" />
                        <input id="name" wire:model="name" autocomplete="name" placeholder="{{ __('ui.full_name_placeholder') }}" class="input pl-12">
                    </div>
                    @error('name') <p class="field-error"><x-lucide-circle-alert class="size-4" />{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label" for="rphone">{{ __('ui.phone') }}</label>
                    <div class="relative">
                        <x-lucide-smartphone class="absolute left-4 top-1/2 -translate-y-1/2 size-5 text-ink-40" />
                        <input type="tel" inputmode="numeric" maxlength="11" data-phone id="rphone" wire:model="phone" placeholder="{{ __('ui.phone_placeholder') }}" class="input pl-12 num">
                    </div>
                    @error('phone') <p class="field-error"><x-lucide-circle-alert class="size-4" />{{ $message }}</p> @enderror
                </div>
                <div>
                    <span class="label">{{ __('ui.choose_pin_length') }}</span>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach ([4 => 'digits_4', 6 => 'digits_6'] as $len => $label)
                            <button type="button" wire:click="$set('pinLength', {{ $len }})"
                                    class="h-14 rounded-2xl font-semibold ring-1 transition-all duration-300 active:scale-95 {{ $pinLength === $len ? 'bg-ink text-paper ring-ink' : 'ring-ink-10 hover:ring-ink' }}">
                                <span class="inline-flex gap-1 mr-2 align-middle">
                                    @for ($i = 0; $i < min($len, 6); $i++)<span class="size-1.5 rounded-full {{ $pinLength === $len ? 'bg-brand' : 'bg-ink-40' }}"></span>@endfor
                                </span>{{ __('ui.'.$label) }}
                            </button>
                        @endforeach
                    </div>
                </div>
                <button class="btn-primary w-full text-base">{{ __('ui.next') }} <x-lucide-arrow-right class="size-5" /></button>
                <p class="text-center text-sm text-ink-60">
                    {{ __('ui.have_account') }}
                    <a href="{{ route('login') }}" wire:navigate class="font-semibold text-ink underline decoration-brand decoration-[3px] underline-offset-4">{{ __('ui.login_link') }}</a>
                </p>
            </form>
        @elseif ($step === 2)
            <div wire:key="s2" class="animate-fade-up">
                <x-pin-pad model="pin" :length="$pinLength" submit="choosePin" />
                <div class="min-h-8 mt-4 text-center text-sm font-semibold">
                    @error('pin') <p class="animate-fade-in">{{ $message }}</p> @enderror
                    @error('pinConfirm') <p class="animate-fade-in">{{ $message }}</p> @enderror
                </div>
                <button type="button" wire:click="back" class="btn-ghost btn-sm -ml-3"><x-lucide-arrow-left class="size-4" /> {{ __('ui.back') }}</button>
            </div>
        @else
            <div wire:key="s3" class="animate-fade-up">
                <x-pin-pad model="pinConfirm" :length="$pinLength" submit="confirmPin" />
                <div class="min-h-8 mt-4 text-center text-sm" wire:loading wire:target="confirmPin">
                    <x-lucide-loader-circle class="inline size-4 animate-spin" />
                </div>
                <button type="button" wire:click="back" class="btn-ghost btn-sm -ml-3"><x-lucide-arrow-left class="size-4" /> {{ __('ui.back') }}</button>
            </div>
        @endif
    @endif
</div>
