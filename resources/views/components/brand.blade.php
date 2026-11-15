@props(['size' => 'md', 'dark' => false, 'showName' => true, 'stacked' => false, 'onYellow' => false])
{{-- on-yellow: for yellow backgrounds the icon square turns black with a yellow shuttle --}}
@php
    $box = ['sm' => 'size-8 rounded-xl', 'md' => 'size-10 rounded-2xl', 'lg' => 'size-16 rounded-3xl', 'xl' => 'size-20 rounded-[1.75rem]'][$size];
    $text = ['sm' => 'text-base', 'md' => 'text-lg', 'lg' => 'text-2xl', 'xl' => 'text-3xl'][$size];
    $lockupH = ['sm' => 'h-8', 'md' => 'h-10', 'lg' => 'h-14', 'xl' => 'h-20'][$size];
    $stackedH = ['sm' => 'h-16', 'md' => 'h-20', 'lg' => 'h-28', 'xl' => 'h-36'][$size];
@endphp
@if (\App\Support\Tenancy::hq() && ! \App\Support\Tenancy::current())
    {{-- The product's own site (HQ root): its logo, not a club's --}}
    <x-site-logo :dark="$dark" {{ $attributes->except('loop') }} />
@elseif ($brandLogo)
    {{-- Admin uploaded a custom logo (Settings → Branding) --}}
    <span {{ $attributes->class('inline-flex items-center gap-2.5') }}>
        <img src="{{ $brandLogo }}" alt="{{ $brandName }}" class="{{ $box }} object-contain">
        @if ($showName)<span class="font-bold tracking-tight leading-none {{ $text }}">{{ $brandName }}</span>@endif
    </span>
@elseif (! $showName)
    <img src="{{ asset($onYellow ? 'brand/icon-on-yellow.svg' : 'brand/favicon.svg') }}" alt="{{ $brandName }}" {{ $attributes->class($box) }}>
@elseif ($stacked)
    <img src="{{ asset('brand/logo-stacked.svg') }}" alt="{{ $brandName }}" {{ $attributes->class("$stackedH w-auto") }}>
@else
    <x-logo-animated :dark="$dark" :on-yellow="$onYellow" :loop="$attributes->has('loop')" {{ $attributes->except('loop')->class($lockupH) }} />
@endif
