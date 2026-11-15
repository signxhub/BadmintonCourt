@props(['size' => 'md', 'dark' => false, 'showName' => true])
@php
    $box = ['sm' => 'size-8 rounded-xl', 'md' => 'size-10 rounded-2xl', 'lg' => 'size-16 rounded-3xl', 'xl' => 'size-20 rounded-[1.75rem]'][$size];
    $text = ['sm' => 'text-base', 'md' => 'text-lg', 'lg' => 'text-2xl', 'xl' => 'text-3xl'][$size];
@endphp
<span {{ $attributes->class('inline-flex items-center gap-2.5') }}>
    @if ($brandLogo)
        <img src="{{ $brandLogo }}" alt="{{ $brandName }}" class="{{ $box }} object-contain">
    @else
        <span class="{{ $box }} grid place-items-center bg-ink text-brand {{ $dark ? 'ring-1 ring-white/15' : '' }}">
            <x-icon.shuttle class="w-1/2 h-1/2 rotate-[20deg]" stroke-width="2.5" />
        </span>
    @endif
    @if ($showName)
        <span class="font-extrabold tracking-tight leading-none {{ $text }}">{{ $brandName }}</span>
    @endif
</span>
