<div class="space-y-5">
    <div class="flex flex-wrap items-start justify-between gap-3 animate-fade-up">
        <div>
            <a href="{{ route('admin.tournaments') }}" wire:navigate class="text-sm text-ink-60 hover:text-ink flex items-center gap-1"><x-lucide-arrow-left class="size-4" /> {{ __('tournament.title') }}</a>
            <h1 class="text-3xl font-bold tracking-tight mt-1">{{ $t->name }}</h1>
            <p class="text-ink-60 text-sm">{{ __('tournament.format_'.$t->format) }} · {{ $t->status->label() }} · {{ __('tournament.entry_fee') }} {{ $t->fee_mode === 'free' ? __('match.free') : taka($t->entry_fee).' ('.__('tournament.fee_mode_'.$t->fee_mode).')' }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($t->status->value === 'draft')
                <button wire:click="status('registration')" class="btn-primary btn-sm"><x-lucide-door-open class="size-4" /> {{ __('tournament.open_registration') }}</button>
            @elseif ($t->status->value === 'registration')
                <button wire:click="status('draft')" class="btn-outline btn-sm">{{ __('tournament.close_registration') }}</button>
            @endif
            @if (in_array($t->status->value, ['draft', 'registration']) && $matches->isEmpty())
                <button wire:click="fixtures" wire:confirm="{{ __('tournament.generate_fixtures') }}?" class="btn-dark btn-sm"><x-lucide-git-fork class="size-4" /> {{ __('tournament.generate_fixtures') }}</button>
            @endif
            <a href="{{ route('tournaments.show', $t) }}" wire:navigate class="btn-ghost btn-sm"><x-lucide-eye class="size-4" /></a>
        </div>
    </div>

    @if ($t->champion)
        <div class="card-yellow flex items-center gap-3"><x-lucide-crown class="size-7" /><p class="text-xl font-bold">{{ __('tournament.champion') }}: {{ $t->champion->name }}</p></div>
    @endif

    <div class="grid lg:grid-cols-5 gap-5">
        <div class="lg:col-span-2 space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="font-bold text-lg">{{ __('tournament.teams') }} <span class="badge-muted num">{{ bn_digits($t->teams->where('status', 'confirmed')->count()) }}</span></h2>
                @if ($matches->isEmpty())<button x-data @click="$dispatch('open-modal', 'add-team')" class="btn-outline btn-sm"><x-lucide-plus class="size-4" /> {{ __('tournament.add_team') }}</button>@endif
            </div>
            <div class="card p-0! divide-y divide-ink-5">
                @forelse ($t->teams as $team)
                    <div class="flex items-center gap-3 px-4 py-3 {{ in_array($team->status, ['withdrawn', 'rejected']) ? 'opacity-40' : '' }}" wire:key="tm-{{ $team->id }}">
                        @if ($matches->isEmpty() && $team->status === 'confirmed')
                            <input type="number" min="0" value="{{ $team->seed }}" wire:change="seed({{ $team->id }}, $event.target.value)" class="w-12 h-9 rounded-xl bg-ink-3 text-center text-sm num" title="Seed">
                        @endif
                        <div class="flex-1 min-w-0"><p class="font-semibold truncate">{{ $team->name }}@if ($team->group_label) <span class="badge-muted">{{ $team->group_label }}</span>@endif</p>
                            <p class="text-xs text-ink-60 truncate">{{ $team->captain->name }} & {{ $team->partner->name }}</p></div>
                        <span class="{{ $team->status === 'confirmed' ? 'badge-yellow' : 'badge-outline' }}">{{ __('tournament.team_status_'.$team->status) }}</span>
                        @if ($matches->isEmpty() && in_array($team->status, ['pending', 'confirmed']))
                            <button wire:click="withdraw({{ $team->id }})" wire:confirm="{{ __('tournament.withdraw') }}?" class="btn-icon size-8!"><x-lucide-x class="size-4" /></button>
                        @endif
                    </div>
                @empty
                    <x-empty icon="users-round" :title="__('ui.none_found')" />
                @endforelse
            </div>
        </div>

        <div class="lg:col-span-3 space-y-4">
            <h2 class="font-bold text-lg">{{ __('tournament.fixtures') }}</h2>
            @forelse ($matches->groupBy(fn ($m) => $m->stage.'|'.$m->group_label) as $key => $list)
                @php [$stage, $grp] = explode('|', $key); @endphp
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-ink-40 mb-2">{{ __('tournament.stage_'.$stage) }}@if ($grp) · {{ __('tournament.group', ['g' => $grp]) }}@endif</p>
                    <div class="card p-0! divide-y divide-ink-5">
                        @foreach ($list as $m)
                            @continue($m->end_reason === 'bye' && ! $m->winner_team)
                            <div class="flex items-center gap-3 px-4 py-3">
                                <a href="{{ route('matches.show', $m) }}" wire:navigate class="flex-1 min-w-0 text-sm">
                                    <p class="{{ $m->winner_team === 1 ? 'font-bold' : '' }}">{{ $m->team1?->name ?? __('match.tbd') }}</p>
                                    <p class="{{ $m->winner_team === 2 ? 'font-bold' : '' }}">{{ $m->team2?->name ?? __('match.tbd') }}</p>
                                </a>
                                <span class="text-xs num text-ink-60">{{ $m->games->map(fn ($g) => bn_digits($g->team1_score).'-'.bn_digits($g->team2_score))->implode(' ') }}</span>
                                <span class="{{ $m->status->value === 'ready' ? 'badge-yellow' : 'badge-muted' }}">{{ $m->end_reason === 'bye' ? 'Bye' : $m->status->label() }}</span>
                                @if (in_array($m->status->value, ['ready', 'open']) && $m->team1_id && $m->team2_id)
                                    <button wire:click="askWalkover({{ $m->id }})" class="btn-ghost btn-sm" title="{{ __('tournament.walkover') }}"><x-lucide-flag-triangle-right class="size-4" /></button>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="card"><x-empty icon="git-fork" :title="__('tournament.generate_fixtures')" /></div>
            @endforelse
            @if ($matches->where('status', \App\Enums\MatchStatus::Ready)->isNotEmpty())
                <a href="{{ route('admin.console') }}" wire:navigate class="btn-dark w-full"><x-lucide-play class="size-5" /> {{ __('match.console_title') }}</a>
            @endif
        </div>
    </div>

    <x-modal name="add-team" :title="__('tournament.add_team')">
        <div class="space-y-3">
            <div class="flex flex-wrap gap-2">@foreach ($picked as $p)<span class="badge-black py-1.5! px-3!">{{ $p->name }}</span>@endforeach</div>
            <input wire:model.live.debounce.300ms="search" class="input" placeholder="{{ __('ui.search_placeholder') }}">
            @foreach ($candidates as $c)
                <button wire:click="pick({{ $c->id }})" class="w-full flex items-center gap-3 rounded-xl px-3 py-2 hover:bg-ink-3 text-left"><x-avatar :user="$c" size="size-8" /><span class="text-sm">{{ $c->name }}</span></button>
            @endforeach
            <input wire:model="teamName" class="input" placeholder="{{ __('tournament.team_name') }}">
            @if ($t->fee_mode !== 'free' && (float) $t->entry_fee > 0)
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="paidCash" class="size-4 accent-black"> {{ __('tournament.paid_cash') }}</label>
            @endif
            <button wire:click="addTeam" class="btn-primary w-full">{{ __('tournament.add_team') }}</button>
        </div>
    </x-modal>
    <x-modal name="walkover" :title="__('tournament.walkover')">
        @if ($woModel)
            <div class="space-y-3">
                <input wire:model="reason" class="input" placeholder="{{ __('ui.reason_placeholder') }}">
                @error('reason') <p class="field-error">{{ $message }}</p> @enderror
                <p class="label">{{ __('match.winner') }}</p>
                <div class="grid grid-cols-2 gap-2">
                    <button wire:click="walkover(1)" class="btn-outline">{{ $woModel->team1?->name }}</button>
                    <button wire:click="walkover(2)" class="btn-outline">{{ $woModel->team2?->name }}</button>
                </div>
            </div>
        @endif
    </x-modal>
</div>
