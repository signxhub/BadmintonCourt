<div class="space-y-4">
    <div class="{{ $t->status->value === 'ongoing' ? 'card-dark' : 'card-yellow' }} relative overflow-hidden animate-fade-up">
        <x-lucide-trophy aria-hidden="true" class="absolute -right-6 -bottom-6 size-36 opacity-10" />
        <span class="badge {{ $t->status->value === 'ongoing' ? 'bg-brand text-ink' : 'bg-ink text-paper' }}">{{ $t->status->label() }}</span>
        <h1 class="text-3xl font-bold mt-2">{{ $t->name }}</h1>
        <p class="text-sm opacity-70 mt-1">{{ __('tournament.format_'.$t->format) }} · {{ __('tournament.entry_fee') }}: {{ $t->fee_mode === 'free' ? __('match.free') : taka($t->entry_fee) }}</p>
        @if ($t->description)<p class="mt-3 text-sm opacity-90 whitespace-pre-line">{{ $t->description }}</p>@endif
        @if ($t->champion)
            <div class="mt-4 flex flex-wrap gap-2">
                <span class="badge bg-paper text-ink py-1.5! px-3!"><x-lucide-crown class="size-4" /> {{ __('tournament.champion') }}: {{ $t->champion->name }}</span>
                @if ($t->runnerUp)<span class="badge bg-paper/60 text-ink py-1.5! px-3!"><x-lucide-medal class="size-4" /> {{ __('tournament.runner_up') }}: {{ $t->runnerUp->name }}</span>@endif
            </div>
        @endif
    </div>

    {{-- My registration --}}
    @if ($myTeam)
        <div class="card flex items-center gap-3 animate-fade-up">
            <x-lucide-users-round class="size-6 shrink-0" />
            <div class="flex-1 min-w-0">
                <p class="text-xs text-ink-60">{{ __('tournament.my_team') }}</p>
                <p class="font-bold truncate">{{ $myTeam->name }}</p>
                <p class="text-xs text-ink-60">{{ $myTeam->captain->name }} & {{ $myTeam->partner->name }}</p>
            </div>
            @if ($myTeam->status === 'pending' && $myTeam->partner_id === auth()->id())
                <button wire:click="confirm({{ $myTeam->id }})" class="btn-primary btn-sm">{{ __('tournament.confirm_partner') }}</button>
                <button wire:click="decline({{ $myTeam->id }})" class="btn-ghost btn-sm">{{ __('tournament.decline') }}</button>
            @else
                <span class="{{ $myTeam->status === 'confirmed' ? 'badge-yellow' : 'badge-outline' }}">{{ __('tournament.team_status_'.$myTeam->status) }}</span>
            @endif
        </div>
    @elseif ($t->registrationOpen())
        <button x-data @click="$dispatch('open-modal', 'register')" class="btn-dark w-full animate-fade-up"><x-lucide-user-plus class="size-5" /> {{ __('tournament.register_team') }}</button>
    @endif

    <div class="flex gap-2 overflow-x-auto">
        @foreach (['fixtures' => 'fixtures', 'standings' => 'standings', 'teams' => 'teams'] as $k => $l)
            @continue($k === 'standings' && $t->format === 'knockout')
            <button wire:click="$set('tab', '{{ $k }}')" class="chip shrink-0 {{ $tab === $k ? 'chip-active' : '' }}">{{ __('tournament.'.$l) }}</button>
        @endforeach
    </div>

    <div wire:key="ttab-{{ $tab }}" class="animate-tab space-y-4">
    @if ($tab === 'fixtures')
        <div class="space-y-4">
            @forelse ($matches->groupBy(fn ($m) => $m->stage.'|'.$m->group_label) as $key => $list)
                @php [$stage, $grp] = explode('|', $key); @endphp
                <div class="animate-fade-up">
                    <p class="text-xs font-bold uppercase tracking-wider text-ink-40 mb-2">{{ __('tournament.stage_'.$stage) }}@if ($grp) · {{ __('tournament.group', ['g' => $grp]) }}@endif</p>
                    <div class="card p-0! divide-y divide-ink-5">
                        @foreach ($list as $m)
                            @continue($m->end_reason === 'bye' && ! $m->winner_team)
                            <a href="{{ route('matches.show', $m) }}" wire:navigate class="flex items-center gap-3 px-4 py-3 hover:bg-ink-3 transition">
                                <div class="flex-1 min-w-0 space-y-1">
                                    @foreach ([1, 2] as $side)
                                        @php $team = $side === 1 ? $m->team1 : $m->team2; @endphp
                                        <div class="flex items-center justify-between gap-2 {{ $m->winner_team === $side ? 'font-bold' : ($m->winner_team ? 'text-ink-40' : '') }}">
                                            <span class="truncate text-sm">{{ $team?->name ?? __('match.tbd') }}</span>
                                            <span class="num text-sm">{{ $m->games->map(fn ($g) => bn_digits($side === 1 ? $g->team1_score : $g->team2_score))->implode(' ') }}</span>
                                        </div>
                                    @endforeach
                                </div>
                                <span class="text-[11px] {{ $m->status->value === 'in_progress' ? 'badge-yellow' : 'badge-muted' }}">{{ str_starts_with((string) $m->end_reason, 'walkover') ? __('tournament.walkover') : ($m->end_reason === 'bye' ? 'Bye' : $m->status->label()) }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="card"><x-empty icon="calendar" :title="__('ui.coming_soon')" /></div>
            @endforelse
        </div>
    @elseif ($tab === 'standings')
        @foreach ($standings as $g => $rows)
            <div class="card p-0! overflow-x-auto animate-fade-up">
                @if ($g)<p class="px-4 pt-4 font-bold">{{ __('tournament.group', ['g' => $g]) }}</p>@endif
                <table class="w-full text-sm">
                    <thead class="text-ink-40 text-xs"><tr class="text-left">
                        <th class="px-4 py-2">#</th><th class="py-2">{{ __('tournament.team_name') }}</th>
                        @foreach (['p', 'w', 'l', 'gd', 'pd', 'pts'] as $c)<th class="py-2 px-2 text-center">{{ __('tournament.col_'.$c) }}</th>@endforeach
                    </tr></thead>
                    <tbody class="divide-y divide-ink-5">
                        @foreach ($rows as $i => $r)
                            <tr class="{{ $i < $t->advance_per_group && $g ? 'bg-brand-soft' : '' }}">
                                <td class="px-4 py-2.5 font-bold num">{{ bn_digits($i + 1) }}</td>
                                <td class="py-2.5 font-medium">{{ $r['team']->name }}</td>
                                @foreach ([$r['p'], $r['w'], $r['l'], $r['gf'] - $r['ga'], $r['pf'] - $r['pa'], $r['pts']] as $v)
                                    <td class="py-2.5 px-2 text-center num {{ $loop->last ? 'font-bold' : '' }}">{{ bn_digits($v) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    @else
        <div class="card p-0! divide-y divide-ink-5 animate-fade-up">
            @foreach ($t->teams->whereIn('status', ['confirmed', 'pending']) as $team)
                <div class="flex items-center gap-3 px-4 py-3">
                    <div class="flex -space-x-2"><x-avatar :user="$team->captain" size="size-9" /><x-avatar :user="$team->partner" size="size-9" /></div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold truncate">{{ $team->name }}@if ($team->group_label) <span class="badge-muted">{{ $team->group_label }}</span>@endif</p>
                        <p class="text-xs text-ink-60 truncate">{{ $team->captain->name }} & {{ $team->partner->name }}</p>
                    </div>
                    <span class="{{ $team->status === 'confirmed' ? 'badge-yellow' : 'badge-outline' }}">{{ __('tournament.team_status_'.$team->status) }}</span>
                </div>
            @endforeach
        </div>
    @endif

    </div>

    <x-modal name="register" :title="__('tournament.register_team')">
        <form wire:submit="register" class="space-y-4">
            <div>
                <label class="label">{{ __('tournament.partner') }}</label>
                <input wire:model.live.debounce.300ms="partnerSearch" class="input" placeholder="{{ __('ui.search_placeholder') }}">
                <div class="mt-2 space-y-1">
                    @foreach ($candidates as $c)
                        <button type="button" wire:click="$set('partnerId', {{ $c->id }})" class="w-full flex items-center gap-3 rounded-2xl px-3 py-2 transition {{ $partnerId === $c->id ? 'bg-ink text-paper' : 'hover:bg-ink-3' }}">
                            <x-avatar :user="$c" size="size-8" /> <span class="text-sm font-medium">{{ $c->name }}</span>
                        </button>
                    @endforeach
                </div>
                @error('partnerId') <p class="field-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="label">{{ __('tournament.team_name') }}</label>
                <input wire:model="teamName" class="input">
            </div>
            @if ($t->fee_mode === 'wallet' && (float) $t->entry_fee > 0)
                <p class="text-sm rounded-2xl bg-brand-soft p-3">{{ __('tournament.entry_fee') }}: {{ taka($t->entry_fee) }} — {{ __('tournament.fee_mode_wallet') }}</p>
            @endif
            <button class="btn-primary w-full">{{ __('tournament.register_team') }}</button>
        </form>
    </x-modal>
</div>
