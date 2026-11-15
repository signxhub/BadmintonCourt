<div class="space-y-4" wire:poll.6s>
    <div class="animate-fade-up">
        <h1 class="text-3xl font-bold tracking-tight">{{ __('match.queue_title') }}</h1>
        <p class="text-ink-60 text-sm mt-1">{{ __('match.queue_subtitle') }}</p>
    </div>

    @if (setting('maintenance.enabled'))
        <div class="card-dark flex items-center gap-3 animate-fade-up">
            <x-lucide-construction class="size-6 text-brand shrink-0" />
            <div><p class="font-semibold">{{ __('ops.maintenance_on_banner') }}</p><p class="text-sm text-white/60">{{ setting('maintenance.message') }}</p></div>
        </div>
    @endif

    {{-- My status --}}
    @php $inNext = $next && $next->activePlayers->contains('user_id', $user->id); $inLive = $live && $live->activePlayers->contains('user_id', $user->id); @endphp
    <div class="relative overflow-hidden rounded-3xl p-6 animate-fade-up {{ $mine ? 'bg-brand' : 'bg-ink text-paper' }}">
        <div aria-hidden="true" class="absolute -right-8 -bottom-10 opacity-15"><x-icon.shuttle class="size-44 rotate-[20deg]" /></div>
        @if ($inLive)
            <p class="text-sm font-semibold opacity-70">{{ __('match.your_position') }}</p>
            <p class="text-2xl font-bold mt-1 flex items-center gap-2"><span class="relative flex size-3"><span class="absolute inset-0 rounded-full bg-ink animate-ping-slow"></span><span class="relative size-3 rounded-full bg-ink"></span></span>{{ __('match.you_are_playing') }}</p>
            <a href="{{ route('live') }}" wire:navigate class="btn-dark btn-sm mt-4"><x-lucide-radio class="size-4" /> {{ __('match.live_title') }}</a>
        @elseif ($inNext)
            <p class="text-sm font-semibold opacity-70">{{ __('match.next_match') }}</p>
            <p class="text-2xl font-bold mt-1">{{ __('match.you_are_next') }}</p>
        @elseif ($mine)
            <p class="text-sm font-semibold opacity-70">{{ __('match.your_position') }}</p>
            <p class="text-7xl font-bold num leading-none mt-2 animate-pop">{{ bn_digits($position) }}</p>
            <p class="mt-2 font-medium flex items-center gap-1.5"><x-lucide-clock class="size-4" /> {{ __('match.est_wait') }}: {{ __('match.minutes', ['n' => bn_digits($wait)]) }}</p>
            <button wire:click="leave" wire:confirm="{{ __('match.leave_queue') }}?" class="btn-dark btn-sm mt-4"><x-lucide-log-out class="size-4" /> {{ __('match.leave_queue') }}</button>
        @else
            <p class="text-white/60 text-sm">@if ($pass){{ __('match.day_pass_active') }}@elseif ((float) $fee <= 0){{ __('match.fee_free') }}@else{{ __('match.fee_per_match', ['fee' => taka($fee)]) }}@endif</p>
            <p class="text-2xl font-bold mt-1">{{ __('ui.not_in_queue') }}</p>
            <button wire:click="join" class="btn-primary mt-5 w-full sm:w-auto">
                <x-lucide-loader-circle wire:loading wire:target="join" class="size-5 animate-spin" />
                <x-lucide-plus wire:loading.remove wire:target="join" class="size-5" /> {{ __('match.join_queue') }}
            </button>
        @endif
    </div>

    {{-- Fee choice: per match, or the daily fee for the whole club day --}}
    @if ($pass)
        <div class="card-yellow flex items-center gap-3 animate-pop">
            <span class="grid place-items-center size-11 rounded-2xl bg-ink text-brand shrink-0"><x-lucide-calendar-check class="size-6" /></span>
            <div><p class="font-bold">{{ __('match.day_pass') }} · {{ taka($pass->amount) }}</p><p class="text-sm opacity-75">{{ __('match.day_pass_active') }}</p></div>
        </div>
    @elseif ($dayFee && (float) $fee > 0)
        <div class="card animate-fade-up">
            <p class="font-bold mb-3 flex items-center gap-2"><x-lucide-wallet class="size-5" /> {{ __('match.fee_choose') }}</p>
            <div class="grid grid-cols-2 gap-3">
                <div class="rounded-2xl ring-1 ring-ink-10 p-3">
                    <p class="text-xs font-semibold text-ink-60">{{ __('match.fee_option_match') }}</p>
                    <p class="text-2xl font-bold num">{{ taka($fee) }}</p>
                    <p class="text-xs text-ink-40 mt-1">{{ __('match.fee_option_match_help') }}</p>
                </div>
                <div class="rounded-2xl bg-ink text-paper p-3 flex flex-col">
                    <p class="text-xs font-semibold text-brand">{{ __('match.fee_option_day') }}</p>
                    <p class="text-2xl font-bold num">{{ taka($dayFee) }}</p>
                    <p class="text-xs text-white/60 mt-1 flex-1">{{ __('match.fee_option_day_help') }}</p>
                    @if ($day)
                        <button wire:click="buyDayPass" wire:confirm="{{ __('match.day_pass_confirm', ['fee' => taka($dayFee)]) }}" class="btn-primary btn-sm mt-3 w-full">
                            <x-lucide-loader-circle wire:loading wire:target="buyDayPass" class="size-4 animate-spin" /> {{ __('match.day_pass_buy') }}
                        </button>
                    @else
                        <p class="text-[11px] text-white/50 mt-3">{{ __('match.day_closed') }}</p>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- Next match --}}
    @if ($next)
        <div class="card animate-fade-up">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-bold flex items-center gap-2"><x-lucide-swords class="size-5" /> {{ __('match.next_match') }}</h2>
                <span class="badge-yellow">{{ $next->status->label() }}</span>
            </div>
            <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3">
                @foreach ([1, 2] as $t)
                    <div class="space-y-2 {{ $t === 2 ? 'order-3' : '' }}">
                        <p class="text-xs font-semibold text-ink-40">{{ $next->teamName($t) }}</p>
                        @foreach ($next->activePlayers->where('team', $t) as $p)
                            <a href="{{ route('players.show', $p->user_id) }}" wire:navigate class="flex items-center gap-2 {{ $p->user_id === $user->id ? 'font-bold' : '' }}">
                                <x-avatar :user="$p->user" size="size-8" /> <span class="truncate text-sm">{{ $p->user->name }}</span>
                            </a>
                        @endforeach
                    </div>
                    @if ($t === 1)<span class="order-2 grid place-items-center size-10 rounded-full bg-ink text-brand text-xs font-bold">{{ __('match.vs') }}</span>@endif
                @endforeach
            </div>
        </div>
    @endif

    {{-- Waiting list --}}
    <div class="card p-0! overflow-hidden animate-fade-up">
        <div class="flex items-center justify-between px-5 pt-5 pb-2">
            <h2 class="font-bold flex items-center gap-2"><x-lucide-list-ordered class="size-5" /> {{ __('match.waiting_list') }}</h2>
            <span class="badge-muted num">{{ bn_digits($entries->count()) }}</span>
        </div>
        <ol class="divide-y divide-ink-5 stagger">
            @forelse ($entries as $i => $e)
                <li wire:key="q-{{ $e->id }}" class="flex items-center gap-3 px-5 py-3 {{ $e->user_id === $user->id ? 'bg-brand-soft' : '' }}">
                    <span class="w-7 text-center font-bold num {{ $i < 4 ? 'text-ink' : 'text-ink-40' }}">{{ bn_digits($i + 1) }}</span>
                    <x-avatar :user="$e->user" size="size-9" />
                    <div class="flex-1 min-w-0">
                        <p class="font-medium truncate">{{ $e->user->name }}</p>
                        <p class="text-xs text-ink-40">{{ __('match.games_today', ['n' => bn_digits($e->games_today)]) }} · {{ ago($e->queued_at) }}</p>
                    </div>
                    @if ($i < 4)<span class="size-2 rounded-full bg-brand"></span>@endif
                </li>
            @empty
                <li><x-empty icon="users-round" :title="__('match.nobody_waiting')" /></li>
            @endforelse
        </ol>
    </div>
</div>
