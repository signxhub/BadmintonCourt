<div class="space-y-4">
    <div class="flex items-start justify-between gap-3 animate-fade-up">
        <div>
            <p class="text-sm text-ink-60">{{ $match->tournament?->name ?? __('match.history_title') }}@if ($match->stage) · {{ __('tournament.stage_'.$match->stage) }}@endif</p>
            <h1 class="text-3xl font-bold tracking-tight">{{ __('match.match_no', ['id' => bn_digits($match->id)]) }}</h1>
            <p class="text-xs text-ink-40 mt-1">{{ $match->started_at ? bn_digits($match->started_at->format('d/m/Y h:i A')) : '' }}@if ($match->started_at && $match->ended_at) · {{ __('match.duration') }} {{ __('match.minutes', ['n' => bn_digits((int) $match->started_at->diffInMinutes($match->ended_at))]) }}@endif</p>
        </div>
        <div class="flex flex-col items-end gap-1">
            <span class="{{ $match->status === \App\Enums\MatchStatus::Completed ? 'badge-black' : 'badge-yellow' }}">{{ $match->status->label() }}</span>
            @if (str_starts_with((string) $match->end_reason, 'manual:'))
                <span class="badge-yellow" title="{{ trim(substr($match->end_reason, 7)) }}"><x-lucide-gavel class="size-3" /> {{ __('match.decided_by_manager') }}</span>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-2 gap-3 animate-fade-up">
        @foreach ([1, 2] as $t)
            @php $won = ($match->winner_team ?? $state->winner) === $t; @endphp
            <div class="rounded-3xl p-4 {{ $won ? 'bg-brand' : 'bg-ink-3 ring-1 ring-ink-10' }}">
                <div class="flex items-center justify-between">
                    <p class="font-semibold text-sm truncate">{{ $match->teamName($t) }}</p>
                    @if ($won)<x-lucide-trophy class="size-5" />@endif
                </div>
                <p class="text-5xl font-bold num my-2">{{ bn_digits($state->gamesWon[$t]) }}</p>
                @foreach ($match->activePlayers->where('team', $t) as $p)
                    <a href="{{ route('players.show', $p->user_id) }}" wire:navigate class="flex items-center gap-2 py-1">
                        <x-avatar :user="$p->user" size="size-7" />
                        <span class="flex-1 truncate text-sm">{{ $p->user->name }}</span>
                        <span class="text-xs font-bold num">{{ bn_digits($state->playerPoints[$p->user_id] ?? 0) }}</span>
                        @if (isset($stats[$p->user_id]))<span class="text-[11px] num text-ink-60">MR {{ bn_digits(number_format($stats[$p->user_id]->match_rating, 2)) }}</span>@endif
                    </a>
                @endforeach
            </div>
        @endforeach
    </div>

    @if ($state->games)
        <div class="card animate-fade-up">
            <div class="grid grid-cols-[auto_1fr_1fr] gap-x-4 gap-y-2 text-sm">
                <span></span><span class="font-semibold text-ink-60 truncate">{{ $match->teamName(1) }}</span><span class="font-semibold text-ink-60 truncate">{{ $match->teamName(2) }}</span>
                @foreach ($state->games as $g)
                    <span class="text-ink-60">{{ __('match.game_no', ['no' => bn_digits($g['no'])]) }}</span>
                    <span class="font-bold num {{ $g['winner'] === 1 ? '' : 'text-ink-40' }}">{{ bn_digits($g['t1']) }}</span>
                    <span class="font-bold num {{ $g['winner'] === 2 ? '' : 'text-ink-40' }}">{{ bn_digits($g['t2']) }}</span>
                @endforeach
            </div>
            <p class="text-xs text-ink-40 mt-3">{{ \App\Domain\Match\Rules::fromArray($match->rules_snapshot)->summary() }} · {{ __('match.fee') }} {{ taka($match->fee_snapshot) }}</p>
        </div>
    @endif

    @if ($events->isNotEmpty())
        <div class="card p-0! overflow-hidden animate-fade-up" x-data="{ open: false }">
            <button class="w-full flex items-center justify-between px-5 py-4 font-bold" @click="open = ! open">
                <span class="flex items-center gap-2"><x-lucide-list class="size-5" /> {{ __('match.score_log') }} <span class="badge-muted num">{{ bn_digits($events->where('type', 'point')->count()) }}</span></span>
                <x-lucide-chevron-down class="size-5 transition-transform" ::class="open && 'rotate-180'" />
            </button>
            <ol x-show="open" x-collapse class="divide-y divide-ink-5 max-h-[28rem] overflow-y-auto">
                @foreach ($events as $e)
                    @php $isRev = isset($reversed[$e->id]); @endphp
                    <li class="flex items-center gap-3 px-5 py-2.5 text-sm {{ $isRev ? 'opacity-40 line-through' : '' }}">
                        <span class="w-8 text-xs text-ink-40 num">#{{ bn_digits($e->sequence) }}</span>
                        @if ($e->type === 'serve_over')
                            <x-lucide-hand class="size-4" /><span class="flex-1">{{ __('match.service_over_log') }} · {{ $e->player?->name }} <span class="text-ink-40">· G{{ bn_digits($e->game_no) }}</span></span>
                        @elseif ($e->type === 'reversal')
                            <x-lucide-undo-2 class="size-4" /><span class="flex-1">{{ $e->is_correction ? __('match.correction') : __('match.undo') }} · {{ $e->player?->name }} <span class="text-ink-40">{{ $e->reason }}</span></span>
                        @else
                            <span class="size-2.5 rounded-full {{ $e->team === 1 ? 'bg-brand ring-1 ring-ink' : 'bg-ink' }}"></span>
                            <span class="flex-1">{{ $e->player?->name }} <span class="text-ink-40">· G{{ bn_digits($e->game_no) }}</span>@if ($e->is_correction) <span class="badge-yellow">{{ __('match.correction') }}</span>@endif</span>
                            @if ($canCorrect && ! $isRev)
                                <button wire:click="startCorrection({{ $e->id }})" class="btn-ghost btn-sm"><x-lucide-pencil class="size-3.5" /> {{ __('match.correct') }}</button>
                            @endif
                        @endif
                        <span class="text-[11px] text-ink-40">{{ $e->created_at->format('h:i:s') }}</span>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif
    <p class="text-xs text-ink-40 flex gap-1.5"><x-lucide-info class="size-4 shrink-0" /> {{ __('match.contribution_note') }}</p>

    @if ($canCorrect)
        <x-modal name="correct" :title="__('match.correct_point')">
            <form wire:submit="saveCorrection" class="space-y-4">
                <p class="label">{{ __('match.credit_to') }}</p>
                <div class="grid grid-cols-2 gap-2">
                    @foreach ($match->activePlayers as $p)
                        <button type="button" wire:click="$set('newPlayer', {{ $p->user_id }})"
                                class="h-12 rounded-2xl text-sm font-semibold ring-1 transition truncate px-2 {{ $newPlayer === $p->user_id ? 'bg-ink text-paper ring-ink' : 'ring-ink-10' }}">
                            {{ $p->user->name }} <span class="opacity-60">({{ $match->teamName($p->team) }})</span>
                        </button>
                    @endforeach
                </div>
                @error('newPlayer') <p class="field-error">{{ $message }}</p> @enderror
                <input wire:model="reason" class="input" placeholder="{{ __('ui.reason_placeholder') }}">
                @error('reason') <p class="field-error">{{ $message }}</p> @enderror
                <button class="btn-dark w-full">{{ __('ui.save') }}</button>
            </form>
        </x-modal>
    @endif
</div>
