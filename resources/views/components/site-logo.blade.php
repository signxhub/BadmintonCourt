{{-- Product (HQ) logo: the shuttle mark + the product name. --}}
@props(['dark' => false])
<span {{ $attributes->class('inline-flex items-center gap-2.5') }}>
    <img src="{{ asset('brand/icon.svg') }}" alt="" class="size-9 rounded-xl">
    <span class="leading-none">
        <span class="block text-lg font-extrabold tracking-tight {{ $dark ? 'text-paper' : 'text-ink' }}">{{ brand_name() }}</span>
        <span class="block text-[10px] font-semibold uppercase tracking-[.18em] {{ $dark ? 'text-white/50' : 'text-ink-40' }}">{{ setting('site.tagline') }}</span>
    </span>
</span>
