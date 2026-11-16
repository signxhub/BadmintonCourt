<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>@include('partials.head')</head>
<body class="min-h-dvh bg-paper">
    <x-splash />
    <x-toasts />
    <x-demo-banner />
    <x-og-autogen />
    @php $user = auth()->user(); @endphp

    <header class="sticky top-0 z-40 bg-paper/85 backdrop-blur-xl border-b border-ink-5 pt-[env(safe-area-inset-top)]">
        <div class="max-w-2xl mx-auto h-16 px-4 flex items-center justify-between">
            @persist('brand')<a href="{{ route('home') }}" wire:navigate><x-brand size="sm" /></a>@endpersist
            <div class="flex items-center gap-1">
                @if ($user->isStaff())
                    <a href="{{ route('admin.dashboard') }}" wire:navigate class="btn-icon" title="{{ __('ui.nav_admin') }}">
                        <x-lucide-layout-dashboard class="size-5" />
                    </a>
                @endif
                @php $unread = $user->unreadNotifications()->count(); @endphp
                <a href="{{ route('notifications') }}" wire:navigate class="btn-icon relative" title="{{ __('notify.title') }}">
                    <x-lucide-bell class="size-5 {{ $unread ? 'animate-[wiggle_1s_ease-in-out_2]' : '' }}" />
                    @if ($unread)<span class="absolute top-1 right-1 min-w-4 h-4 px-1 rounded-full bg-brand text-ink text-[10px] font-bold grid place-items-center ring-2 ring-paper num">{{ bn_digits(min($unread, 9)) }}</span>@endif
                </a>
                <a href="{{ route('profile') }}" wire:navigate class="ml-1 transition active:scale-90"><x-avatar :user="$user" size="size-9" /></a>
            </div>
        </div>
    </header>

    <main class="max-w-2xl mx-auto px-4 pt-5 pb-32 animate-page">
        {{ $slot }}
    </main>

    {{-- Install banner --}}
    <div x-data x-show="$store.pwa.canInstall && ! $store.pwa.dismissed" x-cloak x-transition.opacity
         class="fixed inset-x-3 bottom-24 z-40 mx-auto max-w-md card-dark flex items-center gap-3 shadow-2xl animate-fade-up">
        <span class="grid place-items-center size-10 rounded-xl bg-brand text-ink shrink-0"><x-lucide-download class="size-5" /></span>
        <div class="flex-1 min-w-0">
            <p class="font-semibold text-sm">{{ __('ui.install_app') }}</p>
            <p class="text-xs text-white/60">{{ __('ui.install_app_body') }}</p>
        </div>
        <button class="btn-primary btn-sm" @click="$store.pwa.install()">{{ __('ui.install') }}</button>
        <button class="text-white/50 hover:text-white" @click="$store.pwa.dismiss()"><x-lucide-x class="size-4" /></button>
    </div>

    {{-- Bottom navigation: persisted across pages so the yellow pill can slide between tabs --}}
    @php
        $tabs = [
            ['home', 'house', 'nav_home'],
            ['queue', 'list-ordered', 'nav_queue'],
            ['live', 'radio', 'nav_live'],
            ['leaderboard', 'trophy', 'nav_leaderboard'],
            ['wallet', 'wallet', 'nav_wallet'],
        ];
        $paths = collect($tabs)->map(fn ($t) => parse_url(route($t[0]), PHP_URL_PATH))->all();
    @endphp
    @persist('bottom-nav')
    <nav class="fixed bottom-0 inset-x-0 z-40 pb-[max(.75rem,env(safe-area-inset-bottom))] px-3 pointer-events-none"
         x-data="{ paths: @js($paths), active: -1,
                   sync() { this.active = this.paths.findIndex(p => location.pathname === p || location.pathname.startsWith(p + '/')); } }"
         x-init="sync()" x-on:livewire:navigated.window="sync()">
        <div class="pointer-events-auto relative max-w-md mx-auto grid grid-cols-5 gap-1 rounded-[1.6rem] bg-ink p-1.5 shadow-[0_18px_40px_-12px_rgb(0_0_0/.55)]">
            <span aria-hidden="true" x-show="active >= 0" x-cloak
                  class="absolute top-1.5 bottom-1.5 left-1.5 rounded-[1.2rem] bg-brand transition-transform duration-500 ease-[cubic-bezier(.34,1.56,.64,1)]"
                  :style="`width: calc((100% - 0.75rem - 1rem) / 5); transform: translateX(calc(${active} * (100% + 0.25rem)))`"></span>
            @foreach ($tabs as $i => [$route, $icon, $label])
                <a href="{{ route($route) }}" wire:navigate @click="active = {{ $i }}"
                   class="group relative z-10 flex flex-col items-center justify-center gap-0.5 h-14 rounded-[1.2rem] transition-colors duration-300"
                   :class="active === {{ $i }} ? 'text-ink' : 'text-white/60 hover:text-white'">
                    <x-dynamic-component :component="'lucide-'.$icon" class="size-[22px] transition-transform duration-300 group-active:scale-75" ::class="active === {{ $i }} && 'scale-110 -translate-y-0.5'" />
                    <span class="text-[11px] font-semibold leading-none">{{ __('ui.'.$label) }}</span>
                </a>
            @endforeach
        </div>
    </nav>
    @endpersist

    @livewireScriptConfig
</body>
</html>
