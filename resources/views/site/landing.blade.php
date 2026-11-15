<!DOCTYPE html>
<html lang="bn" class="scroll-smooth">
<head>
    @include('partials.head', ['title' => setting('site.tagline'), 'ogDescription' => __('site.hero_title_1').' '.__('site.hero_title_2').' '.__('site.hero_title_3')])
</head>
@php
    $plans = (array) setting('site.plans', []);
    $demo = (string) setting('site.demo_url', '/demo');
    $demoUrl = str_starts_with($demo, 'http') ? $demo : url($demo);
    $wa = preg_replace('/\D/', '', (string) setting('site.whatsapp'));
    $features = [
        ['list-ordered', 'f1'], ['radio', 'f2'], ['tv', 'f3'], ['wallet', 'f4'],
        ['trophy', 'f5'], ['swords', 'f6'], ['chart-column', 'f7'], ['shield-check', 'f8'],
    ];
@endphp
<body class="site bg-paper text-ink antialiased overflow-x-hidden">
    <x-toasts />

    {{-- Nav --}}
    <header x-data="{ open: false, scrolled: false }" @scroll.window="scrolled = window.scrollY > 10"
            class="fixed inset-x-0 top-0 z-50 transition-all duration-300" :class="scrolled ? 'bg-paper/85 backdrop-blur-xl shadow-[0_1px_0_rgb(0_0_0/.06)]' : ''">
        <nav class="mx-auto max-w-6xl px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="#top"><x-site-logo /></a>
            <div class="hidden md:flex items-center gap-1 text-sm font-semibold">
                <a href="#features" class="px-3 py-2 rounded-xl hover:bg-ink-5">{{ __('site.nav_features') }}</a>
                <a href="#demo" class="px-3 py-2 rounded-xl hover:bg-ink-5">{{ __('site.nav_demo') }}</a>
                <a href="#pricing" class="px-3 py-2 rounded-xl hover:bg-ink-5">{{ __('site.nav_pricing') }}</a>
                <a href="#faq" class="px-3 py-2 rounded-xl hover:bg-ink-5">{{ __('site.nav_faq') }}</a>
            </div>
            <div class="flex items-center gap-2">
                <a href="#order" class="btn-primary btn-sm hidden sm:inline-flex">{{ __('site.nav_order') }} <x-lucide-arrow-right class="size-4" /></a>
                <button @click="open = ! open" class="md:hidden btn-icon" aria-label="Menu"><x-lucide-menu class="size-6" /></button>
            </div>
        </nav>
        <div x-show="open" x-collapse x-cloak @click="open = false" class="md:hidden bg-paper border-t border-ink-5 px-4 pb-4 pt-2 grid gap-1 font-semibold">
            <a href="#features" class="px-3 py-3 rounded-xl hover:bg-ink-5">{{ __('site.nav_features') }}</a>
            <a href="#demo" class="px-3 py-3 rounded-xl hover:bg-ink-5">{{ __('site.nav_demo') }}</a>
            <a href="#pricing" class="px-3 py-3 rounded-xl hover:bg-ink-5">{{ __('site.nav_pricing') }}</a>
            <a href="#faq" class="px-3 py-3 rounded-xl hover:bg-ink-5">{{ __('site.nav_faq') }}</a>
            <a href="#order" class="btn-primary mt-2">{{ __('site.nav_order') }}</a>
        </div>
    </header>

    <main id="top">
        {{-- Hero --}}
        <section class="relative pt-28 sm:pt-32 pb-12 sm:pb-24 overflow-hidden">
            <div aria-hidden="true" class="absolute -top-40 -right-40 size-[38rem] rounded-full bg-brand/80 blur-3xl opacity-40 site-glow"></div>
            <div aria-hidden="true" class="absolute top-80 -left-40 size-[26rem] rounded-full bg-brand/60 blur-3xl opacity-30 site-glow [animation-delay:-6s]"></div>
            <div class="relative mx-auto max-w-6xl px-4 sm:px-6 grid lg:grid-cols-[1.05fr_.95fr] gap-12 lg:gap-6 items-center">
                <div class="text-center lg:text-left">
                    <a href="#demo" class="group inline-flex items-center gap-2.5 rounded-full bg-paper/80 backdrop-blur ring-1 ring-ink-10 shadow-[0_8px_24px_-12px_rgb(0_0_0/.25)] pl-1 pr-3.5 py-1 text-sm font-semibold animate-fade-up hover:ring-ink transition">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-ink text-brand px-2.5 py-1 text-xs font-bold"><x-lucide-sparkles class="size-3.5" /> {{ __('site.hero_badge_tag') }}</span>
                        <span>{{ __('site.hero_badge') }}</span>
                        <x-lucide-arrow-right class="size-4 text-ink-40 transition group-hover:translate-x-0.5 group-hover:text-ink" />
                    </a>
                    <h1 class="mt-6 text-[clamp(2.2rem,6vw,4.2rem)] font-extrabold leading-[1.12] tracking-tight">
                        <span class="block animate-fade-up [animation-delay:80ms]">{{ __('site.hero_title_1') }}</span>
                        <span class="block animate-fade-up [animation-delay:160ms]">{{ __('site.hero_title_2') }}</span>
                        <span class="relative inline-block animate-fade-up [animation-delay:240ms]">
                            <span class="relative z-10">{{ __('site.hero_title_3') }}</span>
                            <span aria-hidden="true" class="absolute inset-x-0 bottom-[.08em] h-[.38em] bg-brand -z-0 site-underline"></span>
                        </span>
                    </h1>
                    <p class="mt-6 text-lg text-ink-60 max-w-xl mx-auto lg:mx-0 animate-fade-up [animation-delay:320ms]">{{ __('site.hero_sub') }}</p>
                    <div class="mt-8 flex flex-wrap justify-center lg:justify-start gap-3 animate-fade-up [animation-delay:400ms]">
                        <a href="#demo" class="btn-dark"><x-lucide-play class="size-5" /> {{ __('site.hero_cta_demo') }}</a>
                        <a href="#pricing" class="btn-outline">{{ __('site.hero_cta_pricing') }}</a>
                    </div>
                    <ul class="mt-8 flex flex-wrap justify-center lg:justify-start gap-x-6 gap-y-2 text-sm font-semibold text-ink-60 animate-fade-up [animation-delay:480ms]">
                        @foreach (['hero_point_1', 'hero_point_2', 'hero_point_3'] as $pt)
                            <li class="flex items-center gap-1.5"><x-lucide-circle-check class="size-4 text-ink" /> {{ __('site.'.$pt) }}</li>
                        @endforeach
                    </ul>
                </div>
                {{-- Phones on a yellow stage --}}
                <div class="relative mx-auto w-full max-w-[30rem] aspect-[1/1.12] animate-fade-up [animation-delay:200ms]">
                    <div aria-hidden="true" class="absolute inset-x-[3%] top-[14%] bottom-[4%] rounded-[2.5rem] bg-brand overflow-hidden">
                        <div class="absolute inset-0 opacity-[.13] bg-[radial-gradient(circle,#000_1.2px,transparent_1.4px)] bg-[length:18px_18px]"></div>
                        <div class="absolute -right-16 -bottom-16 size-64 rounded-full border-[28px] border-ink/10"></div>
                        <div class="absolute -left-10 top-10 size-32 rounded-full bg-paper/30 blur-2xl"></div>
                    </div>
                    <x-phone-mockup :src="asset('brand/screens/console.jpg')" alt="" class="absolute right-[6%] top-[2%] w-[42%] site-float [animation-delay:-3s]" />
                    <x-phone-mockup :src="asset('brand/screens/home.jpg')" alt="" class="absolute left-[12%] top-[5%] w-[47%] z-10 site-float" />

                    {{-- Floating cards --}}
                    <div class="absolute z-20 left-0 top-[56%] rounded-2xl bg-paper/90 backdrop-blur-xl ring-1 ring-ink/5 shadow-[0_18px_40px_-14px_rgb(0_0_0/.35)] px-3.5 py-2.5 site-pop">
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

        {{-- Features --}}
        <section id="features" class="py-14 sm:py-28 scroll-mt-16">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <div class="text-center max-w-2xl mx-auto" data-reveal>
                    <p class="site-kicker">{{ __('site.features_kicker') }}</p>
                    <h2 class="mt-3 text-[clamp(1.8rem,4vw,2.8rem)] font-extrabold tracking-tight">{{ __('site.features_title') }}</h2>
                </div>
                <div class="mt-8 sm:mt-12 grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    @foreach ($features as $i => [$icon, $k])
                        <div class="group rounded-2xl sm:rounded-3xl p-4 sm:p-6 ring-1 ring-ink-10 bg-paper transition duration-300 hover:-translate-y-1 hover:shadow-[0_20px_50px_-20px_rgb(0_0_0/.25)] {{ $i === 1 ? 'bg-brand! ring-brand!' : '' }} {{ $i === 2 ? 'bg-ink! text-paper ring-ink!' : '' }}"
                             data-reveal style="--d: {{ $i * 60 }}ms">
                            <span class="grid place-items-center size-10 sm:size-12 rounded-xl sm:rounded-2xl transition group-hover:scale-110 group-hover:-rotate-6 {{ $i === 2 ? 'bg-brand text-ink' : 'bg-ink text-brand' }}">
                                <x-dynamic-component :component="'lucide-'.$icon" class="size-5 sm:size-6" />
                            </span>
                            <h3 class="mt-3 sm:mt-5 text-[15px] sm:text-lg font-bold leading-snug">{{ __('site.'.$k.'_t') }}</h3>
                            <p class="mt-1 sm:mt-2 text-xs sm:text-sm leading-relaxed {{ $i === 2 ? 'text-white/65' : 'text-ink-60' }}">{{ __('site.'.$k.'_d') }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        {{-- How it works --}}
        <section class="relative py-20 sm:py-24 bg-ink text-paper overflow-hidden">
            <div aria-hidden="true" class="absolute inset-0 opacity-[.07] bg-[radial-gradient(circle,#fff_1px,transparent_1.2px)] bg-[length:22px_22px]"></div>
            <div aria-hidden="true" class="absolute -top-32 left-1/2 -translate-x-1/2 size-[34rem] rounded-full bg-brand/15 blur-3xl"></div>
            <div class="relative mx-auto max-w-6xl px-4 sm:px-6">
                <div class="text-center max-w-2xl mx-auto" data-reveal>
                    <p class="site-kicker site-kicker-dark">{{ __('site.how_kicker') }}</p>
                    <h2 class="mt-4 text-[clamp(1.8rem,4vw,2.8rem)] font-extrabold tracking-tight">{{ __('site.how_title') }}</h2>
                </div>
                <ol class="relative mt-14 grid md:grid-cols-3 gap-8 md:gap-6">
                    <span aria-hidden="true" class="hidden md:block absolute top-8 left-[17%] right-[17%] border-t-2 border-dashed border-white/15"></span>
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
                        <a href="{{ $demoUrl }}" target="_blank" class="btn-primary"><x-lucide-external-link class="size-5" /> {{ __('site.demo_open') }}</a>
                        <a href="{{ rtrim($demoUrl, '/') }}/tv" target="_blank" class="btn-outline"><x-lucide-tv class="size-5" /> {{ __('site.demo_tv') }}</a>
                    </div>
                </div>
                {{-- TV in a frame --}}
                <div class="relative" data-reveal style="--d: 120ms">
                    <div aria-hidden="true" class="absolute inset-x-[8%] top-[12%] bottom-[18%] rounded-full bg-brand/50 blur-3xl"></div>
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
            <div aria-hidden="true" class="absolute -top-40 left-1/2 -translate-x-1/2 size-[40rem] rounded-full bg-brand/20 blur-3xl"></div>
            <div class="relative mx-auto max-w-6xl px-4 sm:px-6">
                <div class="text-center max-w-2xl mx-auto" data-reveal>
                    <p class="site-kicker site-kicker-dark">{{ __('site.pricing_kicker') }}</p>
                    <h2 class="mt-3 text-[clamp(1.8rem,4vw,2.8rem)] font-extrabold tracking-tight">{{ __('site.pricing_title') }}</h2>
                    <p class="mt-3 text-white/60">{{ __('site.pricing_sub') }}</p>
                </div>
                <div class="mt-12 grid md:grid-cols-3 gap-4 items-stretch">
                    @foreach ($plans as $i => $p)
                        <div class="relative rounded-3xl p-7 flex flex-col {{ ! empty($p['popular']) ? 'bg-brand text-ink md:-my-3 shadow-[0_30px_70px_-25px_rgb(255_211_0/.6)]' : 'bg-white/[.06] ring-1 ring-white/10' }}"
                             data-reveal style="--d: {{ $i * 90 }}ms">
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
                    @foreach ([1, 2, 3, 4, 5] as $n)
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
                        <a href="https://wa.me/{{ str_starts_with($wa, '880') ? $wa : '88'.$wa }}" target="_blank" class="mt-6 btn-dark"><x-lucide-message-circle class="size-5" /> WhatsApp</a>
                    @endif
                </div>
                <div class="rounded-[2rem] bg-paper p-5 sm:p-8 shadow-[0_30px_80px_-30px_rgb(0_0_0/.45)]" data-reveal style="--d: 100ms">
                    <livewire:site.order-form />
                </div>
            </div>
        </section>
    </main>

    {{-- Sticky "order" button: reach the order form from anywhere (hidden while the form is on screen) --}}
    <div x-data="{ show: true }"
         x-init="const io = new IntersectionObserver(([e]) => show = ! e.isIntersecting, { threshold: .15 }); io.observe(document.getElementById('order'))"
         x-show="show" x-transition.opacity.scale.90
         class="fixed bottom-[max(1rem,env(safe-area-inset-bottom))] left-1/2 -translate-x-1/2 z-40">
        <a href="#order" class="btn-primary h-14! px-7! text-base shadow-[0_15px_40px_-10px_rgb(0_0_0/.45)] ring-4 ring-paper/80 site-nudge">
            <x-lucide-shopping-bag class="size-5" /> {{ __('site.sticky_order') }}
        </a>
    </div>

    <footer class="bg-ink text-paper">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 py-12 flex flex-col md:flex-row gap-8 justify-between">
            <div>
                <x-site-logo dark />
                <p class="mt-4 text-sm text-white/50 max-w-xs">{{ __('site.footer_tag') }}</p>
            </div>
            <div class="text-sm space-y-2">
                <p class="font-bold">{{ __('site.footer_contact') }}</p>
                @if (setting('license.contact'))<p class="text-white/60 num">{{ setting('license.contact') }}</p>@endif
                @if (setting('site.email'))<p class="text-white/60">{{ setting('site.email') }}</p>@endif
                <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-white/40 hover:text-brand"><x-lucide-lock-keyhole class="size-3.5" /> {{ __('site.developer_login') }}</a>
            </div>
        </div>
        <p class="text-center text-xs text-white/30 pb-8">© {{ date('Y') }} {{ brand_name() }}</p>
    </footer>

    <script>
        // Reveal sections as they scroll into view.
        (() => {
            const els = document.querySelectorAll('[data-reveal]');
            if (!('IntersectionObserver' in window)) { els.forEach((e) => e.classList.add('is-in')); return; }
            const io = new IntersectionObserver((entries) => entries.forEach((e) => {
                if (e.isIntersecting) { e.target.classList.add('is-in'); io.unobserve(e.target); }
            }), { rootMargin: '0px 0px -8% 0px' });
            els.forEach((e) => io.observe(e));
        })();
    </script>
    @livewireScriptConfig
</body>
</html>
