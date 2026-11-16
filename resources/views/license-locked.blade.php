<x-layouts.plain :title="__('developer.locked_title')">
    <x-toasts />
    <div class="max-w-md w-full text-center animate-fade-up">
        <x-brand size="lg" class="mx-auto mb-8" />
        <span class="mx-auto grid place-items-center size-20 rounded-full bg-ink text-brand mb-6 animate-pop"><x-lucide-lock-keyhole class="size-9" /></span>
        <h1 class="text-3xl font-bold">{{ __('developer.locked_title') }}</h1>
        <p class="text-ink-60 mt-3">
            {{ $license->status() === 'suspended' ? __('developer.suspended_body') : __('developer.locked_body', ['date' => bn_digits($license->expiresAt()?->format('d/m/Y') ?? '–')]) }}
        </p>
        @if ($license->contact())
            <p class="mt-6 card-yellow font-bold text-lg"><x-lucide-phone class="inline size-5" /> {{ __('developer.call') }}: {{ $license->contact() }}</p>
        @endif
        @php $folderClub = \App\Support\Tenancy::current() && ! (\App\Support\Tenancy::entry(\App\Support\Tenancy::current())['legacy'] ?? false); @endphp
        @if ($folderClub && $license->status() !== 'suspended')
            {{-- A club admin renews right here; anyone else signs in as the admin first. --}}
            @if (auth()->user()?->isAdmin())
                <a href="{{ route('admin.subscription') }}" class="btn-primary w-full mt-6"><x-lucide-crown class="size-5" /> {{ __('developer.renew_now') }}</a>
            @elseif (! auth()->check())
                <a href="{{ route('login') }}" class="btn-primary w-full mt-6"><x-lucide-log-in class="size-5" /> {{ __('developer.renew_login') }}</a>
            @endif
        @endif
        <form method="POST" action="{{ route('license.locked') }}" class="mt-3">@csrf
            <button class="btn-dark w-full"><x-lucide-refresh-cw class="size-5" /> {{ __('developer.recheck') }}</button>
        </form>
    </div>
</x-layouts.plain>
