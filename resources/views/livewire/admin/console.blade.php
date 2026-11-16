<div class="space-y-6" @if (! $live) wire:poll.8s @endif>
    <div class="flex flex-wrap items-end justify-between gap-3 animate-fade-up">
        <div>
            <h1 class="text-3xl lg:text-4xl font-bold tracking-tight">{{ __('match.console_title') }}</h1>
            <p class="text-ink-60">{{ __('match.console_subtitle') }}</p>
        </div>
        <div class="grid grid-cols-3 sm:flex gap-2 w-full sm:w-auto">
            <a href="{{ route('tv') }}" target="_blank" class="btn-outline btn-sm"><x-lucide-tv class="size-4" /> {{ __('match.tv_mode') }}</a>
            @can('match.start')
                <button wire:click="openManual" class="btn-primary btn-sm"><x-lucide-user-round-plus class="size-4" /> {{ __('match.manual_title') }}</button>
            @endcan
            <button wire:click="formNext" class="btn-dark btn-sm"><x-lucide-wand-sparkles class="size-4" /> {{ __('match.form_next') }}</button>
        </div>
    </div>

    @if (setting('maintenance.enabled'))
        <div class="card-dark flex items-center gap-3"><x-lucide-construction class="size-6 text-brand" /><p class="font-semibold">{{ __('match.maintenance_on') }}</p></div>
    @endif

    {{-- Club day: opened and closed by staff, so a night session past 12 is still one day --}}
    <div class="rounded-3xl p-4 flex flex-wrap items-center gap-x-4 gap-y-3 animate-fade-up {{ $day ? 'bg-brand-soft ring-1 ring-brand' : 'bg-ink-3 ring-1 ring-ink-10' }}">
        <span class="grid place-items-center size-11 rounded-2xl shrink-0 {{ $day ? 'bg-brand text-ink' : 'bg-paper text-ink-40' }}">
            @if ($day)<x-lucide-sun class="size-6 animate-spin-slow [animation-duration:12s]" />@else<x-lucide-moon class="size-6" />@endif
        </span>
        <div class="flex-1 min-w-[12rem]">
            <p class="font-bold">{{ __('match.day_title') }}
                @if ($dayFee)<span class="badge-black ml-1">{{ __('match.day_pass') }} {{ taka($dayFee) }}</span>@endif
                <span class="badge-muted ml-1">{{ __('ui.match_fee') }}: {{ (float) setting('club.match_fee') > 0 ? taka(setting('club.match_fee')) : __('ui.free') }}</span>
            </p>
            <p class="text-sm text-ink-60">
                @if ($day){{ __('match.day_open_since', ['time' => bn_digits($day->started_at->format('d/m h:i A'))]) }}
                    · {{ bn_digits($daySummary['matches']) }} {{ __('match.day_matches') }} · {{ bn_digits($daySummary['passes']) }} {{ __('match.day_passes') }}
                @else{{ __('match.day_closed_help') }}@endif
            </p>
        </div>
        @can('match.start')
            @if ($day)
                <button x-on:click="$dispatch('open-modal', 'end-day')" class="btn-dark btn-sm"><x-lucide-moon class="size-4" /> {{ __('match.day_end') }}</button>
            @else
                <button wire:click="startDay" class="btn-primary btn-sm"><x-lucide-sun class="size-4" /> {{ __('match.day_start') }}</button>
            @endif
        @endcan
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-5 gap-6">
        <div class="xl:col-span-3 space-y-6 min-w-0">
            {{-- LIVE scoring pad --}}
            @if ($live)
                @php $cur = $state->current(); $sideOut = $state->rules->isSideOut(); @endphp
                <div class="rounded-[2rem] bg-ink text-paper p-4 sm:p-6 shadow-2xl animate-fade-up" wire:key="live-{{ $live->id }}">
                    <div class="flex items-center justify-between mb-4">
                        <p class="font-semibold flex items-center gap-2">
                            <span class="relative flex size-2.5"><span class="absolute inset-0 rounded-full bg-brand animate-ping-slow"></span><span class="relative size-2.5 rounded-full bg-brand"></span></span>
                            {{ $live->tournament?->name ?? __('match.match_no', ['id' => bn_digits($live->id)]) }} · {{ __('match.game_no', ['no' => bn_digits($state->currentGame)]) }}
                        </p>
                        <div class="flex gap-1">
                            @foreach ($state->games as $g)
                                @if ($g['winner'])<span class="badge bg-white/10 text-paper num">{{ bn_digits($g['t1']) }}–{{ bn_digits($g['t2']) }}</span>@endif
                            @endforeach
                        </div>
                    </div>

                    {{-- Serve: who serves now / pick the first server of this game --}}
                    @php $names = $live->activePlayers->mapWithKeys(fn ($p) => [$p->user_id => $p->user->name]); @endphp
                    @if (! $state->isDecided() && ($state->serveNeedsSetup || $choosingServe))
                        <div class="rounded-3xl bg-white text-ink p-4 mb-4 animate-pop" wire:key="serve-setup-{{ $state->currentGame }}">
                            <p class="font-bold flex items-center gap-2"><x-icon.shuttle class="size-5" /> {{ $serveServer ? __('match.who_receives') : __('match.who_serves') }}
                                <span class="badge-muted ml-auto">{{ __('match.game_no', ['no' => bn_digits($state->currentGame)]) }}</span></p>
                            <p class="text-xs text-ink-60 mt-1">{{ __('match.serve_setup_help') }}@if ($state->currentGame > 1) · {{ __('match.serve_game_winner_hint') }}@endif</p>
                            @php $prevWinner = $state->games[$state->currentGame - 1]['winner'] ?? null; @endphp
                            <div class="grid grid-cols-2 gap-2 mt-3">
                                @if (! $serveServer)
                                    @foreach ($live->activePlayers->sortBy('team') as $p)
                                        <button wire:click="pickServer({{ $p->user_id }})"
                                                class="h-12 rounded-2xl px-3 text-sm font-semibold ring-1 transition active:scale-95 truncate {{ $prevWinner === $p->team ? 'bg-brand ring-brand' : 'ring-ink-10 hover:ring-ink' }}">
                                            {{ $p->user->name }} <span class="opacity-50">· {{ $live->teamName($p->team) }}</span>
                                        </button>
                                    @endforeach
                                @else
                                    @php $serverTeam = $live->activePlayers->firstWhere('user_id', $serveServer)?->team; @endphp
                                    @foreach ($live->activePlayers->where('team', '!=', $serverTeam) as $p)
                                        <button wire:click="setServe({{ $live->id }}, {{ $p->user_id }})" class="h-12 rounded-2xl px-3 text-sm font-semibold bg-ink text-paper transition active:scale-95 truncate">{{ $p->user->name }}</button>
                                    @endforeach
                                    <button wire:click="pickServer(0)" class="col-span-2 btn-ghost btn-sm"><x-lucide-arrow-left class="size-4" /> {{ $names[$serveServer] ?? '' }}</button>
                                @endif
                            </div>
                        </div>
                    @elseif ($state->server)
                        <div class="flex items-center gap-3 rounded-3xl bg-white/10 px-4 py-3 mb-4" wire:key="serve-{{ $state->server }}-{{ $state->totalPoints() }}">
                            <span class="grid place-items-center size-11 rounded-2xl bg-brand text-ink shrink-0 animate-pop"><x-icon.shuttle class="size-6" /></span>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs text-white/60">{{ __('match.serving_now') }} · {{ $live->teamName($state->servingTeam) }}</p>
                                <p class="text-lg font-bold truncate">{{ $names[$state->server] ?? '' }} <span class="text-brand text-sm font-semibold">{{ __('match.from_court', ['court' => __('match.court_'.$state->serverCourt)]) }}</span></p>
                                <p class="text-xs text-white/60 truncate">{{ __('match.receiving') }}: {{ $names[$state->receiver] ?? '' }}</p>
                            </div>
                            @if ($sideOut)
                                <span class="badge bg-brand text-ink shrink-0">{{ __($state->serviceOnly ? 'match.service_hand_only' : 'match.service_hand_'.$state->serviceHand) }}</span>
                            @endif
                            <button wire:click="changeServe" class="text-white/50 hover:text-brand shrink-0" title="{{ __('match.serve_change') }}"><x-lucide-pencil class="size-4" /></button>
                        </div>
                    @endif

                    {{-- Running commentary for the scorer --}}
                    @if ($narration)
                        <ol class="mb-4 rounded-3xl bg-white/5 px-4 py-3 space-y-1.5 text-sm" aria-label="{{ __('match.commentary') }}" wire:key="say-{{ $state->lastEventId }}-{{ $state->server }}">
                            @foreach ($narration as $i => $line)
                                @php $last = $i === count($narration) - 1; @endphp
                                <li class="flex items-center gap-2 {{ $last ? 'text-brand font-bold text-base animate-fade-up' : 'text-white/60' }}">
                                    <x-dynamic-component :component="'lucide-'.$line['icon']" class="size-4 shrink-0" />
                                    <span class="min-w-0">{{ $line['text'] }}</span>
                                </li>
                            @endforeach
                        </ol>
                    @endif

                    <div class="grid grid-cols-2 gap-3">
                        @foreach ([1, 2] as $t)
                            @php
                                // The serving side is shown in yellow; it moves with the serve.
                                $hi = ($state->servingTeam ?? 1) === $t;
                                $locked = $state->isDecided() || ($sideOut && $state->serveNeedsSetup);
                            @endphp
                            <div class="rounded-3xl p-3 sm:p-4 transition-colors duration-500 {{ $hi ? 'bg-brand text-ink' : 'bg-white/10' }}">
                                <div class="flex items-baseline justify-between px-1">
                                    <span class="font-semibold text-sm truncate">{{ $live->teamName($t) }} @if ($state->gamesWon[$t])<span class="opacity-60">({{ bn_digits($state->gamesWon[$t]) }})</span>@endif</span>
                                    <span class="text-6xl sm:text-7xl font-bold num leading-none">{{ bn_digits($cur[$t === 1 ? 't1' : 't2']) }}</span>
                                </div>
                                @php
                                    // Order by where they stand, as seen from the side of the court: team ক faces right
                                    // (their right court is at the bottom), team খ faces left (their right court is on top),
                                    // so server and receiver always appear diagonally opposite.
                                    $teamPlayers = $live->activePlayers->where('team', $t)->values();
                                    $pos = $state->positions[$t] ?? null;
                                    $courtOf = $pos ? [$pos['left'] => 'left', $pos['right'] => 'right'] : [];
                                    if ($pos && count($teamPlayers) > 1) {
                                        $teamPlayers = $teamPlayers->sortBy(fn ($p) => (($courtOf[$p->user_id] ?? 'left') === 'right') === ($t === 1) ? 1 : 0)->values();
                                    }
                                    $swapped = $pos && $state->lastSwap && $state->servingTeam === $t && count($teamPlayers) > 1;
                                @endphp
                                <div class="mt-3 space-y-2">
                                    @foreach ($teamPlayers as $i => $p)
                                        @php $court = count($teamPlayers) > 1 ? ($courtOf[$p->user_id] ?? null) : ($state->server ? $state->serverCourt : null); @endphp
                                        <button x-data data-plus1 wire:key="pad-{{ $p->user_id }}-{{ $state->totalPoints() }}"
                                                @click="$wire.point({{ $live->id }}, {{ $p->user_id }}, crypto.randomUUID()); $el.classList.remove('animate-pop'); void $el.offsetWidth; $el.classList.add('animate-pop')"
                                                {{-- Service-over scoring: only the player serving now can win the point --}}
                                                @disabled($locked || ($sideOut && $state->server && $state->server !== $p->user_id))
                                                class="pad-card relative w-full flex flex-wrap sm:flex-nowrap items-center gap-x-3 gap-y-1.5 rounded-2xl p-2.5 pr-3 text-left transition active:scale-95 disabled:opacity-40
                                                       {{ $hi ? 'bg-ink text-paper' : 'bg-paper text-ink' }}
                                                       {{ $state->server === $p->user_id ? ($hi ? 'ring-2 ring-paper' : 'ring-2 ring-brand') : '' }}
                                                       {{ $swapped ? ($i === 0 ? 'animate-swap-up' : 'animate-swap-down') : '' }}">
                                            <span class="relative shrink-0">
                                                <x-avatar :user="$p->user" size="size-11 sm:size-12" class="ring-0!" />
                                                @if ($state->server === $p->user_id)
                                                    <span class="absolute -bottom-1 -right-1 grid place-items-center size-6 rounded-full bg-brand text-ink ring-2 {{ $hi ? 'ring-ink' : 'ring-paper' }} animate-pop"><x-icon.shuttle class="size-3.5" /></span>
                                                @endif
                                            </span>
                                            <span class="order-2 basis-full sm:order-none sm:basis-0 sm:flex-1 min-w-0">
                                                <span class="block font-semibold leading-tight truncate">{{ $p->user->name }}</span>
                                                @if ($court)
                                                    <span class="mt-1 inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $hi ? 'bg-white/10 text-white/80' : 'bg-ink-5 text-ink-60' }}">
                                                        <x-lucide-map-pin class="size-3" /> {{ __('match.court_'.$court) }}
                                                    </span>
                                                @endif
                                            </span>
                                            <span class="order-1 sm:order-none ml-auto mr-3 sm:mr-2 text-3xl font-bold num leading-none {{ $hi ? 'text-brand' : 'text-ink' }}">{{ bn_digits($state->playerPoints[$p->user_id] ?? 0) }}</span>
                                            <span class="absolute top-1.5 right-1.5 grid place-items-center size-4 rounded-full {{ $hi ? 'bg-brand text-ink' : 'bg-ink text-brand' }}"><x-lucide-plus class="size-3" stroke-width="3" /></span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @if ($sideOut && $state->server && ! $state->isDecided())
                        {{-- Serving side lost the rally: no point, the service moves on --}}
                        <button x-data @click="$wire.serviceOver({{ $live->id }}, crypto.randomUUID()); navigator.vibrate?.(30)"
                                class="btn w-full mt-3 min-h-14! bg-paper text-ink hover:bg-white/90 text-lg">
                            <x-lucide-hand class="size-6" /> {{ __('match.service_over') }}
                            <span class="text-xs font-medium text-ink-60">· {{ __('match.service_over_hint') }}</span>
                        </button>
                    @endif
                    <p class="text-center text-xs text-white/50 mt-3">{{ $sideOut ? __('match.tap_scorer_side_out') : __('match.tap_scorer') }}</p>
                    @can('score.edit')
                        <p class="text-center text-xs text-white/50 mt-1">
                            {{ __('match.serve_mode_now', ['mode' => __('match.serve_mode_'.$state->rules->serveMode)]) }} ·
                            <button wire:click="serveMode({{ $live->id }}, '{{ $sideOut ? 'rally' : 'side_out' }}')" wire:confirm="{{ __('match.serve_mode_switch_confirm') }}" class="font-semibold text-brand underline underline-offset-2">{{ __('match.serve_mode_switch', ['mode' => __('match.serve_mode_'.($sideOut ? 'rally' : 'side_out'))]) }}</button>
                        </p>
                    @endcan

                    <div class="flex flex-wrap gap-2 mt-4">
                        <button wire:click="undo({{ $live->id }})" class="btn bg-white/10 text-paper hover:bg-white/20 flex-1"><x-lucide-undo-2 class="size-5" /> {{ __('match.undo') }}</button>
                        @if ($state->isDecided())
                            <button wire:click="complete({{ $live->id }})" class="btn-primary flex-[2] animate-pop"><x-lucide-flag class="size-5" /> {{ __('match.complete_match') }}</button>
                        @endif
                        @if (! $live->isTournament() && ! $live->isSingles())
                            @can('match.team_override')
                                <button wire:click="ask('teams', {{ $live->id }})" class="btn bg-white/10 text-paper hover:bg-white/20 btn-sm"><x-lucide-shuffle class="size-4" /> {{ __('match.override_teams') }}</button>
                            @endcan
                        @endif
                        @can('match.complete')
                            <button wire:click="ask('declare', {{ $live->id }})" class="btn bg-white/10 text-paper hover:bg-white/20 btn-sm"><x-lucide-gavel class="size-4" /> {{ __('match.declare_winner') }}</button>
                            <button wire:click="ask('abandon', {{ $live->id }})" class="btn bg-transparent text-white/60 hover:text-paper btn-sm"><x-lucide-circle-stop class="size-4" /> {{ __('match.abandon') }}</button>
                        @endcan
                        <a href="{{ route('matches.show', $live) }}" wire:navigate class="btn bg-transparent text-white/60 hover:text-paper btn-sm"><x-lucide-list class="size-4" /> {{ __('match.score_log') }}</a>
                    </div>
                    @if ($state->isDecided())<p class="text-center text-brand font-semibold mt-3">{{ __('match.match_point') }}</p>@endif
                </div>
            @else
                <div class="card animate-fade-up"><x-empty icon="radio" :title="__('match.no_live')" /></div>
            @endif

            {{-- Ready matches --}}
            <div class="space-y-3">
                <h2 class="font-bold text-lg flex items-center gap-2"><x-lucide-swords class="size-5" /> {{ __('match.next_match') }}</h2>
                @forelse ($pending as $m)
                    <div class="card animate-fade-up" wire:key="p-{{ $m->id }}">
                        <div class="flex items-center justify-between mb-3">
                            <p class="font-semibold">{{ $m->tournament ? $m->tournament->name.' · '.__('tournament.stage_'.$m->stage) : __('match.match_no', ['id' => bn_digits($m->id)]) }}
                                @if ($m->isSingles())<span class="badge-yellow ml-1">{{ __('match.singles') }}</span>@endif</p>
                            @if (! $m->isTournament() && isset($m->team_proposal['diff']))
                                <span class="badge-muted num">{{ __('match.balance_diff', ['d' => bn_digits(number_format($m->team_proposal['diff'], 2))]) }}</span>
                            @endif
                        </div>
                        <div class="grid grid-cols-2 gap-3">
                            @foreach ([1, 2] as $t)
                                <div class="rounded-2xl p-3 {{ $t === 1 ? 'bg-brand-soft' : 'bg-ink-3' }}">
                                    <p class="text-xs font-semibold text-ink-60 mb-2">{{ $m->teamName($t) }}</p>
                                    @foreach ($m->activePlayers->where('team', $t) as $p)
                                        <div class="flex items-center gap-2 py-1">
                                            <x-avatar :user="$p->user" size="size-7" />
                                            <span class="flex-1 truncate text-sm">{{ $p->user->name }}</span>
                                            @if (! $m->isTournament() && ! $m->isSingles())
                                                @can('queue.edit')
                                                    <button wire:click="ask('replace', {{ $m->id }}, {{ $p->user_id }})" class="text-ink-40 hover:text-ink" title="{{ __('match.mark_no_show') }}"><x-lucide-user-x class="size-4" /></button>
                                                @endcan
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                        <div class="flex flex-wrap gap-2 mt-4">
                            @can('match.start')
                                <button wire:click="start({{ $m->id }})" @disabled($live) class="btn-primary flex-1"><x-lucide-play class="size-5" /> {{ __('match.start_match') }}</button>
                            @endcan
                            @if (! $m->isTournament())
                                @can('match.team_override')
                                    @if (! $m->isSingles())<button wire:click="ask('teams', {{ $m->id }})" class="btn-outline"><x-lucide-shuffle class="size-4" /> {{ __('match.override_teams') }}</button>@endif
                                @endcan
                                @can('queue.edit')
                                    <button wire:click="ask('cancel', {{ $m->id }})" class="btn-ghost"><x-lucide-x class="size-4" /> {{ __('match.cancel_match') }}</button>
                                @endcan
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="card"><x-empty icon="swords" :title="__('match.no_next')" /></div>
                @endforelse
            </div>
        </div>

        {{-- Queue --}}
        <div class="xl:col-span-2 space-y-3 min-w-0">
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-lg flex items-center gap-2"><x-lucide-list-ordered class="size-5" /> {{ __('match.waiting_list') }}</h2>
                <span class="badge-black num">{{ bn_digits($entries->count()) }}</span>
            </div>
            @can('booking.manage')
                <div class="card p-3! space-y-2.5">
                    <div class="relative">
                        <x-lucide-user-plus class="absolute left-4 top-1/2 -translate-y-1/2 size-5 text-ink-40" />
                        <input wire:model.live.debounce.250ms="search" class="input pl-12" placeholder="{{ __('match.add_to_queue_search') }}">
                    </div>
                    {{-- Names right away (waiting/recent first); typing narrows them. Tap to add. --}}
                    <div class="flex flex-wrap gap-1.5 max-h-44 overflow-y-auto overscroll-contain">
                        @foreach ($candidates as $c)
                            <button type="button" wire:key="qc-{{ $c->id }}" wire:click="addToQueue({{ $c->id }})" class="chip pr-3!" title="{{ taka($c->walletBalance()) }}">
                                <x-avatar :user="$c" size="size-6" class="ring-0!" /> {{ $c->name }}
                                @if ($c->status->value === 'pending')<span class="badge-yellow py-0! text-[10px]!">{{ __('ui.status_pending') }}</span>@endif
                            </button>
                        @endforeach
                        @if ($candidates->isEmpty() && trim($search) !== '' && ! $this->newPhone($search))
                            <p class="text-sm text-ink-40 px-1">{{ __('ui.none_found') }}</p>
                        @endif
                    </div>
                    <button type="button" wire:click="askPhone('queue')" class="btn-outline btn-sm w-full {{ $this->newPhone($search) ? 'ring-brand! bg-brand-soft!' : '' }}">
                        <x-lucide-smartphone class="size-4" />
                        {{ $this->newPhone($search) ? __('ui.add_by_phone').': '.bn_digits($this->newPhone($search)) : __('ui.add_by_phone') }}
                    </button>
                </div>
            @endcan
            <div class="card p-0! overflow-hidden">
                <ol class="divide-y divide-ink-5">
                    @forelse ($entries as $i => $e)
                        <li wire:key="e-{{ $e->id }}" class="flex items-center gap-3 px-4 py-2.5">
                            <span class="w-6 text-center font-bold num {{ $i < 4 ? '' : 'text-ink-40' }}">{{ bn_digits($i + 1) }}</span>
                            <x-avatar :user="$e->user" size="size-8" />
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium truncate">{{ $e->user->name }}</p>
                                <p class="text-[11px] text-ink-40 num">{{ __('match.games_today', ['n' => bn_digits($e->games_today)]) }} · {{ taka($e->user->walletBalance()) }}
                                    @if (isset($passHolders[$e->user_id]))<span class="badge-yellow ml-1 py-0! text-[10px]!"><x-lucide-calendar-check class="size-3" /> {{ __('match.day_pass') }}</span>@endif</p>
                            </div>
                            @if ($day && $dayFee && ! isset($passHolders[$e->user_id]))
                                @can('payment.collect')
                                    <button wire:click="giveDayPass({{ $e->user_id }})" wire:confirm="{{ __('match.day_pass_confirm', ['fee' => taka($dayFee)]) }}" class="btn-icon size-8!" title="{{ __('match.day_pass_give') }}"><x-lucide-calendar-plus class="size-4" /></button>
                                @endcan
                            @endif
                            @can('queue.edit')
                                <button wire:click="ask('move', null, null, {{ $e->id }})" class="btn-icon size-8!" title="{{ __('match.move_front') }}"><x-lucide-arrow-up-down class="size-4" /></button>
                                <button wire:click="ask('remove', null, null, {{ $e->id }})" class="btn-icon size-8!" title="{{ __('match.remove') }}"><x-lucide-x class="size-4" /></button>
                            @endcan
                        </li>
                    @empty
                        <li><x-empty icon="users-round" :title="__('match.nobody_waiting')" /></li>
                    @endforelse
                </ol>
            </div>
        </div>
    </div>

    {{-- Reason sheets --}}
    @php $reasonField = '<input wire:model="reason" class="input" placeholder="'.e(__('ui.reason_placeholder')).'">'; @endphp
    @foreach (['abandon' => 'match.abandon', 'cancel' => 'match.cancel_match', 'remove' => 'match.remove'] as $name => $title)
        <x-modal :name="$name" :title="__($title)">
            <form wire:submit="do{{ ucfirst($name) }}" class="space-y-3">
                {!! $reasonField !!}
                @error('reason') <p class="field-error">{{ $message }}</p> @enderror
                <button class="btn-dark w-full">{{ __('ui.confirm') }}</button>
            </form>
        </x-modal>
    @endforeach
    <x-modal name="manual" :title="__('match.manual_title')" max-width="max-w-lg">
        <div class="space-y-4">
            <p class="text-sm text-ink-60">{{ __('match.manual_help') }}</p>

            {{-- Picked players --}}
            <div>
                <div class="flex items-center justify-between mb-2">
                    <p class="label mb-0!">{{ __('match.manual_pick', ['n' => bn_digits(count($manualIds))]) }}</p>
                    @if (count($manualIds) === 2)<span class="badge-yellow">{{ __('match.singles') }}</span>@elseif (count($manualIds) === 4)<span class="badge-black">{{ __('match.doubles') }}</span>@endif
                </div>
                <div class="grid grid-cols-2 gap-2">
                    @foreach ($manualPicked as $u)
                        @php $inA = in_array($u->id, $manualTeamA, true); @endphp
                        <div wire:key="mp-{{ $u->id }}" class="flex items-center gap-2 rounded-2xl px-2 py-2 ring-1 animate-pop {{ count($manualIds) === 4 && $inA ? 'bg-brand ring-brand' : 'ring-ink-10' }}">
                            <button type="button" @if (count($manualIds) === 4) wire:click="manualTeam({{ $u->id }})" @endif class="flex-1 min-w-0 flex items-center gap-2 text-left">
                                <x-avatar :user="$u" size="size-8" />
                                <span class="min-w-0"><span class="block text-sm font-semibold truncate">{{ $u->name }}</span>
                                    <span class="block text-[11px] text-ink-60 num">{{ taka($u->walletBalance()) }}@if (count($manualIds) === 4) · {{ $inA ? __('match.team_a') : __('match.team_b') }}@endif</span></span>
                            </button>
                            <button type="button" wire:click="manualToggle({{ $u->id }})" class="text-ink-40 hover:text-ink"><x-lucide-x class="size-4" /></button>
                        </div>
                    @endforeach
                </div>
                @if (count($manualIds) === 4)
                    <p class="text-xs text-ink-60 mt-2">{{ __('match.manual_teams') }}</p>
                @endif
            </div>

            @if (count($manualIds) < 4)
                <div>
                    <div class="relative">
                        <x-lucide-search class="absolute left-4 top-1/2 -translate-y-1/2 size-5 text-ink-40" />
                        <input wire:model.live.debounce.250ms="manualSearch" class="input pl-12" placeholder="{{ __('ui.search_placeholder') }}">
                    </div>
                    {{-- Every member as a chip before any search (waiting players first) --}}
                    <div class="mt-2 flex flex-wrap gap-1.5 max-h-56 overflow-y-auto overscroll-contain">
                        @foreach ($manualResults as $u)
                            <button type="button" wire:key="mr-{{ $u->id }}" wire:click="manualToggle({{ $u->id }})" class="chip pr-3!"><x-avatar :user="$u" size="size-6" class="ring-0!" /> {{ $u->name }}</button>
                        @endforeach
                    </div>
                    <button type="button" wire:click="askPhone('manual')" class="btn-outline btn-sm w-full mt-2 {{ $this->newPhone($manualSearch) ? 'ring-brand! bg-brand-soft!' : '' }}">
                        <x-lucide-smartphone class="size-4" />
                        {{ $this->newPhone($manualSearch) ? __('ui.add_by_phone').': '.bn_digits($this->newPhone($manualSearch)) : __('ui.add_by_phone') }}
                    </button>
                </div>
            @endif

            <div class="grid grid-cols-2 gap-2">
                <button wire:click="createManual(true)" @disabled(! in_array(count($manualIds), [2, 4])) class="btn-primary"><x-lucide-play class="size-5" /> {{ __('match.manual_start') }}</button>
                <button wire:click="createManual(false)" @disabled(! in_array(count($manualIds), [2, 4])) class="btn-outline">{{ __('match.manual_create') }}</button>
            </div>
        </div>
    </x-modal>

    <x-modal name="add-phone" :title="__('ui.add_by_phone')">
        <form wire:submit="addByPhone" class="space-y-3">
            <p class="text-sm text-ink-60">{{ __('ui.add_by_phone_help') }}</p>
            <div>
                <label class="label">{{ __('ui.phone') }}</label>
                <input type="tel" inputmode="numeric" maxlength="11" data-phone wire:model="guestPhone" class="input num" placeholder="{{ __('ui.phone_placeholder') }}">
                @error('guestPhone') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label">{{ __('ui.name_optional') }}</label>
                <input wire:model="guestName" class="input" autocomplete="off">
            </div>
            <button class="btn-primary w-full"><x-lucide-user-plus class="size-5" /> {{ $guestFor === 'manual' ? __('match.manual_add_player') : __('match.add_to_queue') }}</button>
        </form>
    </x-modal>

    <x-modal name="end-day" :title="__('match.day_end')">
        <div class="space-y-4">
            <p class="text-sm text-ink-60">{{ __('match.day_end_confirm') }}</p>
            @if ($daySummary)
                <div class="grid grid-cols-2 gap-2">
                    @foreach ([['swords', 'day_matches', bn_digits($daySummary['matches'])], ['users-round', 'day_players', bn_digits($daySummary['players'])], ['calendar-check', 'day_passes', bn_digits($daySummary['passes'])], ['banknote', 'day_income', taka(($daySummary['day_fees'] + $daySummary['match_fees']) / 100)]] as [$icon, $label, $value])
                        <div class="rounded-2xl bg-ink-3 p-3">
                            <p class="text-xs text-ink-60 flex items-center gap-1"><x-dynamic-component :component="'lucide-'.$icon" class="size-3.5" /> {{ __('match.'.$label) }}</p>
                            <p class="text-xl font-bold num">{{ $value }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
            <button wire:click="endDay" class="btn-dark w-full"><x-lucide-moon class="size-5" /> {{ __('match.day_end') }}</button>
        </div>
    </x-modal>

    <x-modal name="declare" :title="__('match.declare_winner')">
        <div class="space-y-3">
            <p class="text-sm text-ink-60">{{ __('match.declare_help') }}</p>
            <input wire:model="reason" class="input" placeholder="{{ __('match.reason_optional') }}">
            @error('reason') <p class="field-error">{{ $message }}</p> @enderror
            @if ($actionMatchModel)
                @php $leader = \App\Domain\Match\MatchService::scoreLeader(\App\Domain\Match\ScoreState::for($actionMatchModel)); @endphp
                <div class="grid grid-cols-2 gap-2">
                    @foreach ([1, 2] as $t)
                        <button wire:click="doDeclare({{ $t }})" class="{{ $t === 1 ? 'btn-primary' : 'btn-dark' }} relative py-3 flex-col">
                            @if ($leader === $t)<span class="absolute -top-2 right-2 badge bg-paper text-ink ring-1 ring-ink-10"><x-lucide-trending-up class="size-3" /> {{ __('match.leading') }}</span>@endif
                            <span class="flex items-center gap-1.5"><x-lucide-trophy class="size-4" /> {{ $actionMatchModel->teamName($t) }}</span>
                            <span class="text-xs font-medium opacity-75 truncate max-w-full">{{ $actionMatchModel->activePlayers->where('team', $t)->map(fn ($p) => $p->user->name)->implode(' & ') }}</span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>
    </x-modal>
    <x-modal name="move" :title="__('match.move_front')">
        <div class="space-y-3">
            {!! $reasonField !!}
            @error('reason') <p class="field-error">{{ $message }}</p> @enderror
            <div class="grid grid-cols-2 gap-2">
                <button wire:click="doMove('front')" class="btn-primary"><x-lucide-arrow-up class="size-4" /> {{ __('match.move_front') }}</button>
                <button wire:click="doMove('back')" class="btn-outline"><x-lucide-arrow-down class="size-4" /> {{ __('match.move_back') }}</button>
            </div>
        </div>
    </x-modal>
    <x-modal name="replace" :title="__('match.mark_no_show')">
        <div class="space-y-3">
            {!! $reasonField !!}
            @error('reason') <p class="field-error">{{ $message }}</p> @enderror
            <div class="grid grid-cols-2 gap-2">
                <button wire:click="doReplace('no_show')" class="btn-dark">{{ __('match.mark_no_show') }}</button>
                <button wire:click="doReplace('withdrawn')" class="btn-outline">{{ __('match.mark_withdrawn') }}</button>
            </div>
        </div>
    </x-modal>
    <x-modal name="teams" :title="__('match.override_teams')">
        <div class="space-y-3">
            <p class="text-sm text-ink-60 flex items-center gap-1.5"><x-lucide-move class="size-4 shrink-0" /> {{ __('match.drag_help') }}</p>
            @if ($actionMatchModel)
                <div x-data="teamDrag()" class="grid grid-cols-2 gap-3" wire:key="drag-{{ $actionMatchModel->id }}-{{ implode('-', $teamA) }}">
                    @foreach ([1, 2] as $t)
                        @php $members = $actionMatchModel->activePlayers->filter(fn ($p) => in_array($p->user_id, $teamA, true) === ($t === 1)); @endphp
                        <div class="rounded-3xl p-2.5 {{ $t === 1 ? 'bg-brand' : 'bg-ink text-paper' }}">
                            <p class="px-1.5 pb-2 text-xs font-bold uppercase tracking-wide opacity-70">{{ $t === 1 ? __('match.team_a') : __('match.team_b') }}</p>
                            <div data-team-list="{{ $t }}" class="space-y-2 min-h-28">
                                @foreach ($members as $p)
                                    <div data-player="{{ $p->user_id }}" class="flex items-center gap-2 rounded-2xl p-2 cursor-grab active:cursor-grabbing select-none touch-none {{ $t === 1 ? 'bg-paper text-ink' : 'bg-white/10' }}">
                                        <x-avatar :user="$p->user" size="size-9" class="ring-0! pointer-events-none" />
                                        <span class="flex-1 min-w-0 text-sm font-semibold truncate">{{ $p->user->name }}</span>
                                        <button type="button" wire:click="toggleTeamA({{ $p->user_id }})" class="shrink-0 opacity-50 hover:opacity-100" title="{{ __('match.team_'.($t === 1 ? 'b' : 'a')) }}"><x-lucide-arrow-left-right class="size-4" /></button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                @if (isset($actionMatchModel->team_proposal['team1']))
                    <p class="text-xs text-ink-60">{{ __('match.proposal') }}: {{ $actionMatchModel->activePlayers->whereIn('user_id', $actionMatchModel->team_proposal['team1'])->map(fn ($p) => $p->user->name)->implode(' & ') }}</p>
                @endif
            @endif
            {!! $reasonField !!}
            @error('reason') <p class="field-error">{{ $message }}</p> @enderror
            <button wire:click="doTeams" @disabled(count($teamA) !== 2) class="btn-dark w-full">{{ __('ui.save') }}</button>
        </div>
    </x-modal>
</div>
