<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>@include('partials.head', ['title' => __('match.tv_mode')])</head>
<body class="tv h-dvh bg-ink text-paper overflow-hidden select-none">
<div x-data="tvBoard({ url: @js(asset('feed/court-'.$court->id.'.json')), labels: @js(['right' => __('match.court_right'), 'left' => __('match.court_left'), 'serviceOver' => __('match.service_over')]) })" class="relative h-dvh flex flex-col p-[clamp(1rem,2.5vh,2.5rem)]">

    {{-- Living background: drifting glow + floating shuttles --}}
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="tv-glow tv-glow-a"></div>
        <div class="tv-glow tv-glow-b"></div>
        @foreach (range(1, 9) as $i)
            <span class="tv-float" style="--i: {{ $i }}; left: {{ ($i * 11) % 100 }}%"><x-icon.shuttle class="size-full" /></span>
        @endforeach
    </div>

    {{-- Header --}}
    <header class="relative z-10 shrink-0 flex items-center justify-between gap-6 mb-[clamp(.5rem,1.5vh,1.5rem)]">
        <x-brand size="lg" dark loop />
        <div class="flex items-center gap-4">
            <span class="hidden md:inline text-2xl font-semibold text-white/60">{{ $court->name }}</span>
            <span class="text-3xl font-bold num tabular-nums" x-text="clock"></span>
            <button @click="toggleSound()" class="grid place-items-center size-12 rounded-2xl bg-white/10 hover:bg-white/20 transition" :title="sound ? 'Sound on' : 'Sound off'">
                <template x-if="sound"><x-lucide-volume-2 class="size-6 text-brand" /></template>
                <template x-if="! sound"><x-lucide-volume-x class="size-6 text-white/60" /></template>
            </button>
            <button @click="fullscreen()" class="grid place-items-center size-12 rounded-2xl bg-white/10 hover:bg-white/20 transition"><x-lucide-maximize class="size-6" /></button>
        </div>
    </header>

    <main class="relative z-10 flex-1 min-h-0 flex flex-col">
        {{-- ── LIVE ─────────────────────────────────────────────────── --}}
        <template x-if="data && data.live">
            <div class="flex-1 min-h-0 flex flex-col">
                {{-- Moment banners --}}
                <div class="h-[clamp(2.5rem,6vh,4rem)] shrink-0 flex items-center justify-center gap-4 mb-1">
                    <template x-if="data.live.moments?.match_point">
                        <span class="tv-banner bg-brand text-ink" x-text="'{{ __('match.tv_match_point') }} · ' + data.live.teams[data.live.moments.match_point].name"></span>
                    </template>
                    <template x-if="! data.live.moments?.match_point && data.live.moments?.game_point">
                        <span class="tv-banner bg-paper text-ink" x-text="'{{ __('match.tv_game_point') }} · ' + data.live.teams[data.live.moments.game_point].name"></span>
                    </template>
                    <template x-if="data.live.moments?.deuce">
                        <span class="tv-banner bg-paper text-ink">{{ __('match.tv_deuce') }}</span>
                    </template>
                    <template x-if="(data.live.moments?.streak?.count ?? 0) >= 3">
                        <span class="tv-banner bg-white/10 text-brand ring-2 ring-brand" x-text="'🔥 ' + data.live.teams[data.live.moments.streak.team].name + ' – ' + bn(data.live.moments.streak.count) + ' {{ __('match.tv_in_a_row') }}'"></span>
                    </template>
                </div>

                <div class="shrink-0 flex items-center justify-center gap-3 text-2xl font-semibold text-white/70 mb-[clamp(.5rem,1.5vh,1rem)]">
                    <span class="relative flex size-3"><span class="absolute inset-0 rounded-full bg-brand animate-ping-slow"></span><span class="relative size-3 rounded-full bg-brand"></span></span>
                    <span x-text="(data.live.tournament ? data.live.tournament + (data.live.stage ? ' · ' + data.live.stage : '') + ' · ' : '') + '{{ __('match.game') }} ' + bn(data.live.current?.no ?? 1)"></span>
                    <template x-for="g in data.live.games.filter(g => g.winner)" :key="g.no">
                        <span class="rounded-full bg-white/10 px-3 py-0.5 text-xl num" x-text="bn(g.t1) + '–' + bn(g.t2)"></span>
                    </template>
                </div>

                {{-- Commentary: what just happened and who serves now --}}
                <div class="shrink-0 h-[clamp(2.25rem,5.5vh,3.25rem)] mb-[clamp(.4rem,1vh,.75rem)] flex items-center justify-center gap-4 overflow-hidden">
                    <template x-for="c in sayings()" :key="c.key">
                        <p class="tv-say truncate rounded-full px-5 py-1 font-bold"
                           :class="c.latest ? 'text-[clamp(1.25rem,3.2vh,2rem)] bg-white/10 text-brand' : 'hidden xl:block text-[clamp(1rem,2.4vh,1.4rem)] text-white/45'"
                           x-text="c.text"></p>
                    </template>
                </div>

                <div class="relative flex-1 min-h-0 grid grid-cols-2 gap-6">
                    <template x-for="team in [1, 2]" :key="team">
                        <section class="tv-team relative min-h-0 rounded-[2.5rem] p-[clamp(1rem,3vh,3rem)] flex flex-col overflow-hidden"
                                 :class="hi(team) ? 'bg-brand text-ink' : 'bg-white/[.06] text-paper ring-2 ring-white/10'" style="transition: background-color .6s, color .6s">
                            {{-- point burst --}}
                            <template x-for="k in [burst[team]]" :key="'b' + team + k">
                                <span x-show="k > 0" class="tv-burst" :class="hi(team) ? 'bg-ink/15' : 'bg-brand/25'"></span>
                            </template>
                            <div class="relative flex items-center justify-between">
                                <p class="text-3xl lg:text-4xl font-bold opacity-80 truncate" x-text="data.live.teams[team].name"></p>
                                <div class="flex gap-2">
                                    <template x-for="g in data.live.games.filter(g => g.winner === team)" :key="g.no">
                                        <span class="size-5 rounded-full" :class="hi(team) ? 'bg-ink' : 'bg-brand'"></span>
                                    </template>
                                </div>
                            </div>
                            <div class="relative flex-1 min-h-0 grid place-items-center">
                                <template x-for="s in [score(team)]" :key="'s' + team + s">
                                    <p class="tv-score font-bold num leading-none" x-text="bn(s)"></p>
                                </template>
                                <template x-for="p in plus.filter(p => p.team === team)" :key="p.id">
                                    <span class="tv-plus" :style="`left:${p.x}%`">+১</span>
                                </template>
                                {{-- Scorer ribbon, inside the scoring team's panel --}}
                                <template x-if="ribbon && ribbon.team === team">
                                    <div :key="ribbon.key" class="tv-ribbon" :class="hi(team) ? 'bg-ink text-brand' : 'bg-brand text-ink'">
                                        <x-icon.shuttle class="size-10" />
                                        <span x-text="ribbon.name"></span>
                                        <template x-if="ribbon.streak >= 3"><span class="text-2xl opacity-80" x-text="'🔥 ' + bn(ribbon.streak)"></span></template>
                                    </div>
                                </template>
                            </div>
                            <ul class="relative shrink-0 space-y-[clamp(.4rem,1vh,.75rem)]">
                                <template x-for="(p, i) in players(team)" :key="p.id">
                                    <li class="flex items-center gap-4 rounded-3xl px-4 py-[clamp(.4rem,1vh,.75rem)] transition-[background-color,transform] duration-500"
                                        :class="[isServer(p.id) ? (hi(team) ? 'bg-ink text-paper scale-[1.03]' : 'bg-brand text-ink scale-[1.03]') : (hi(team) ? 'bg-ink/10' : 'bg-white/10'), swapClass(team, i)]">
                                        <span class="relative grid place-items-center size-[clamp(2.75rem,6vh,3.5rem)] rounded-full font-bold text-xl shrink-0" :class="hi(team) ? 'bg-ink text-brand' : 'bg-brand text-ink'">
                                            <template x-if="p.avatar"><img :src="p.avatar" class="size-full rounded-full object-cover" alt=""></template>
                                            <template x-if="! p.avatar"><span x-text="p.initials"></span></template>
                                        </span>
                                        <span class="flex-1 min-w-0">
                                            <span class="block text-[clamp(1.25rem,3vh,1.875rem)] leading-tight font-semibold truncate" x-text="p.name"></span>
                                            <template x-if="courtOf(team, p.id)">
                                                <span class="block text-base font-semibold opacity-60" x-text="'📍 ' + courtLabel(team, p.id)"></span>
                                            </template>
                                        </span>
                                        <template x-if="isServer(p.id)">
                                            <span class="flex items-center gap-2 text-lg font-bold tv-serve"><x-icon.shuttle class="size-8" /><span x-show="data.live.serve.hand_label" x-text="data.live.serve.hand_label"></span></span>
                                        </template>
                                        <span class="text-2xl font-bold num rounded-2xl px-3 py-1" :class="hi(team) ? 'bg-ink/10' : 'bg-white/10'" x-text="bn(p.points)"></span>
                                    </li>
                                </template>
                            </ul>
                        </section>
                    </template>

                    {{-- VS medallion --}}
                    <span class="absolute left-1/2 top-1/2 -translate-x-1/2 -translate-y-1/2 grid place-items-center size-24 rounded-full bg-ink text-brand text-3xl font-bold ring-8 ring-ink shadow-2xl tv-vs">{{ __('match.vs') }}</span>

                    {{-- Shuttle flies to the side that won the rally --}}
                    <template x-if="fly">
                        <span :key="fly.key" class="tv-fly" :class="fly.to === 1 ? 'to-left' : 'to-right'"><x-icon.shuttle class="size-full" /></span>
                    </template>
                </div>


                <p class="shrink-0 text-center text-lg text-white/50 mt-[clamp(.4rem,1vh,1rem)] truncate" x-text="data.live.rules"></p>
            </div>
        </template>

        {{-- ── IDLE: rotating panels ───────────────────────────────────── --}}
        <template x-if="data && ! data.live">
            <div class="flex-1 min-h-0 grid grid-cols-3 gap-8 items-stretch">
                <div class="col-span-2 relative min-h-0 overflow-hidden rounded-[2.5rem]">
                    <template x-if="currentSlide === 'next'">
                        <div class="tv-slide h-full rounded-[2.5rem] bg-white/[.06] ring-2 ring-white/10 p-10 flex flex-col justify-center" :key="'next' + data.next.id">
                            <p class="text-3xl font-semibold text-brand mb-8">{{ __('match.next_match') }}</p>
                            <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-8">
                                <template x-for="team in [1, 2]" :key="team">
                                    <div :class="team === 2 ? 'order-3 text-right' : ''" class="space-y-4">
                                        <p class="text-2xl text-white/50" x-text="data.next.teams[team].name"></p>
                                        <template x-for="(p, i) in data.next.teams[team].players" :key="p.id">
                                            <p class="text-4xl font-bold tv-slide-in" :style="`animation-delay:${(team - 1) * 200 + i * 150}ms`" x-text="p.name"></p>
                                        </template>
                                    </div>
                                </template>
                                <span class="order-2 grid place-items-center size-28 rounded-full bg-brand text-ink text-4xl font-bold tv-vs">{{ __('match.vs') }}</span>
                            </div>
                        </div>
                    </template>
                    <template x-if="currentSlide === 'queue'">
                        <div class="tv-slide h-full rounded-[2.5rem] bg-white/[.06] ring-2 ring-white/10 p-10">
                            <p class="text-3xl font-semibold text-brand mb-6" x-text="'{{ __('match.waiting_list') }} · ' + bn(data.waiting)"></p>
                            <ol class="grid grid-cols-2 gap-4">
                                <template x-for="(p, i) in data.queue" :key="i">
                                    <li class="flex items-center gap-4 rounded-3xl bg-white/5 px-5 py-4 tv-slide-in" :style="`animation-delay:${i * 90}ms`">
                                        <span class="w-10 text-3xl font-bold num" :class="i < 4 ? 'text-brand' : 'text-white/40'" x-text="bn(i + 1)"></span>
                                        <span class="grid place-items-center size-12 rounded-full bg-brand text-ink font-bold overflow-hidden">
                                            <template x-if="p.avatar"><img :src="p.avatar" class="size-full object-cover" alt=""></template>
                                            <template x-if="! p.avatar"><span x-text="p.initials"></span></template>
                                        </span>
                                        <span class="text-2xl font-semibold truncate" x-text="p.name"></span>
                                    </li>
                                </template>
                            </ol>
                        </div>
                    </template>
                    <template x-if="currentSlide === 'leaderboard'">
                        <div class="tv-slide h-full rounded-[2.5rem] bg-white/[.06] ring-2 ring-white/10 p-10">
                            <p class="text-3xl font-semibold text-brand mb-6">🏆 {{ __('match.leaderboard_title') }}</p>
                            <div class="space-y-4">
                                <template x-for="(r, i) in data.leaderboard" :key="i">
                                    <div class="relative flex items-center gap-5 rounded-3xl px-5 py-4 overflow-hidden tv-slide-in" :style="`animation-delay:${i * 120}ms`" :class="i === 0 ? 'bg-brand text-ink' : 'bg-white/5'">
                                        <span class="absolute inset-y-0 left-0 bg-white/10 tv-bar" :style="`--w:${Math.min(100, r.rating / Math.max(...data.leaderboard.map(x => x.rating)) * 100)}%; animation-delay:${300 + i * 120}ms`" x-show="i > 0"></span>
                                        <span class="relative w-12 text-4xl font-bold num" x-text="bn(r.rank)"></span>
                                        <span class="relative flex-1 text-3xl font-semibold truncate" x-text="r.name"></span>
                                        <span class="relative text-3xl font-bold num" x-text="bn(r.rating.toFixed(2))"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                    <template x-if="currentSlide === 'notices'">
                        <div class="tv-slide h-full rounded-[2.5rem] bg-white/[.06] ring-2 ring-white/10 p-10">
                            <p class="text-3xl font-semibold text-brand mb-6">📣 {{ __('ui.notices') }}</p>
                            <ul class="space-y-5">
                                <template x-for="(n, i) in data.notices" :key="i">
                                    <li class="text-4xl font-semibold tv-slide-in flex gap-4" :style="`animation-delay:${i * 150}ms`"><span class="text-brand">●</span><span x-text="n"></span></li>
                                </template>
                            </ul>
                        </div>
                    </template>
                    <template x-if="currentSlide === 'empty'">
                        <div class="tv-slide h-full grid place-items-center text-center">
                            <div><x-logo-animated dark loop class="h-28" /><p class="text-4xl font-bold mt-8">{{ __('match.no_live') }}</p></div>
                        </div>
                    </template>
                </div>

                <aside class="min-h-0 flex flex-col gap-[clamp(1rem,3vh,2rem)]">
                    <div class="rounded-[2.5rem] bg-brand text-ink p-[clamp(1rem,3vh,2rem)] flex-1 min-h-0 flex flex-col items-center justify-center text-center">
                        <div class="bg-paper rounded-3xl p-3 w-full max-w-[min(16rem,32vh)] aspect-square tv-qr" x-html="qrSvg"></div>
                        <p class="text-3xl font-bold mt-6">{{ __('match.tv_scan_join') }}</p>
                        <p class="text-xl opacity-70 mt-1">{{ __('match.tv_scan_hint') }}</p>
                    </div>
                    <div class="shrink-0 rounded-[2.5rem] bg-white/[.06] ring-2 ring-white/10 p-[clamp(1rem,2.5vh,2rem)] text-center">
                        <p class="text-xl text-white/50">{{ __('match.waiting_list') }}</p>
                        <p class="text-[clamp(3rem,8vh,4.5rem)] leading-none font-bold num text-brand mt-2" x-text="bn(data.waiting)"></p>
                    </div>
                </aside>
            </div>
        </template>

        <template x-if="! data">
            <div class="flex-1 grid place-items-center"><x-logo-animated dark loop class="h-28" /></div>
        </template>
    </main>

    {{-- Ticker --}}
    <footer class="relative z-10 shrink-0 mt-[clamp(.5rem,2vh,1.5rem)] h-[clamp(2.75rem,6vh,3.5rem)] rounded-2xl bg-white/5 overflow-hidden flex items-center" x-show="data">
        <span class="shrink-0 h-full px-5 grid place-items-center bg-brand text-ink font-bold text-xl">{{ brand_name() }}</span>
        <div class="flex-1 overflow-hidden">
            <div class="tv-ticker text-2xl font-medium whitespace-nowrap">
                <template x-for="i in 2">
                    <span class="inline-flex gap-12 pr-12">
                        <template x-for="(n, k) in (data?.notices || [])" :key="k"><span x-text="'📣 ' + n"></span></template>
                        <template x-if="data?.leaderboard?.[0]"><span x-text="'🏆 ' + data.leaderboard[0].name + ' – ' + bn(data.leaderboard[0].rating.toFixed(2))"></span></template>
                        <span x-text="'🏸 {{ __('match.waiting_list') }}: ' + bn(data?.waiting)"></span>
                        <span>{{ __('match.tv_scan_join') }} → {{ parse_url(url('/'), PHP_URL_HOST) }}</span>
                    </span>
                </template>
            </div>
        </div>
    </footer>

    {{-- Full-screen moments --}}
    <template x-if="overlay">
        <div :key="overlay.key" class="fixed inset-0 z-50 grid place-items-center tv-overlay">
            <div class="absolute inset-0 bg-ink/85 backdrop-blur-sm"></div>
            <template x-if="overlay.type === 'start'">
                <div class="relative w-full grid grid-cols-[1fr_auto_1fr] items-center gap-10 px-16">
                    <template x-for="team in [1, 2]" :key="team">
                        <div :class="team === 1 ? 'tv-in-left text-right' : 'tv-in-right order-3'" class="space-y-4">
                            <p class="text-3xl text-brand font-semibold" x-text="overlay.match.teams[team].name"></p>
                            <template x-for="p in overlay.match.teams[team].players" :key="p.id"><p class="text-6xl font-bold" x-text="p.name"></p></template>
                        </div>
                    </template>
                    <span class="order-2 grid place-items-center size-40 rounded-full bg-brand text-ink text-6xl font-bold tv-slam">{{ __('match.vs') }}</span>
                    <p class="col-span-3 order-4 text-center text-4xl font-bold text-white/80 tv-fade-late">{{ __('match.tv_lets_play') }}</p>
                </div>
            </template>
            <template x-if="overlay.type === 'game'">
                <div class="relative text-center">
                    <p class="text-4xl font-semibold text-white/70 tv-fade-late" x-text="overlay.final ? '{{ __('match.tv_match_won') }}' : '{{ __('match.game') }} ' + bn(overlay.game?.no ?? '')"></p>
                    <p class="text-[9rem] leading-none font-bold text-brand tv-slam mt-4" x-text="overlay.name"></p>
                    <p class="text-5xl font-bold num mt-6 tv-fade-late" x-show="overlay.game" x-text="bn(overlay.game?.t1) + ' – ' + bn(overlay.game?.t2)"></p>
                </div>
            </template>
            <template x-if="overlay.type === 'match'">
                <div class="relative text-center">
                    <div class="text-[8rem] tv-trophy">🏆</div>
                    <p class="text-4xl font-semibold text-white/70 mt-2">{{ __('match.winner') }}</p>
                    <p class="text-[8rem] leading-none font-bold text-brand tv-slam mt-2" x-text="overlay.result.winner_name"></p>
                    <p class="text-5xl font-bold mt-6 tv-fade-late" x-text="overlay.result.players.join(' & ')"></p>
                    <div class="flex justify-center gap-4 mt-6 tv-fade-late">
                        <template x-for="g in overlay.result.games" :key="g.no"><span class="rounded-2xl bg-white/10 px-5 py-2 text-4xl font-bold num" x-text="bn(g.t1) + '–' + bn(g.t2)"></span></template>
                    </div>
                </div>
            </template>
        </div>
    </template>

    <div x-show="! online" x-cloak class="fixed bottom-24 right-8 z-40 flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-lg"><x-lucide-wifi-off class="size-5" /> {{ __('ui.offline_title') }}</div>
</div>
@livewireScriptConfig
</body>
</html>
