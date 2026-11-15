<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>@include('partials.head')</head>
<body class="min-h-dvh bg-paper">
    <x-toasts />
    <x-demo-banner />
    <div class="relative min-h-dvh flex flex-col overflow-hidden">
        {{-- Decorative yellow orb + floating shuttle --}}
        <div aria-hidden="true" class="pointer-events-none absolute -top-40 -right-32 size-[26rem] rounded-full bg-brand/90 blur-[2px] animate-pop"></div>
        <div aria-hidden="true" class="pointer-events-none absolute top-16 right-10 text-ink animate-float hidden sm:block">
            <x-icon.shuttle class="size-14 rotate-[20deg]" stroke-width="1.5" />
        </div>
        <main class="relative flex-1 flex flex-col justify-center w-full max-w-md mx-auto px-6 py-10">
            {{ $slot }}
        </main>
    </div>
    @livewireScriptConfig
</body>
</html>
