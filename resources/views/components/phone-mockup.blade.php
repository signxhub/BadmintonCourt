{{--
    House-style phone mockup (docs/BRAND.md → Phone mockups): black bezel, a white
    status bar with the Dynamic Island, time on the left, signal/Wi-Fi/battery on the
    right, and the screenshot starting below the status bar.
--}}
@props(['src', 'alt' => '', 'time' => '9:41'])
<div {{ $attributes->class('aspect-[390/844] rounded-[16%/7.4%] bg-[#121212] p-[3.6%] shadow-[0_40px_90px_-25px_rgb(0_0_0/.55),0_0_0_2px_#2c2c2c]') }}>
    <div class="relative size-full overflow-hidden rounded-[13%/6%] bg-paper flex flex-col">
        <div class="relative h-[5.6%] shrink-0 flex items-center justify-between px-[8%] text-[clamp(7px,2.4cqw,13px)] font-semibold text-ink" style="container-type: inline-size">
            <span class="text-[0.85em]">{{ $time }}</span>
            <span class="flex items-center gap-[0.3em]">
                <svg viewBox="0 0 18 12" class="h-[0.75em] w-auto fill-current"><rect x="0" y="8" width="3" height="4" rx="1"/><rect x="5" y="5.5" width="3" height="6.5" rx="1"/><rect x="10" y="3" width="3" height="9" rx="1"/><rect x="15" y="0" width="3" height="12" rx="1"/></svg>
                <svg viewBox="0 0 16 12" class="h-[0.75em] w-auto fill-current"><path d="M8 11.5 5.6 9a3.4 3.4 0 0 1 4.8 0z"/><path d="M3.4 6.8a6.6 6.6 0 0 1 9.2 0l-1.5 1.5a4.4 4.4 0 0 0-6.2 0z"/><path d="M1.2 4.6a9.7 9.7 0 0 1 13.6 0l-1.5 1.5a7.6 7.6 0 0 0-10.6 0z"/></svg>
                <svg viewBox="0 0 27 13" class="h-[0.8em] w-auto fill-current"><rect x=".5" y=".5" width="22" height="12" rx="3.5" fill="none" stroke="currentColor" stroke-opacity=".4"/><rect x="2" y="2" width="16" height="9" rx="2"/><path d="M24 4.5v4c.8-.3 1.5-1 1.5-2s-.7-1.7-1.5-2z" fill-opacity=".45"/></svg>
            </span>
            <span class="absolute left-1/2 top-[22%] -translate-x-1/2 w-[32%] h-[64%] rounded-full bg-ink"></span>
        </div>
        <img src="{{ $src }}" alt="{{ $alt }}" loading="lazy" class="w-full flex-1 min-h-0 object-cover object-top">
    </div>
</div>
