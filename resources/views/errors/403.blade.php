<x-layouts.plain :title="__('ui.error_403')">
    <div class="max-w-md text-center animate-fade-up">
        <p class="text-[7rem] leading-none font-bold num text-brand [text-shadow:0_4px_0_#000]">{{ bn_digits(403) }}</p>
        <h1 class="text-2xl font-bold mt-4">{{ __('ui.error_403') }}</h1>
        <a href="{{ url('/') }}" class="btn-dark mt-8"><x-lucide-house class="size-5" /> {{ __('ui.go_home') }}</a>
    </div>
</x-layouts.plain>
