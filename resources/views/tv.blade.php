<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>@include('partials.head', ['title' => __('match.tv_mode')])</head>
<body class="tv bg-ink text-paper overflow-hidden select-none">
{{--
    Projector / TV / phone scoreboard. Every size is relative to the screen
    (vmin, and container units inside each team panel), so nothing spills out
    on a 4K TV, a laptop or a phone. Phones held upright stack the two teams.
--}}
<div x-data="tvBoard({ url: @js(asset('feed/court-'.$court->id.'.json')), labels: @js(['right' => __('match.court_right'), 'left' => __('match.court_left'), 'serviceOver' => __('match.service_over')]) })" class="tvx">

    {{-- Living background: drifting glow + floating shuttles --}}
    <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
        <div class="tv-glow tv-glow-a"></div>
        <div class="tv-glow tv-glow-b"></div>
        @foreach (range(1, 7) as $i)
            <span class="tv-float" style="--i: {{ $i }}; left: {{ ($i * 13) % 100 }}%"><x-icon.shuttle class="size-full" /></span>
        @endforeach
    </div>

    {{-- Header --}}
    <header class="tvx-head">
        <div class="tvx-head-left">
            {{-- Back: to where the viewer came from, else home (staff → console) --}}
            <a href="{{ auth()->user()?->can('score.edit') ? route('admin.console') : route('home') }}"
               @click="if (history.length > 1 && document.referrer.startsWith(location.origin)) { $event.preventDefault(); history.back(); }"
               class="tvx-icon" aria-label="{{ __('ui.back') }}"><x-lucide-arrow-left class="size-[55%]" /></a>
            <x-brand dark loop class="tvx-logo" />
        </div>
        <div class="tvx-head-right">
            <span class="tvx-court">{{ $court->name }}</span>
            <span class="tvx-clock num" x-text="clock"></span>
            <button @click="toggleSound()" class="tvx-icon" :title="sound ? 'Sound on' : 'Sound off'">
                <template x-if="sound"><x-lucide-volume-2 class="size-[55%] text-brand" /></template>
                <template x-if="! sound"><x-lucide-volume-x class="size-[55%] text-white/60" /></template>
            </button>
            <button x-show="canFullscreen" @click="fullscreen()" class="tvx-icon"><x-lucide-maximize class="size-[55%]" /></button>
        </div>
    </header>

    <main class="tvx-main">
        {{-- ── LIVE ─────────────────────────────────────────────────── --}}
        <template x-if="data && data.live">
            <div class="tvx-live">
                {{-- One status row: game, finished games, the big moment and the commentary --}}
                <div class="tvx-status">
                    <span class="tvx-chip tvx-chip-live"><span class="tvx-dot"></span><span x-text="(data.live.tournament ? data.live.tournament + ' · ' : '') + '{{ __('match.game') }} ' + bn(data.live.current?.no ?? 1)"></span></span>
                    <template x-for="g in data.live.games.filter(g => g.winner)" :key="g.no">
                        <span class="tvx-chip num" x-text="bn(g.t1) + '–' + bn(g.t2)"></span>
                    </template>
                    <template x-if="data.live.moments?.match_point">
                        <span class="tvx-chip tvx-chip-hot" x-text="'{{ __('match.tv_match_point') }} · ' + data.live.teams[data.live.moments.match_point].name"></span>
                    </template>
                    <template x-if="! data.live.moments?.match_point && data.live.moments?.game_point">
                        <span class="tvx-chip tvx-chip-white" x-text="'{{ __('match.tv_game_point') }} · ' + data.live.teams[data.live.moments.game_point].name"></span>
                    </template>
                    <template x-if="data.live.moments?.deuce">
                        <span class="tvx-chip tvx-chip-white">{{ __('match.tv_deuce') }}</span>
                    </template>
                    <template x-if="(data.live.moments?.streak?.count ?? 0) >= 3">
                        <span class="tvx-chip tvx-chip-ring"><x-lucide-flame class="size-[1.1em] shrink-0" /><span class="truncate" x-text="data.live.teams[data.live.moments.streak.team].name + ' – ' + bn(data.live.moments.streak.count) + ' {{ __('match.tv_in_a_row') }}'"></span></span>
                    </template>
                </div>
                <div class="tvx-say-row">
                    <template x-for="c in sayings().slice(-1)" :key="c.key">
                        <p class="tvx-say tv-say" x-text="c.text"></p>
                    </template>
                </div>

                <div class="tvx-board">
                    <template x-for="team in [1, 2]" :key="team">
                        <section class="tvx-panel" :class="hi(team) ? 'is-serving' : ''">
                            <div class="tvx-panel-in">
                                {{-- point burst --}}
                                <template x-for="k in [burst[team]]" :key="'b' + team + k">
                                    <span x-show="k > 0" class="tv-burst" :class="hi(team) ? 'bg-ink/15' : 'bg-brand/25'"></span>
                                </template>
                                <div class="tvx-team">
                                    <span class="tvx-team-name" x-text="data.live.teams[team].name"></span>
                                    <span class="tvx-games">
                                        <template x-for="g in data.live.games.filter(g => g.winner === team)" :key="g.no"><i></i></template>
                                    </span>
                                </div>
                                <div class="tvx-score-box">
                                    <template x-for="s in [score(team)]" :key="'s' + team + s">
                                        <p class="tvx-score num" x-text="bn(s)"></p>
                                    </template>
                                    <template x-for="p in plus.filter(p => p.team === team)" :key="p.id">
                                        <span class="tv-plus tvx-plus" :style="`left:${p.x}%`">+১</span>
                                    </template>
                                    <template x-if="ribbon && ribbon.team === team">
                                        <div :key="ribbon.key" class="tv-ribbon tvx-ribbon">
                                            <x-icon.shuttle class="size-[1.2em] shrink-0" />
                                            <span class="truncate" x-text="ribbon.name"></span>
                                            <template x-if="ribbon.streak >= 3"><span class="opacity-80 shrink-0 inline-flex items-center gap-[.2em]"><x-lucide-flame class="size-[1em]" /><span x-text="bn(ribbon.streak)"></span></span></template>
                                        </div>
                                    </template>
                                </div>
                                <ul class="tvx-players">
                                    <template x-for="(p, i) in players(team)" :key="p.id">
                                        <li class="tvx-player" :class="[isServer(p.id) ? 'is-server' : '', swapClass(team, i)]">
                                            <span class="tvx-avatar">
                                                <template x-if="p.avatar"><img :src="p.avatar" alt=""></template>
                                                <template x-if="! p.avatar"><span x-text="p.initials"></span></template>
                                            </span>
                                            <span class="tvx-pname">
                                                <span class="tvx-pname-main" x-text="p.name"></span>
                                                <span class="tvx-court-tag" x-show="courtOf(team, p.id)">
                                                    <template x-if="isServer(p.id)"><x-icon.shuttle class="tv-serve size-[1.15em] shrink-0" /></template>
                                                    <span class="truncate" x-text="courtLabel(team, p.id) + (isServer(p.id) && data.live.serve.hand_label ? ' · ' + data.live.serve.hand_label : '')"></span>
                                                </span>
                                            </span>
                                            <span class="tvx-points num" x-text="bn(p.points)"></span>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </section>
                    </template>

                    {{-- Shuttle flies to the side that won the rally --}}
                    <template x-if="fly">
                        <span :key="fly.key" class="tv-fly" :class="fly.to === 1 ? 'to-left' : 'to-right'"><x-icon.shuttle class="size-full" /></span>
                    </template>
                </div>
            </div>
        </template>

        {{-- ── IDLE: rotating panels ───────────────────────────────────── --}}
        <template x-if="data && ! data.live">
            <div class="tvx-idle">
                <div class="tvx-slide-wrap">
                    <template x-if="currentSlide === 'next'">
                        <div class="tv-slide tvx-card tvx-next" :key="'next' + data.next.id">
                            <p class="tvx-h">{{ __('match.next_match') }}</p>
                            <div class="tvx-next-grid">
                                <template x-for="team in [1, 2]" :key="team">
                                    <div class="tvx-next-team" :class="team === 2 ? 'is-right' : ''">
                                        <p class="tvx-muted" x-text="data.next.teams[team].name"></p>
                                        <template x-for="(p, i) in data.next.teams[team].players" :key="p.id">
                                            <p class="tvx-big tv-slide-in" :style="`animation-delay:${(team - 1) * 200 + i * 150}ms`" x-text="p.name"></p>
                                        </template>
                                    </div>
                                </template>
                                <span class="tvx-vs tv-vs">{{ __('match.vs') }}</span>
                            </div>
                        </div>
                    </template>
                    <template x-if="currentSlide === 'queue'">
                        <div class="tv-slide tvx-card">
                            <p class="tvx-h" x-text="'{{ __('match.waiting_list') }} · ' + bn(data.waiting)"></p>
                            <ol class="tvx-queue">
                                <template x-for="(p, i) in data.queue" :key="i">
                                    <li class="tv-slide-in" :style="`animation-delay:${i * 90}ms`">
                                        <span class="tvx-rank num" :class="i < 4 ? 'text-brand' : 'text-white/40'" x-text="bn(i + 1)"></span>
                                        <span class="tvx-avatar">
                                            <template x-if="p.avatar"><img :src="p.avatar" alt=""></template>
                                            <template x-if="! p.avatar"><span x-text="p.initials"></span></template>
                                        </span>
                                        <span class="truncate" x-text="p.name"></span>
                                    </li>
                                </template>
                            </ol>
                        </div>
                    </template>
                    <template x-if="currentSlide === 'leaderboard'">
                        <div class="tv-slide tvx-card">
                            <p class="tvx-h tvx-h-icon"><x-lucide-trophy class="size-[1.1em]" /> {{ __('match.leaderboard_title') }}</p>
                            <div class="tvx-board-list">
                                <template x-for="(r, i) in data.leaderboard" :key="i">
                                    <div class="tvx-lb tv-slide-in" :style="`animation-delay:${i * 120}ms`" :class="i === 0 ? 'is-first' : ''">
                                        <span class="absolute inset-y-0 left-0 bg-white/10 tv-bar" :style="`--w:${Math.min(100, r.rating / Math.max(...data.leaderboard.map(x => x.rating)) * 100)}%; animation-delay:${300 + i * 120}ms`" x-show="i > 0"></span>
                                        <span class="relative tvx-rank num" x-text="bn(r.rank)"></span>
                                        <span class="relative flex-1 truncate" x-text="r.name"></span>
                                        <span class="relative num font-bold" x-text="bn(r.rating.toFixed(2))"></span>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </template>
                    <template x-if="currentSlide === 'notices'">
                        <div class="tv-slide tvx-card">
                            <p class="tvx-h tvx-h-icon"><x-lucide-megaphone class="size-[1.1em]" /> {{ __('ui.notices') }}</p>
                            <ul class="tvx-notices">
                                <template x-for="(n, i) in data.notices" :key="i">
                                    <li class="tv-slide-in" :style="`animation-delay:${i * 150}ms`"><x-lucide-circle-dot class="size-[.9em] mt-[.25em] shrink-0 text-brand" /><span x-text="n"></span></li>
                                </template>
                            </ul>
                        </div>
                    </template>
                    <template x-if="currentSlide === 'empty'">
                        <div class="tv-slide tvx-card grid place-items-center text-center">
                            <div><x-logo-animated dark loop class="h-[12vmin]" /><p class="tvx-big mt-[3vmin]">{{ __('match.no_live') }}</p></div>
                        </div>
                    </template>
                </div>

                <aside class="tvx-aside">
                    <div class="tvx-qr-card">
                        <div class="tvx-qr tv-qr" x-html="qrSvg"></div>
                        <div>
                            <p class="tvx-qr-title">{{ __('match.tv_scan_join') }}</p>
                            <p class="tvx-qr-sub">{{ __('match.tv_scan_hint') }}</p>
                        </div>
                    </div>
                    <div class="tvx-card tvx-waiting">
                        <p class="tvx-muted">{{ __('match.waiting_list') }}</p>
                        <p class="tvx-waiting-n num" x-text="bn(data.waiting)"></p>
                    </div>
                </aside>
            </div>
        </template>

        <template x-if="! data">
            <div class="flex-1 grid place-items-center"><x-logo-animated dark loop class="h-[14vmin]" /></div>
        </template>
    </main>

    {{-- Ticker (the rules live here too, so nothing else needs a line of its own) --}}
    <footer class="tvx-ticker" x-show="data">
        <span class="tvx-ticker-label">{{ brand_name() }}</span>
        <div class="flex-1 overflow-hidden">
            <div class="tv-ticker whitespace-nowrap">
                <template x-for="i in 2">
                    <span class="inline-flex gap-[4vmin] pr-[4vmin]">
                        <template x-if="data?.live?.rules"><span class="tvx-tick"><x-lucide-ruler class="tvx-tick-i" /><span x-text="data.live.rules"></span></span></template>
                        <template x-for="(n, k) in (data?.notices || [])" :key="k"><span class="tvx-tick"><x-lucide-megaphone class="tvx-tick-i" /><span x-text="n"></span></span></template>
                        <template x-if="data?.leaderboard?.[0]"><span class="tvx-tick"><x-lucide-trophy class="tvx-tick-i" /><span x-text="data.leaderboard[0].name + ' – ' + bn(data.leaderboard[0].rating.toFixed(2))"></span></span></template>
                        <span class="tvx-tick"><x-lucide-list-ordered class="tvx-tick-i" /><span x-text="'{{ __('match.waiting_list') }}: ' + bn(data?.waiting)"></span></span>
                        <span class="tvx-tick"><x-lucide-qr-code class="tvx-tick-i" />{{ __('match.tv_scan_join') }} – {{ parse_url(url('/'), PHP_URL_HOST) }}</span>
                    </span>
                </template>
            </div>
        </div>
    </footer>

    {{-- Full-screen moments --}}
    <template x-if="overlay">
        <div :key="overlay.key" class="fixed inset-0 z-50 grid place-items-center tv-overlay p-[4vmin]">
            <div class="absolute inset-0 bg-ink/85 backdrop-blur-sm"></div>
            <template x-if="overlay.type === 'start'">
                <div class="relative w-full tvx-intro">
                    <template x-for="team in [1, 2]" :key="team">
                        <div :class="team === 1 ? 'tv-in-left is-left' : 'tv-in-right is-right'" class="tvx-intro-team">
                            <p class="tvx-intro-team-name" x-text="overlay.match.teams[team].name"></p>
                            <template x-for="p in overlay.match.teams[team].players" :key="p.id"><p class="tvx-intro-player" x-text="p.name"></p></template>
                        </div>
                    </template>
                    <span class="tvx-intro-vs tv-slam">{{ __('match.vs') }}</span>
                    <p class="tvx-intro-go tv-fade-late">{{ __('match.tv_lets_play') }}</p>
                </div>
            </template>
            <template x-if="overlay.type === 'game'">
                <div class="relative text-center max-w-full">
                    <p class="tvx-ov-sub tv-fade-late" x-text="overlay.final ? '{{ __('match.tv_match_won') }}' : '{{ __('match.game') }} ' + bn(overlay.game?.no ?? '')"></p>
                    <p class="tvx-ov-title tv-slam" x-text="overlay.name"></p>
                    <p class="tvx-ov-score num tv-fade-late" x-show="overlay.game" x-text="bn(overlay.game?.t1) + ' – ' + bn(overlay.game?.t2)"></p>
                </div>
            </template>
            <template x-if="overlay.type === 'match'">
                <div class="relative text-center max-w-full">
                    <div class="tv-trophy grid place-items-center mx-auto size-[min(26vw,24vh)] rounded-full bg-brand text-ink shadow-[0_0_80px_rgb(255_211_0/.5)]"><x-lucide-trophy class="size-[58%]" /></div>
                    <p class="tvx-ov-sub mt-[1vmin]">{{ __('match.winner') }}</p>
                    <p class="tvx-ov-title tv-slam" x-text="overlay.result.winner_name"></p>
                    <p class="tvx-ov-names tv-fade-late" x-text="overlay.result.players.join(' & ')"></p>
                    <div class="flex flex-wrap justify-center gap-[2vmin] mt-[3vmin] tv-fade-late">
                        <template x-for="g in overlay.result.games" :key="g.no"><span class="rounded-[2vmin] bg-white/10 px-[2.5vmin] py-[1vmin] tvx-ov-score num" x-text="bn(g.t1) + '–' + bn(g.t2)"></span></template>
                    </div>
                </div>
            </template>
        </div>
    </template>

    <div x-show="! online" x-cloak class="fixed bottom-[12vmin] right-[3vmin] z-40 flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-[clamp(13px,2.2vmin,20px)]"><x-lucide-wifi-off class="size-[1.2em]" /> {{ __('ui.offline_title') }}</div>
</div>
@livewireScriptConfig
</body>
</html>
