<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
    @include('partials.head', ['title' => setting('site.tagline'), 'ogDescription' => __('site.hero_title_1').' '.__('site.hero_title_2').' '.__('site.hero_title_3')])
    @include('site.meta-pixel')
</head>
@php
    $plans = (array) setting('site.plans', []);
    $demo = (string) setting('site.demo_url', '/demo');
    $demoUrl = str_starts_with($demo, 'http') ? $demo : url($demo);
    $wa = \App\Support\Phone::normalize((string) setting('site.whatsapp'));
    $wa = $wa ? (str_starts_with($wa, '01') ? '88'.$wa : $wa) : '';   // wa.me needs the country code
    $features = [
        ['list-ordered', 'f1'], ['radio', 'f2'], ['tv', 'f3'], ['wallet', 'f4'],
        ['trophy', 'f5'], ['swords', 'f6'], ['chart-column', 'f7'], ['shield-check', 'f8'],
    ];
@endphp
<body class="site bg-paper text-ink antialiased overflow-x-clip">
    <x-toasts />

    {{-- Scroll progress --}}
    <div aria-hidden="true" class="fixed inset-x-0 top-0 z-[60] h-[3px] origin-left scale-x-0 bg-brand" id="site-progress"></div>

    {{-- Nav: a floating glass bar that tightens on scroll; the current section is underlined --}}
    @php $navItems = [['features', 'nav_features'], ['demo', 'nav_demo'], ['pricing', 'nav_pricing'], ['faq', 'nav_faq']]; @endphp
    <header x-data="{ open: false, scrolled: false, active: '', get dark() { return ! this.scrolled && ! this.open } }" @scroll.window="scrolled = window.scrollY > 12"
            @nav-active.window="active = $event.detail" @keydown.escape.window="open = false"
            class="fixed inset-x-0 top-0 z-50 px-3 sm:px-4 transition-all duration-300" :class="scrolled ? 'pt-2' : 'pt-3 sm:pt-4'">
        <nav class="mx-auto max-w-6xl h-14 sm:h-16 pl-3 pr-2 sm:pl-4 flex items-center justify-between gap-3 rounded-2xl transition-all duration-300"
             :class="scrolled || open ? 'bg-paper/90 backdrop-blur-md ring-1 ring-ink/5 shadow-[0_12px_36px_-14px_rgb(0_0_0/.28)]' : ''">
            <a href="#top" class="shrink-0 transition hover:opacity-80"><x-site-logo x-bind:class="dark && 'is-dark'" /></a>
            <div class="hidden md:flex items-center gap-0.5 rounded-xl p-1" :class="dark ? 'bg-white/10 ring-1 ring-white/10' : ''">
                @foreach ($navItems as [$id, $label])
                    <a href="#{{ $id }}" class="relative px-3.5 py-1.5 rounded-lg text-sm font-semibold transition"
                       :class="active === '{{ $id }}' ? (dark ? 'bg-brand text-ink' : 'bg-ink text-paper') : (dark ? 'text-white/70 hover:text-white hover:bg-white/10' : 'text-ink-60 hover:text-ink hover:bg-ink-5')">{{ __('site.'.$label) }}</a>
                @endforeach
            </div>
            <div class="flex items-center gap-1.5">
                <a href="#order" data-magnetic class="btn-primary btn-sm hidden sm:inline-flex group">{{ __('site.nav_order') }} <x-lucide-arrow-right class="size-4 transition group-hover:translate-x-0.5" /></a>
                <button @click="open = ! open" class="md:hidden btn-icon relative" :class="dark && 'text-paper hover:bg-white/10'" :aria-expanded="open" aria-label="Menu">
                    <x-lucide-menu class="size-6 transition duration-300" ::class="open && 'rotate-90 opacity-0 scale-50'" />
                    <x-lucide-x class="size-6 absolute inset-0 m-auto transition duration-300 rotate-[-90deg] opacity-0 scale-50" ::class="open && 'rotate-0! opacity-100! scale-100!'" />
                </button>
            </div>
        </nav>
        <div x-show="open" x-cloak @click.outside="open = false"
             x-transition:enter="transition duration-300 ease-[cubic-bezier(.16,1,.3,1)]" x-transition:enter-start="opacity-0 -translate-y-3 scale-[.98]"
             x-transition:leave="transition duration-150" x-transition:leave-end="opacity-0 -translate-y-2"
             class="md:hidden mx-auto max-w-6xl mt-2 rounded-2xl bg-paper/95 backdrop-blur-xl ring-1 ring-ink/5 shadow-[0_20px_50px_-20px_rgb(0_0_0/.35)] p-2">
            @foreach ($navItems as $i => [$id, $label])
                <a href="#{{ $id }}" @click="open = false" class="flex items-center justify-between px-4 py-3.5 rounded-xl font-semibold hover:bg-ink-5"
                   x-show="open" x-transition:enter="transition duration-500" x-transition:enter-start="opacity-0 translate-x-3" style="transition-delay: {{ 40 + $i * 45 }}ms">
                    {{ __('site.'.$label) }} <x-lucide-arrow-up-right class="size-4 text-ink-40" />
                </a>
            @endforeach
            <a href="#order" @click="open = false" class="btn-primary w-full mt-1">{{ __('site.nav_order') }} <x-lucide-arrow-right class="size-5" /></a>
        </div>
    </header>

    <main id="top">
        {{-- Hero --}}
        <section class="site-hero relative pt-28 sm:pt-36 pb-14 sm:pb-24 overflow-hidden bg-ink text-paper" data-spot>
            {{-- Living background: aurora blobs, a fading grid, a cursor spotlight, drifting shuttles --}}
            <div aria-hidden="true" class="absolute inset-0 bg-[radial-gradient(120%_80%_at_70%_0%,#1c1a10_0%,#0a0a0a_55%,#050505_100%)]"></div>
            <div aria-hidden="true" class="site-aurora site-orb absolute -top-72 -right-56 size-[56rem]" style="--c: rgb(255 211 0 / .3)"></div>
            <div aria-hidden="true" class="site-aurora site-orb absolute top-32 -left-72 size-[42rem] [animation-delay:-7s] [animation-duration:22s]" style="--c: rgb(255 184 0 / .16)"></div>
            <div aria-hidden="true" class="site-aurora site-orb absolute -bottom-40 right-1/4 size-[32rem] [animation-delay:-12s]" style="--c: rgb(255 232 115 / .12)"></div>
            <div aria-hidden="true" class="absolute inset-0 site-grid site-grid-dark"></div>
            <div aria-hidden="true" class="absolute inset-0 site-spot"></div>
            @foreach ([['left-[6%] top-[22%] size-7 -rotate-12', '0s'], ['right-[8%] top-[16%] size-5 rotate-45', '-4s'], ['left-[44%] top-[12%] size-4 rotate-12', '-8s'], ['left-[12%] bottom-[14%] size-6 rotate-[30deg]', '-2s']] as [$pos, $delay])
                <x-icon.shuttle aria-hidden="true" class="site-drift absolute {{ $pos }} text-brand/25 hidden sm:block" style="animation-delay: {{ $delay }}" />
            @endforeach
            <div class="relative mx-auto max-w-6xl px-4 sm:px-6 grid lg:grid-cols-[1.05fr_.95fr] gap-12 lg:gap-6 items-center">
                <div class="text-center lg:text-left">
                    <h1 class="text-[clamp(2.3rem,6.4vw,4.6rem)] font-extrabold leading-[1.12] tracking-tight">
                        <span class="block animate-fade-up [animation-delay:80ms]">{{ __('site.hero_title_1') }}</span>
                        <span class="block animate-fade-up [animation-delay:160ms]">{{ __('site.hero_title_2') }}</span>
                        <span class="relative inline-block animate-fade-up [animation-delay:240ms]">
                            <span class="relative z-10 text-brand">{{ __('site.hero_title_3') }}</span>
                            <span aria-hidden="true" class="absolute inset-x-0 bottom-[.08em] h-[.38em] bg-brand/30 -z-0 site-underline"></span>
                        </span>
                    </h1>
                    <p class="mt-6 text-lg text-white/65 max-w-xl mx-auto lg:mx-0 animate-fade-up [animation-delay:320ms]">{{ __('site.hero_sub') }}</p>
                    <div class="mt-8 flex flex-wrap justify-center lg:justify-start gap-3 animate-fade-up [animation-delay:400ms]">
                        <a href="#demo" data-magnetic class="btn-primary group"><span class="grid place-items-center size-7 -ml-1 rounded-full bg-ink text-brand transition group-hover:scale-110"><x-lucide-play class="size-3.5 fill-current" /></span> {{ __('site.hero_cta_demo') }}</a>
                        <a href="#pricing" data-magnetic class="btn bg-white/10 text-paper ring-1 ring-white/15 hover:bg-white/15">{{ __('site.hero_cta_pricing') }}</a>
                    </div>
                    <ul class="mt-8 flex flex-wrap justify-center lg:justify-start gap-x-6 gap-y-2 text-sm font-semibold text-white/60 animate-fade-up [animation-delay:480ms]">
                        @foreach (['hero_point_1', 'hero_point_2', 'hero_point_3'] as $pt)
                            <li class="flex items-center gap-1.5"><x-lucide-circle-check class="size-4 text-brand" /> {{ __('site.'.$pt) }}</li>
                        @endforeach
                    </ul>
                </div>
                {{-- Phones on a yellow stage --}}
                <div class="relative mx-auto w-full max-w-[30rem] aspect-[1/1.12] animate-fade-up [animation-delay:200ms]" data-parallax>
                    <div aria-hidden="true" class="absolute inset-x-[3%] top-[14%] bottom-[4%] rounded-[2.5rem] bg-white/[.04] ring-1 ring-white/10 overflow-hidden shadow-[0_40px_80px_-30px_rgb(0_0_0/.8)]" data-depth="4">
                        <div class="absolute inset-0 opacity-[.18] bg-[radial-gradient(circle,#FFD300_1.2px,transparent_1.4px)] bg-[length:18px_18px]"></div>
                        <div class="site-orb absolute -right-32 -top-32 size-96" style="--c: rgb(255 211 0 / .4)"></div>
                        <div class="absolute -left-16 -bottom-16 size-56 rounded-full border-[26px] border-brand/20"></div>
                    </div>
                    <div class="absolute right-[6%] top-[2%] w-[42%]" data-depth="-14"><x-phone-mockup :src="asset('brand/screens/console.jpg')" alt="" class="site-float [animation-delay:-3s]" /></div>
                    <div class="absolute left-[12%] top-[5%] w-[47%] z-10" data-depth="10"><x-phone-mockup :src="asset('brand/screens/home.jpg')" alt="" class="site-float" /></div>

                    {{-- Floating cards --}}
                    <div class="absolute z-20 left-0 top-[56%] rounded-2xl text-ink bg-paper ring-1 ring-ink/5 shadow-[0_18px_40px_-14px_rgb(0_0_0/.35)] px-3.5 py-2.5 site-pop">
                        <p class="flex items-center gap-1.5 text-[clamp(9px,2.4vw,12px)] font-semibold text-ink-60"><span class="size-1.5 rounded-full bg-[#16a34a] animate-pulse"></span> {{ __('site.mock_live') }}</p>
                        <p class="mt-1 flex items-baseline gap-2 font-extrabold num leading-none text-[clamp(18px,5vw,28px)]"><span>১৪</span><span class="text-ink-20 text-[.6em]">–</span><span class="text-ink-40">১২</span></p>
                    </div>
                    <div class="absolute z-20 right-0 bottom-[20%] w-[44%] flex items-center gap-[4%] rounded-2xl bg-ink text-paper shadow-[0_18px_40px_-14px_rgb(0_0_0/.5)] p-[3%] site-pop [animation-delay:1.2s]">
                        <span class="grid place-items-center shrink-0 size-[clamp(28px,8vw,40px)] rounded-xl bg-brand text-ink"><x-lucide-qr-code class="size-1/2" /></span>
                        <span class="min-w-0 leading-tight">
                            <span class="block text-[clamp(9px,2.3vw,12px)] text-white/60 truncate">{{ __('site.mock_topup') }}</span>
                            <span class="block font-bold num text-[clamp(13px,3.4vw,17px)]">৳৫০০</span>
                        </span>
                    </div>
                    <div class="absolute z-20 left-1/2 -translate-x-1/2 bottom-0 flex items-center gap-2 rounded-full bg-paper text-ink pl-2 pr-4 py-1.5 shadow-[0_18px_40px_-14px_rgb(0_0_0/.4)] text-[clamp(11px,2.8vw,14px)] font-semibold whitespace-nowrap site-pop [animation-delay:1.4s]">
                        <span class="grid place-items-center size-7 rounded-full bg-ink"><x-icon.shuttle class="size-4 text-brand" /></span> {{ __('match.say_now_serving', ['name' => 'রাফি']) }}
                    </div>
                </div>
            </div>
        </section>

        {{-- Feature marquee (pauses on hover) --}}
        <div class="relative bg-ink text-paper py-4 overflow-hidden site-marquee-wrap border-t border-white/10" aria-hidden="true">
            <div class="site-marquee flex w-max gap-3">
                @foreach ([1, 2] as $copy)
                    @foreach ($features as [$icon, $k])
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/[.06] ring-1 ring-white/10 px-4 py-2 text-sm font-semibold whitespace-nowrap hover:bg-brand hover:text-ink transition">
                            <x-dynamic-component :component="'lucide-'.$icon" class="size-4" /> {{ __('site.'.$k.'_t') }}
                        </span>
                    @endforeach
                @endforeach
            </div>
        </div>

        {{-- Numbers that count up --}}
        <section class="py-12 sm:py-16">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
                @foreach ([[8, '+', 'stat_1', 'layout-grid'], [100, '%', 'stat_2', 'languages'], [24, '', 'stat_3', 'timer'], [0, '', 'stat_4', 'download-cloud']] as $i => [$n, $suffix, $k, $icon])
                    <div class="group relative rounded-3xl bg-ink-3 ring-1 ring-ink-5 p-5 sm:p-6 overflow-hidden" data-reveal style="--d: {{ $i * 70 }}ms" data-spot>
                        <div aria-hidden="true" class="site-spot"></div>
                        <x-dynamic-component :component="'lucide-'.$icon" class="relative size-5 text-ink-40 transition group-hover:text-ink group-hover:-rotate-6" />
                        <p class="relative mt-3 text-4xl sm:text-5xl font-extrabold num tracking-tight" x-data="{ go: false }" x-intersect.once="go = true">
                            <template x-if="go"><span x-countup="{{ $n }}">০</span></template><span x-show="! go">০</span>{{ $suffix }}
                        </p>
                        <p class="relative mt-1 text-sm text-ink-60">{{ __('site.'.$k) }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Features --}}
        <section id="features" class="py-14 sm:py-28 scroll-mt-16">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="text-center max-w-2xl mx-auto" data-reveal>
                    <p class="site-kicker">{{ __('site.features_kicker') }}</p>
                    <h2 class="mt-3 text-[clamp(1.8rem,4vw,2.8rem)] font-extrabold tracking-tight">{{ __('site.features_title') }}</h2>
                </div>
                <div class="mt-8 sm:mt-12 grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    @foreach ($features as $i => [$icon, $k])
                        <div data-reveal style="--d: {{ $i * 60 }}ms">
                        <div class="group relative h-full rounded-2xl sm:rounded-3xl p-4 sm:p-6 ring-1 ring-ink-10 bg-paper overflow-hidden transition-shadow duration-300 hover:shadow-[0_24px_50px_-20px_rgb(0_0_0/.3)] {{ $i === 1 ? 'bg-brand! ring-brand!' : '' }} {{ $i === 2 ? 'bg-ink! text-paper ring-ink!' : '' }}"
                             data-tilt data-spot>
                            <div aria-hidden="true" class="site-spot"></div>
                            <span class="relative grid place-items-center size-10 sm:size-12 rounded-xl sm:rounded-2xl transition group-hover:scale-110 group-hover:-rotate-6 {{ $i === 2 ? 'bg-brand text-ink' : 'bg-ink text-brand' }}">
                                <x-dynamic-component :component="'lucide-'.$icon" class="size-5 sm:size-6" />
                            </span>
                            <h3 class="relative mt-3 sm:mt-5 text-[15px] sm:text-lg font-bold leading-snug">{{ __('site.'.$k.'_t') }}</h3>
                            <p class="relative mt-1 sm:mt-2 text-xs sm:text-sm leading-relaxed {{ $i === 2 ? 'text-white/65' : 'text-ink-60' }}">{{ __('site.'.$k.'_d') }}</p>
                        </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- How it works --}}
        <section class="relative py-20 sm:py-24 bg-ink text-paper overflow-hidden">
            <div aria-hidden="true" class="absolute inset-0 opacity-[.07] bg-[radial-gradient(circle,#fff_1px,transparent_1.2px)] bg-[length:22px_22px]"></div>
            <div aria-hidden="true" class="site-orb absolute -top-48 left-1/2 -translate-x-1/2 size-[44rem]" style="--c: rgb(255 211 0 / .15)"></div>
            <div class="relative mx-auto max-w-6xl px-4 sm:px-6">
                <div class="text-center max-w-2xl mx-auto" data-reveal>
                    <p class="site-kicker site-kicker-dark">{{ __('site.how_kicker') }}</p>
                    <h2 class="mt-4 text-[clamp(1.8rem,4vw,2.8rem)] font-extrabold tracking-tight">{{ __('site.how_title') }}</h2>
                </div>
                <ol class="relative mt-14 grid md:grid-cols-3 gap-8 md:gap-6">
                    <span aria-hidden="true" class="hidden md:block absolute top-8 left-[17%] right-[17%] border-t-2 border-dashed border-white/20 origin-left site-draw" data-reveal></span>
                    @foreach ([['credit-card', 'how_1'], ['link', 'how_2'], ['trophy', 'how_3']] as $i => [$icon, $k])
                        <li class="relative flex md:flex-col md:items-center gap-5 md:text-center" data-reveal style="--d: {{ $i * 110 }}ms">
                            @if ($i < 2)<span aria-hidden="true" class="md:hidden absolute left-8 top-16 -bottom-8 border-l-2 border-dashed border-white/15"></span>@endif
                            <span class="relative shrink-0 grid place-items-center size-16 rounded-2xl bg-brand text-ink shadow-[0_0_0_8px_#000,0_0_40px_rgb(255_211_0/.35)]">
                                <x-dynamic-component :component="'lucide-'.$icon" class="size-7" />
                                <span class="absolute -top-2 -right-2 grid place-items-center size-7 rounded-full bg-paper text-ink text-sm font-extrabold num ring-4 ring-ink">{{ bn_digits($i + 1) }}</span>
                            </span>
                            <div class="pt-1 md:pt-0">
                                <h3 class="text-xl font-bold md:mt-5">{{ __('site.'.$k.'_t') }}</h3>
                                <p class="mt-1.5 text-white/60 leading-relaxed md:max-w-xs md:mx-auto">{{ __('site.'.$k.'_d') }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
                <div class="mt-14 flex flex-wrap justify-center gap-3" data-reveal>
                    <a href="#order" class="btn-primary">{{ __('site.nav_order') }} <x-lucide-arrow-right class="size-5" /></a>
                    <a href="#demo" class="btn bg-white/10 text-paper hover:bg-white/15"><x-lucide-play class="size-5" /> {{ __('site.hero_cta_demo') }}</a>
                </div>
            </div>
        </section>

        {{-- Demo --}}
        <section id="demo" class="py-20 sm:py-28 scroll-mt-16 overflow-hidden">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 grid lg:grid-cols-2 gap-12 items-center">
                <div data-reveal>
                    <p class="site-kicker">{{ __('site.demo_kicker') }}</p>
                    <h2 class="mt-3 text-[clamp(1.8rem,4vw,2.8rem)] font-extrabold tracking-tight">{{ __('site.demo_title') }}</h2>
                    <p class="mt-4 text-ink-60 text-lg">{{ __('site.demo_sub') }}</p>
                    @if (setting('site.demo_phone'))
                        <div class="mt-6 rounded-3xl bg-ink-3 ring-1 ring-ink-10 p-4 max-w-md" x-data>
                            <p class="flex items-center gap-2 text-sm font-semibold"><x-lucide-key-round class="size-4" /> {{ __('site.demo_login') }}</p>
                            <div class="mt-3 grid grid-cols-2 gap-2">
                                @foreach ([[__('ui.phone'), (string) setting('site.demo_phone')], [__('site.demo_pin_label'), (string) setting('site.demo_pin')]] as [$label, $value])
                                    @continue($value === '')
                                    <button type="button" @click="navigator.clipboard.writeText(@js($value)); toast(@js(__('ops.copied')))"
                                            class="group text-left rounded-2xl bg-paper ring-1 ring-ink-10 px-3.5 py-2.5 hover:ring-ink transition">
                                        <span class="flex items-center justify-between text-xs text-ink-60">{{ $label }} <x-lucide-copy class="size-3.5 opacity-60 group-hover:opacity-100" /></span>
                                        <span class="block font-bold num text-lg tracking-wider">{{ $value }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif
                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="{{ $demoUrl }}" target="_blank" data-pixel-custom="OpenDemo" class="btn-primary"><x-lucide-external-link class="size-5" /> {{ __('site.demo_open') }}</a>
                        <a href="{{ rtrim($demoUrl, '/') }}/tv" target="_blank" data-pixel-custom="OpenDemo" class="btn-outline"><x-lucide-tv class="size-5" /> {{ __('site.demo_tv') }}</a>
                    </div>
                </div>
                {{-- TV in a frame --}}
                <div class="relative" data-reveal style="--d: 120ms">
                    <div aria-hidden="true" class="site-orb absolute -inset-x-[6%] top-0 bottom-[8%]" style="--c: rgb(255 211 0 / .45)"></div>
                    <div class="relative rounded-[14px] p-[1.1%] bg-[linear-gradient(145deg,#4a4a4d,#141414_30%,#2a2a2c_70%,#3d3d40)] shadow-[0_50px_90px_-35px_rgb(0_0_0/.6),inset_0_0_0_1px_rgb(255_255_255/.1)]">
                        <div class="relative overflow-hidden rounded-[8px] bg-black">
                            <img src="{{ asset('brand/screens/tv.jpg') }}" alt="" loading="lazy" decoding="async" class="w-full block">
                            <span aria-hidden="true" class="pointer-events-none absolute inset-0 bg-[linear-gradient(120deg,rgb(255_255_255/.12)_0%,transparent_35%)]"></span>
                        </div>
                    </div>
                    {{-- stand --}}
                    <div aria-hidden="true" class="relative mx-auto w-[9%] h-5 sm:h-8 bg-[linear-gradient(90deg,#1c1c1e,#4a4a4d,#1c1c1e)]"></div>
                    <div aria-hidden="true" class="relative mx-auto w-[34%] h-2 sm:h-2.5 rounded-full bg-[linear-gradient(90deg,#1c1c1e,#58585c,#1c1c1e)] shadow-[0_14px_24px_-8px_rgb(0_0_0/.5)]"></div>
                </div>
            </div>
        </section>

        {{-- Pricing --}}
        <section id="pricing" class="py-20 sm:py-28 bg-ink text-paper scroll-mt-16 relative overflow-hidden">
            <div aria-hidden="true" class="site-orb absolute -top-56 left-1/2 -translate-x-1/2 size-[50rem]" style="--c: rgb(255 211 0 / .2)"></div>
            <div class="relative mx-auto max-w-6xl px-4 sm:px-6">
                <div class="text-center max-w-2xl mx-auto" data-reveal>
                    <p class="site-kicker site-kicker-dark">{{ __('site.pricing_kicker') }}</p>
                    <h2 class="mt-3 text-[clamp(1.8rem,4vw,2.8rem)] font-extrabold tracking-tight">{{ __('site.pricing_title') }}</h2>
                    <p class="mt-3 text-white/60">{{ __('site.pricing_sub') }}</p>
                </div>
                <div class="mt-12 grid md:grid-cols-3 gap-4 items-stretch">
                    @foreach ($plans as $i => $p)
                        <div class="relative rounded-3xl p-7 flex flex-col transition-shadow duration-300 {{ ! empty($p['popular']) ? 'bg-brand text-ink md:-my-3 shadow-[0_30px_70px_-25px_rgb(255_211_0/.6)] site-glow-ring' : 'bg-white/[.06] ring-1 ring-white/10 hover:ring-brand/40' }}"
                             data-reveal style="--d: {{ $i * 90 }}ms" data-tilt-soft>
                            @if (! empty($p['popular']))<span class="absolute -top-3 left-1/2 -translate-x-1/2 badge-black whitespace-nowrap">{{ __('site.popular') }}</span>@endif
                            <p class="text-lg font-bold">{{ $p['name'] }}</p>
                            <p class="mt-3"><span class="text-5xl font-extrabold num">{{ taka($p['price']) }}</span> <span class="{{ ! empty($p['popular']) ? 'text-ink-60' : 'text-white/50' }}">{{ __('site.per', ['per' => $p['per']]) }}</span></p>
                            @if (! empty($p['note']))<p class="mt-2 text-sm font-semibold {{ ! empty($p['popular']) ? '' : 'text-brand' }}">{{ $p['note'] }}</p>@endif
                            <ul class="mt-6 space-y-2.5 text-sm flex-1">
                                @foreach (['inc_1', 'inc_2', 'inc_3', 'inc_4', 'inc_5'] as $inc)
                                    <li class="flex gap-2"><x-lucide-check class="size-4 shrink-0 mt-0.5 {{ ! empty($p['popular']) ? '' : 'text-brand' }}" /> {{ __('site.'.$inc) }}</li>
                                @endforeach
                            </ul>
                            <a href="#order" @click="Livewire.dispatch('choose-plan', { key: @js($p['key']) })" class="mt-7 {{ ! empty($p['popular']) ? 'btn-dark' : 'btn bg-paper text-ink hover:bg-white/90' }} w-full">{{ __('site.choose_plan') }}</a>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- FAQ --}}
        <section id="faq" class="py-20 sm:py-28 scroll-mt-16">
            <div class="mx-auto max-w-3xl px-4 sm:px-6">
                <div class="text-center" data-reveal>
                    <p class="site-kicker">{{ __('site.faq_kicker') }}</p>
                    <h2 class="mt-3 text-[clamp(1.8rem,4vw,2.8rem)] font-extrabold tracking-tight">{{ __('site.faq_title') }}</h2>
                </div>
                <div class="mt-10 space-y-3" x-data="{ open: 1 }">
                    @foreach ([1, 2, 3, 4, 5, 6] as $n)
                        <div class="rounded-2xl ring-1 ring-ink-10 overflow-hidden transition" :class="open === {{ $n }} && 'ring-ink! bg-ink-3'" data-reveal style="--d: {{ $n * 50 }}ms">
                            <button @click="open = open === {{ $n }} ? 0 : {{ $n }}" class="w-full flex items-center justify-between gap-4 px-5 py-4 text-left font-bold">
                                {{ __('site.q'.$n) }}
                                <x-lucide-plus class="size-5 shrink-0 transition" ::class="open === {{ $n }} && 'rotate-45'" />
                            </button>
                            <div x-show="open === {{ $n }}" x-collapse><p class="px-5 pb-5 text-ink-60">{{ __('site.a'.$n) }}</p></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- Order --}}
        <section id="order" class="py-20 sm:py-28 bg-brand scroll-mt-16 relative overflow-hidden">
            <div aria-hidden="true" class="absolute -right-16 -bottom-16 opacity-10"><x-icon.shuttle class="size-96 rotate-12" /></div>
            <div class="relative mx-auto max-w-6xl px-4 sm:px-6 grid lg:grid-cols-[.9fr_1.1fr] gap-10 items-start">
                <div data-reveal>
                    <p class="site-kicker site-kicker-yellow">{{ __('site.order_kicker') }}</p>
                    <h2 class="mt-3 text-[clamp(1.8rem,4vw,2.8rem)] font-extrabold tracking-tight">{{ __('site.order_title') }}</h2>
                    <p class="mt-4 text-lg text-ink-80">{{ __('site.order_sub') }}</p>
                    @if ($wa)
                        <a href="https://wa.me/{{ str_starts_with($wa, '880') ? $wa : '88'.$wa }}" target="_blank" data-pixel="Contact" class="mt-6 btn-dark"><x-lucide-message-circle class="size-5" /> WhatsApp</a>
                    @endif
                </div>
                <div class="rounded-[2rem] bg-paper p-5 sm:p-8 shadow-[0_30px_80px_-30px_rgb(0_0_0/.45)]" data-reveal style="--d: 100ms">
                    <livewire:site.order-form />
                </div>
            </div>
        </section>
    </main>

    {{-- Floating buttons: "order" reaches the form from anywhere (hidden while the form is on
         screen); "learn more" steps to the next section on every tap (hidden from the order
         section on, i.e. there and in the footer). --}}
    <div x-data="{
            show: true, more: true,
            steps() { return [...document.querySelectorAll('main > section')] },
            next() {
                const head = 72;
                const y = window.scrollY + head + 8;
                const s = this.steps().find((el) => el.getBoundingClientRect().top + window.scrollY > y);
                if (s) window.scrollTo({ top: s.getBoundingClientRect().top + window.scrollY - head, behavior: 'smooth' });
            },
            watch() {
                const order = document.getElementById('order');
                let ticking = false;
                const check = () => { ticking = false; this.more = order.getBoundingClientRect().top > window.innerHeight * .8; };
                addEventListener('scroll', () => { if (! ticking) { ticking = true; requestAnimationFrame(check); } }, { passive: true });
                check();
            },
         }"
         x-init="new IntersectionObserver(([e]) => show = ! e.isIntersecting, { threshold: .15 }).observe(document.getElementById('order')); watch()"
         x-show="show" x-transition.opacity.scale.90
         class="fixed bottom-[max(1rem,env(safe-area-inset-bottom))] left-1/2 -translate-x-1/2 z-40 flex items-center gap-2">
        {{-- Secondary (left): same size, black; the order button carries the motion --}}
        <button type="button" @click="next()" x-show="more" x-transition.opacity.scale.90
                class="btn h-14! px-5! sm:px-6! text-base whitespace-nowrap bg-ink text-paper ring-4 ring-paper/80 shadow-[0_15px_40px_-10px_rgb(0_0_0/.45)] hover:bg-ink/90 group">
            {{ __('site.sticky_more') }} <x-lucide-chevrons-down class="size-5 text-brand transition group-hover:translate-y-0.5" />
        </button>
        <span class="relative inline-flex site-nudge">
            {{-- pulsing halo + a light sweep across the button to draw the eye --}}
            <span aria-hidden="true" class="site-pulse absolute inset-0 rounded-2xl bg-brand"></span>
            <span aria-hidden="true" class="site-pulse absolute inset-0 rounded-2xl bg-brand [animation-delay:1.1s]"></span>
            <a href="#order" class="site-shine relative overflow-hidden btn-primary h-14! px-5! sm:px-6! text-base whitespace-nowrap shadow-[0_15px_40px_-10px_rgb(0_0_0/.45)] ring-4 ring-paper/80">
                <x-lucide-shopping-bag class="size-5 site-wiggle" /> {{ __('site.sticky_order') }}
            </a>
        </span>
    </div>

    <footer class="relative bg-ink text-paper overflow-hidden">
        <div aria-hidden="true" class="site-orb absolute -bottom-56 left-1/2 -translate-x-1/2 size-[46rem]" style="--c: rgb(255 211 0 / .1)"></div>
        <div class="relative mx-auto max-w-6xl px-4 sm:px-6 pt-16 pb-8">
            {{-- Closing call to action --}}
            <div class="relative rounded-[2rem] bg-brand text-ink p-7 sm:p-10 overflow-hidden flex flex-col md:flex-row md:items-center justify-between gap-6" data-reveal data-spot>
                <div aria-hidden="true" class="site-spot"></div>
                <x-icon.shuttle aria-hidden="true" class="absolute -right-6 -bottom-10 size-48 opacity-10 rotate-12" />
                <div class="relative">
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ __('site.footer_cta_title') }}</h2>
                    <p class="mt-2 text-ink-80">{{ __('site.footer_cta_sub') }}</p>
                </div>
                <div class="relative flex flex-wrap gap-3 shrink-0">
                    <a href="#order" data-magnetic class="btn-dark">{{ __('site.nav_order') }} <x-lucide-arrow-right class="size-5" /></a>
                    <a href="#demo" data-magnetic class="btn bg-paper/60 hover:bg-paper text-ink"><x-lucide-play class="size-5" /> {{ __('site.nav_demo') }}</a>
                </div>
            </div>

            <div class="mt-14 grid gap-10 sm:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr]">
                <div>
                    <x-site-logo dark />
                    <p class="mt-4 text-sm text-white/55 max-w-xs leading-relaxed">{{ __('site.footer_about') }}</p>
                </div>
                <div>
                    <p class="text-sm font-bold text-white/40">{{ __('site.footer_explore') }}</p>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        @foreach ($navItems as [$id, $label])
                            <li><a href="#{{ $id }}" class="group inline-flex items-center gap-1.5 text-white/75 hover:text-brand transition">{{ __('site.'.$label) }} <x-lucide-arrow-right class="size-3.5 opacity-0 -translate-x-1 transition group-hover:opacity-100 group-hover:translate-x-0" /></a></li>
                        @endforeach
                    </ul>
                </div>
                <div>
                    <p class="text-sm font-bold text-white/40">{{ __('site.footer_contact') }}</p>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        @if ($wa)<li><a href="https://wa.me/{{ $wa }}" target="_blank" rel="noopener" data-pixel="Contact" class="inline-flex items-center gap-2 text-white/75 hover:text-brand transition"><x-lucide-message-circle class="size-4" /> WhatsApp</a></li>@endif
                        @if (setting('site.facebook'))<li><a href="{{ setting('site.facebook') }}" target="_blank" rel="noopener" data-pixel="Contact" class="inline-flex items-center gap-2 text-white/75 hover:text-brand transition"><x-lucide-thumbs-up class="size-4" /> {{ __('site.footer_facebook') }}</a></li>@endif
                        @if (setting('license.contact'))<li><a href="tel:{{ preg_replace('/[^\d+]/', '', (string) setting('license.contact')) }}" class="inline-flex items-center gap-2 text-white/75 hover:text-brand transition num"><x-lucide-phone class="size-4" /> {{ setting('license.contact') }}</a></li>@endif
                        @if (setting('site.email'))<li><a href="mailto:{{ setting('site.email') }}" class="inline-flex items-center gap-2 text-white/75 hover:text-brand transition"><x-lucide-mail class="size-4" /> {{ setting('site.email') }}</a></li>@endif
                        <li><a href="#order" class="inline-flex items-center gap-2 text-white/75 hover:text-brand transition"><x-lucide-send class="size-4" /> {{ __('site.footer_order_form') }}</a></li>
                    </ul>
                </div>
            </div>

            <div class="mt-12 pt-6 border-t border-white/10 flex items-center justify-between gap-4 text-xs text-white/40">
                <p>© {{ bn_digits(date('Y')) }} {{ brand_name() }} · {{ setting('site.tagline') }}</p>
                <a href="#top" class="group grid place-items-center size-10 rounded-full ring-1 ring-white/15 hover:bg-brand hover:text-ink hover:ring-brand transition" aria-label="Top"><x-lucide-arrow-up class="size-4 transition group-hover:-translate-y-0.5" /></a>
            </div>
        </div>
    </footer>

    <script>
        (() => {
            const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
            const fine = matchMedia('(hover: hover) and (pointer: fine)').matches;

            // Reveal sections as they scroll into view.
            const els = document.querySelectorAll('[data-reveal]');
            if (!('IntersectionObserver' in window)) { els.forEach((e) => e.classList.add('is-in')); return; }
            const io = new IntersectionObserver((entries) => entries.forEach((e) => {
                if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
            }), { rootMargin: '0px 0px -8% 0px' });
            els.forEach((e) => io.observe(e));

            // Underline the menu item of the section on screen.
            const spy = new IntersectionObserver((entries) => entries.forEach((e) => {
                if (e.isIntersecting) window.dispatchEvent(new CustomEvent('nav-active', { detail: e.target.id }));
            }), { rootMargin: '-45% 0px -50% 0px' });
            ['features', 'demo', 'pricing', 'faq', 'order'].forEach((id) => document.getElementById(id) && spy.observe(document.getElementById(id)));

            // Reading progress bar.
            const bar = document.getElementById('site-progress');
            let ticking = false;
            const progress = () => {
                ticking = false;
                const max = document.documentElement.scrollHeight - innerHeight;
                bar.style.transform = `scaleX(${max > 0 ? scrollY / max : 0})`;
            };
            addEventListener('scroll', () => { if (!ticking) { ticking = true; requestAnimationFrame(progress); } }, { passive: true });
            progress();

            // Pointer effects only with a mouse: on phones a finger drag is a scroll,
            // and restyling on every touch move made scrolling stutter.
            if (reduce || !fine) return;

            // Cursor spotlight on cards and the hero (one update per frame).
            document.querySelectorAll('[data-spot]').forEach((el) => {
                let raf = 0;
                el.addEventListener('pointermove', (e) => {
                    if (raf) return;
                    raf = requestAnimationFrame(() => {
                        raf = 0;
                        const r = el.getBoundingClientRect();
                        el.style.setProperty('--mx', `${e.clientX - r.left}px`);
                        el.style.setProperty('--my', `${e.clientY - r.top}px`);
                    });
                });
            });

            // 3D tilt that follows the pointer.
            document.querySelectorAll('[data-tilt]').forEach((el) => {
                el.addEventListener('pointermove', (e) => {
                    const r = el.getBoundingClientRect();
                    const x = (e.clientX - r.left) / r.width - 0.5;
                    const y = (e.clientY - r.top) / r.height - 0.5;
                    el.style.setProperty('--ry', `${x * 10}deg`);
                    el.style.setProperty('--rx', `${-y * 10}deg`);
                });
                el.addEventListener('pointerleave', () => { el.style.setProperty('--rx', '0deg'); el.style.setProperty('--ry', '0deg'); });
            });

            // Buttons lean towards the pointer.
            document.querySelectorAll('[data-magnetic]').forEach((el) => {
                el.addEventListener('pointermove', (e) => {
                    const r = el.getBoundingClientRect();
                    el.style.translate = `${(e.clientX - r.left - r.width / 2) * 0.18}px ${(e.clientY - r.top - r.height / 2) * 0.28}px`;
                });
                el.addEventListener('pointerleave', () => { el.style.translate = ''; });
            });

            // Hero phones drift with the pointer (parallax depth).
            const stage = document.querySelector('[data-parallax]');
            if (stage) {
                const layers = stage.querySelectorAll('[data-depth]');
                addEventListener('pointermove', (e) => {
                    const x = e.clientX / innerWidth - 0.5;
                    const y = e.clientY / innerHeight - 0.5;
                    layers.forEach((l) => { const d = +l.dataset.depth; l.style.translate = `${x * d}px ${y * d}px`; });
                }, { passive: true });
            }
        })();
    </script>
    @livewireScriptConfig
</body>
</html>
