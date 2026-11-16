{{--
    House-style phone mockup (docs/BRAND.md → Phone mockups): a slim titanium-edged
    frame with side buttons, a white status bar with the Dynamic Island, time on the
    left, signal/Wi-Fi/battery on the right, and the screenshot starting below the
    status bar.
--}}
@props(['src', 'alt' => '', 'time' => '9:41'])
<div {{ $attributes->class('phone-mock') }}>
    {{-- The screen keeps the iPhone's 390×844 shape so the screenshot is never cropped at the sides. --}}
    <span aria-hidden="true" class="phone-mock-btn left-[-1.2%] top-[17%] h-[4%]"></span>
    <span aria-hidden="true" class="phone-mock-btn left-[-1.2%] top-[24%] h-[7.5%]"></span>
    <span aria-hidden="true" class="phone-mock-btn left-[-1.2%] top-[33%] h-[7.5%]"></span>
    <span aria-hidden="true" class="phone-mock-btn right-[-1.2%] top-[26%] h-[11%]"></span>
    <div class="phone-mock-body">
        <div class="relative w-full aspect-[390/844] overflow-hidden rounded-[12.5%/5.8%] bg-paper flex flex-col" style="container-type: inline-size">
            <div class="relative h-[5.6%] shrink-0 flex items-center justify-between px-[8%] text-[4.1cqw] font-semibold text-ink">
                <span class="text-[0.9em] tracking-tight">{{ $time }}</span>
                <span class="flex items-center gap-[0.3em]">
                    <svg viewBox="0 0 18 12" class="h-[0.72em] w-auto fill-current"><rect x="0" y="8" width="3" height="4" rx="1"/><rect x="5" y="5.5" width="3" height="6.5" rx="1"/><rect x="10" y="3" width="3" height="9" rx="1"/><rect x="15" y="0" width="3" height="12" rx="1"/></svg>
                    <svg viewBox="0 0 16 12" class="h-[0.72em] w-auto fill-current"><path d="M8 11.5 5.6 9a3.4 3.4 0 0 1 4.8 0z"/><path d="M3.4 6.8a6.6 6.6 0 0 1 9.2 0l-1.5 1.5a4.4 4.4 0 0 0-6.2 0z"/><path d="M1.2 4.6a9.7 9.7 0 0 1 13.6 0l-1.5 1.5a7.6 7.6 0 0 0-10.6 0z"/></svg>
                    <svg viewBox="0 0 27 13" class="h-[0.78em] w-auto fill-current"><rect x=".5" y=".5" width="22" height="12" rx="3.5" fill="none" stroke="currentColor" stroke-opacity=".4"/><rect x="2" y="2" width="16" height="9" rx="2"/><path d="M24 4.5v4c.8-.3 1.5-1 1.5-2s-.7-1.7-1.5-2z" fill-opacity=".45"/></svg>
                </span>
                <span class="absolute left-1/2 top-[20%] -translate-x-1/2 w-[31%] h-[66%] rounded-full bg-black"></span>
            </div>
            <img src="{{ $src }}" alt="{{ $alt }}" loading="lazy" decoding="async" class="w-full flex-1 min-h-0 object-cover object-top">
            {{-- glass sheen --}}
            <span aria-hidden="true" class="pointer-events-none absolute inset-0 bg-[linear-gradient(115deg,rgb(255_255_255/.18)_0%,transparent_28%)]"></span>
        </div>
    </div>
</div>
