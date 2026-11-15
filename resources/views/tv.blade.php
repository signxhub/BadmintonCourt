<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>@include('partials.head', ['title' => __('match.tv_mode')])</head>
<body class="min-h-dvh bg-ink text-paper p-6 sm:p-10">
    <div class="flex items-center justify-between mb-8">
        <x-brand size="lg" dark loop />
        <span class="text-2xl font-semibold opacity-60">{{ $court->name }}</span>
    </div>
    <div x-data="liveBoard({ url: @js(asset('feed/court-'.$court->id.'.json')), interval: 1200 })">
        <x-scoreboard big />
    </div>
    @livewireScriptConfig
</body>
</html>
