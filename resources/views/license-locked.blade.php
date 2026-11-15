<x-layouts.plain :title="__('developer.locked_title')">
    <x-toasts />
    <div class="max-w-md w-full text-center animate-fade-up">
        <x-brand size="lg" class="mx-auto mb-8" />
        <span class="mx-auto grid place-items-center size-20 rounded-full bg-ink text-brand mb-6 animate-pop"><x-lucide-lock-keyhole class="size-9" /></span>
        <h1 class="text-3xl font-bold">{{ __('developer.locked_title') }}</h1>
        <p class="text-ink-60 mt-3">
            {{ $license->status() === 'suspended' ? __('developer.suspended_body') : __('developer.locked_body', ['date' => bn_digits($license->expiresAt()?->format('d/m/Y') ?? '—')]) }}
        </p>
        @if ($license->contact())
            <p class="mt-6 card-yellow font-bold text-lg"><x-lucide-phone class="inline size-5" /> {{ __('developer.call') }}: {{ $license->contact() }}</p>
        @endif
        <form method="POST" action="{{ route('license.locked') }}" class="mt-6">@csrf
            <button class="btn-dark w-full"><x-lucide-refresh-cw class="size-5" /> {{ __('developer.recheck') }}</button>
        </form>
    </div>
</x-layouts.plain>
