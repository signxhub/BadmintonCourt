<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>@include('partials.head')</head>
<body class="min-h-dvh bg-ink-3">
    <x-toasts />
    <header class="sticky top-0 z-30 bg-ink text-paper">
        <div class="max-w-6xl mx-auto h-16 px-4 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <x-brand size="sm" dark />
                <span class="badge-yellow"><x-lucide-code-xml class="size-3.5" /> Developer</span>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.dashboard') }}" wire:navigate class="btn-sm btn text-paper hover:bg-white/10"><x-lucide-layout-dashboard class="size-4" /> {{ __('ui.nav_admin') }}</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn-icon text-white/60 hover:text-brand hover:bg-white/10"><x-lucide-log-out class="size-5" /></button></form>
            </div>
        </div>
    </header>
    <main class="max-w-6xl mx-auto px-4 py-8 animate-page">{{ $slot }}</main>
    @livewireScriptConfig
</body>
</html>
