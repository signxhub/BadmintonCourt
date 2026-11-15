<div class="animate-fade-up">
    <div class="flex items-center justify-between mb-8">
        @unless ($this->forced)
            <a href="{{ route('profile') }}" wire:navigate class="btn-icon -ml-2"><x-lucide-arrow-left class="size-5" /></a>
        @else
            <x-brand size="sm" on-yellow />
        @endunless
        <form method="POST" action="{{ route('logout') }}">@csrf
            <button class="btn-ghost btn-sm"><x-lucide-log-out class="size-4" /> {{ __('ui.logout') }}</button>
        </form>
    </div>

    <span class="grid place-items-center size-16 rounded-3xl bg-brand mb-6 animate-pop"><x-lucide-key-round class="size-8" /></span>
    <h1 class="text-3xl font-extrabold tracking-tight">
        {{ match ($step) { 1 => __('ui.current_pin'), 2 => __('ui.change_pin_title'), default => __('ui.confirm_pin') } }}
    </h1>
    <p class="text-ink-60 mt-2 mb-8">
        {{ auth()->user()->isStaff() ? __('ui.change_pin_staff_note') : __('ui.change_pin_subtitle') }}
    </p>

    @if ($step === 1)
        <div wire:key="c1">
            <x-pin-pad model="current" :length="auth()->user()->pin_length" submit="checkCurrent" />
            <div class="min-h-8 mt-4 text-center text-sm font-semibold">@error('current') <p class="animate-fade-in">{{ $message }}</p> @enderror</div>
        </div>
    @elseif ($step === 2)
        <div wire:key="c2-{{ $pinLength }}">
            @unless (auth()->user()->isStaff())
                <div class="flex justify-center gap-2 mb-6">
                    @foreach ([4 => 'digits_4', 6 => 'digits_6'] as $len => $label)
                        <button type="button" wire:click="setLength({{ $len }})" class="chip {{ $pinLength === $len ? 'chip-active' : '' }}">{{ __('ui.'.$label) }}</button>
                    @endforeach
                </div>
            @endunless
            <x-pin-pad model="pin" :length="$pinLength" submit="choosePin" />
            <div class="min-h-8 mt-4 text-center text-sm font-semibold">@error('pin') <p class="animate-fade-in">{{ $message }}</p> @enderror</div>
        </div>
    @else
        <div wire:key="c3">
            <x-pin-pad model="pinConfirm" :length="$pinLength" submit="confirmPin" />
        </div>
    @endif
</div>
