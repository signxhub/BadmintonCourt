<div class="animate-fade-up">
    <div class="flex items-center justify-between mb-8 md:mb-6">
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}" class="btn-icon -ml-2"><x-lucide-arrow-left class="size-5" /></a>
        <x-brand size="sm" on-yellow />
    </div>
    <span class="grid place-items-center size-16 md:size-12 rounded-3xl md:rounded-2xl bg-ink text-brand mb-6 md:mb-4 animate-pop"><x-lucide-shield-check class="size-8 md:size-6" /></span>
    <h1 class="text-3xl md:text-2xl font-bold tracking-tight">{{ __('ui.pin_confirm_title') }}</h1>
    <p class="text-ink-60 mt-2 mb-8 md:mb-6 md:text-sm">{{ __('ui.pin_confirm_body') }}</p>
    <x-pin-pad model="pin" :length="auth()->user()->pin_length" submit="confirm" />
    <div class="min-h-8 mt-4 text-center text-sm font-semibold">@error('pin') <p class="animate-fade-in">{{ $message }}</p> @enderror</div>
</div>
