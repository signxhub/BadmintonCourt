@props(['icon' => 'inbox', 'title', 'body' => null])
<div {{ $attributes->class('flex flex-col items-center text-center py-10 px-6 animate-fade-in') }}>
    <span class="empty-icon grid place-items-center size-14 rounded-2xl bg-ink-5 mb-3">
        <x-dynamic-component :component="'lucide-'.$icon" class="size-6 text-ink-60" />
    </span>
    <p class="font-semibold">{{ $title }}</p>
    @if ($body)<p class="text-sm text-ink-60 mt-1 max-w-xs">{{ $body }}</p>@endif
    {{ $slot }}
</div>
