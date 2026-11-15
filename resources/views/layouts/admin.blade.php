<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>@include('partials.head')</head>
<body class="min-h-dvh bg-ink-3" x-data="{ nav: false }">
    <x-toasts />
    @php
        $user = auth()->user();
        $items = [
            ['admin.dashboard', 'layout-dashboard', 'nav_dashboard', true],
            ['admin.members', 'users-round', 'nav_members', $user->isAdmin() || $user->can('member.approve') || $user->can('member.reset_pin')],
            ['admin.permissions', 'shield-check', 'nav_permissions', $user->isAdmin()],
            ['admin.texts', 'languages', 'nav_texts', $user->isAdmin()],
            ['admin.settings', 'settings', 'nav_settings', $user->isAdmin()],
            ['admin.audit', 'history', 'nav_audit', $user->isAdmin()],
        ];
    @endphp

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-50 w-72 bg-ink text-paper flex flex-col transition-transform duration-500 ease-[cubic-bezier(.16,1,.3,1)] lg:translate-x-0"
           :class="nav ? 'translate-x-0' : '-translate-x-full'">
        <div class="h-20 px-6 flex items-center justify-between">
            <a href="{{ route('admin.dashboard') }}" wire:navigate><x-brand size="sm" dark /></a>
            <button class="lg:hidden text-white/60" @click="nav = false"><x-lucide-x class="size-5" /></button>
        </div>
        <nav class="flex-1 px-3 space-y-1 overflow-y-auto">
            @foreach ($items as [$route, $icon, $label, $visible])
                @continue(! $visible)
                @php $active = request()->routeIs($route); @endphp
                <a href="{{ route($route) }}" wire:navigate
                   class="group flex items-center gap-3 h-12 px-4 rounded-2xl font-medium transition-all duration-300 {{ $active ? 'bg-brand text-ink' : 'text-white/70 hover:bg-white/10 hover:text-white' }}">
                    <x-dynamic-component :component="'lucide-'.$icon" class="size-5 transition-transform duration-300 group-hover:scale-110" />
                    {{ __('ui.'.$label) }}
                </a>
            @endforeach
        </nav>
        <div class="p-3 border-t border-white/10 space-y-1">
            <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-3 h-11 px-4 rounded-2xl text-white/70 hover:bg-white/10 hover:text-white transition">
                <x-lucide-smartphone class="size-5" /> {{ __('ui.nav_back_to_app') }}
            </a>
            <div class="flex items-center gap-3 px-4 py-3">
                <x-avatar :user="$user" size="size-9" class="ring-0!" />
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold truncate">{{ $user->name }}</p>
                    <p class="text-xs text-white/50">{{ $user->roleLabel() }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="text-white/50 hover:text-brand transition" title="{{ __('ui.logout') }}"><x-lucide-log-out class="size-5" /></button>
                </form>
            </div>
        </div>
    </aside>
    <div x-show="nav" x-transition.opacity class="fixed inset-0 z-40 bg-ink/50 lg:hidden" @click="nav = false" x-cloak></div>

    <div class="lg:pl-72">
        <header class="sticky top-0 z-30 lg:hidden bg-paper/85 backdrop-blur-xl border-b border-ink-5 pt-[env(safe-area-inset-top)]">
            <div class="h-16 px-4 flex items-center justify-between">
                <button class="btn-icon -ml-2" @click="nav = true"><x-lucide-menu class="size-5" /></button>
                <x-brand size="sm" />
                <span class="size-10"></span>
            </div>
        </header>
        <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-10 py-6 lg:py-10">
            {{ $slot }}
        </main>
    </div>

    @livewireScriptConfig
</body>
</html>
