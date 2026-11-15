@props(['big' => false])
{{-- Alpine-driven scoreboard. Must sit inside x-data="liveBoard(...)" --}}
<div {{ $attributes }}>
    <template x-if="data && data.live">
        <div class="space-y-4">
            <div class="flex items-center justify-between {{ $big ? 'text-xl' : 'text-sm' }}">
                <span class="inline-flex items-center gap-2 font-semibold">
                    <span class="relative flex size-2.5"><span class="absolute inset-0 rounded-full bg-brand animate-ping-slow"></span><span class="relative size-2.5 rounded-full bg-brand"></span></span>
                    <span x-text="data.live.tournament ? data.live.tournament + (data.live.stage ? ' · ' + data.live.stage : '') : '{{ __('match.live_title') }}'"></span>
                </span>
                <span class="opacity-60" x-text="'{{ __('match.game') }} ' + bn(data.live.current?.no ?? 1)"></span>
            </div>

            <template x-if="data.live.serve">
                <p class="text-center font-semibold {{ $big ? 'text-2xl' : 'text-sm' }}">
                    <span class="opacity-60">{{ __('match.serve') }}:</span>
                    <span x-text="data.live.teams[data.live.serve.team].players.find(p => p.id === data.live.serve.server)?.name"></span>
                    <span class="opacity-60" x-text="'· ' + data.live.serve.court_label"></span>
                </p>
            </template>
            <div class="grid grid-cols-2 gap-3">
                <template x-for="team in [1, 2]" :key="team">
                    <div class="relative rounded-3xl p-4 {{ $big ? 'sm:p-8' : '' }} transition-all duration-300 overflow-hidden"
                         :class="[team === 1 ? 'bg-brand text-ink' : 'bg-ink text-paper ring-1 ring-white/10', flash[team] ? 'scale-[1.03]' : '']">
                        <p class="font-semibold opacity-70 truncate {{ $big ? 'text-2xl' : 'text-sm' }}" x-text="data.live.teams[team].name"></p>
                        <p class="font-bold num leading-none my-2 transition-transform duration-300 {{ $big ? 'text-[9rem] sm:text-[12rem]' : 'text-7xl' }}"
                           :class="flash[team] && 'animate-pop'" x-text="bn(score(team))"></p>
                        <div class="flex gap-1.5 mb-3">
                            <template x-for="g in data.live.games.filter(g => g.winner)" :key="g.no">
                                <span class="size-2.5 rounded-full" :class="g.winner === team ? (team === 1 ? 'bg-ink' : 'bg-brand') : (team === 1 ? 'bg-ink/15' : 'bg-white/15')"></span>
                            </template>
                        </div>
                        <ul class="space-y-1.5">
                            <template x-for="p in data.live.teams[team].players" :key="p.id">
                                <li class="flex items-center justify-between gap-2 {{ $big ? 'text-2xl' : 'text-sm' }}">
                                    <span class="truncate font-medium flex items-center gap-1.5">
                                        <span x-text="p.name"></span>
                                        <template x-if="data.live.serve && data.live.serve.server === p.id">
                                            <span class="inline-grid place-items-center rounded-full animate-pop {{ $big ? 'size-9' : 'size-6' }}" :class="team === 1 ? 'bg-ink text-brand' : 'bg-brand text-ink'"><x-icon.shuttle class="{{ $big ? 'size-6' : 'size-4' }}" /></span>
                                        </template>
                                    </span>
                                    <span class="num font-bold rounded-full px-2 {{ $big ? 'text-xl' : 'text-xs' }}" :class="team === 1 ? 'bg-ink/10' : 'bg-white/10'" x-text="bn(p.points)"></span>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
            </div>

            <template x-if="data.live.games.length > 1 || (data.live.games[0] && data.live.games[0].winner)">
                <div class="flex flex-wrap gap-2 justify-center {{ $big ? 'text-xl' : 'text-xs' }}">
                    <template x-for="g in data.live.games" :key="g.no">
                        <span class="badge-muted" :class="!g.winner && 'ring-1 ring-ink'" x-text="'{{ __('match.game') }} ' + bn(g.no) + ': ' + bn(g.t1) + '–' + bn(g.t2)"></span>
                    </template>
                </div>
            </template>
            <template x-if="data.live.winner">
                <p class="flex items-center justify-center gap-2 font-bold animate-pop {{ $big ? 'text-3xl' : '' }}"><x-lucide-trophy class="size-[1.1em] text-brand" /><span x-text="data.live.teams[data.live.winner].name"></span></p>
            </template>
            <p class="text-center opacity-50 {{ $big ? 'text-base' : 'text-xs' }}" x-text="data.live.rules"></p>
        </div>
    </template>

    <template x-if="data && ! data.live">
        <div class="text-center py-10">
            <span class="mx-auto grid place-items-center size-20 rounded-full bg-brand mb-4 animate-pop"><x-icon.shuttle class="size-10 rotate-[20deg] animate-float" /></span>
            <p class="font-bold {{ $big ? 'text-4xl' : 'text-xl' }}">{{ __('match.no_live') }}</p>
            <template x-if="data.next">
                <div class="mt-6">
                    <p class="opacity-60 mb-2 {{ $big ? 'text-2xl' : 'text-sm' }}">{{ __('match.next_match') }}</p>
                    <p class="font-semibold {{ $big ? 'text-3xl' : '' }}">
                        <span x-text="data.next.teams[1].players.map(p => p.name).join(' & ') || data.next.teams[1].name"></span>
                        <span class="mx-2 opacity-50">{{ __('match.vs') }}</span>
                        <span x-text="data.next.teams[2].players.map(p => p.name).join(' & ') || data.next.teams[2].name"></span>
                    </p>
                </div>
            </template>
            <p class="mt-4 opacity-60 {{ $big ? 'text-xl' : 'text-sm' }}" x-text="'{{ __('match.waiting_list') }}: ' + bn(data.waiting)"></p>
        </div>
    </template>

    <template x-if="! data">
        <div class="space-y-3"><div class="skeleton h-6 w-40"></div><div class="grid grid-cols-2 gap-3"><div class="skeleton h-56"></div><div class="skeleton h-56"></div></div></div>
    </template>
</div>
