<div class="space-y-5">
    <h1 class="text-3xl font-bold tracking-tight animate-fade-up">{{ __('match.matches_title') }}</h1>
    <div class="flex gap-2 overflow-x-auto">
        <button wire:click="$set('status', '')" class="chip shrink-0 {{ $status === '' ? 'chip-active' : '' }}">{{ __('ui.all') }}</button>
        @foreach (['ready', 'in_progress', 'completed', 'cancelled', 'abandoned'] as $s)
            <button wire:click="$set('status', '{{ $s }}')" class="chip shrink-0 {{ $status === $s ? 'chip-active' : '' }}">{{ __('match.status_'.$s) }}</button>
        @endforeach
    </div>
    <div class="card p-0! divide-y divide-ink-5">
        @forelse ($matches as $m)
            <a href="{{ route('matches.show', $m) }}" wire:navigate class="flex items-center gap-4 px-5 py-3 hover:bg-ink-3 transition">
                <span class="w-14 text-sm font-bold num text-ink-40">#{{ bn_digits($m->id) }}</span>
                <div class="flex-1 min-w-0 text-sm">
                    @foreach ([1, 2] as $t)
                        <p class="truncate {{ $m->winner_team === $t ? 'font-bold' : '' }}">{{ $m->isTournament() ? $m->teamName($t) : $m->activePlayers->where('team', $t)->map(fn ($p) => $p->user->name)->implode(' & ') }}</p>
                    @endforeach
                </div>
                <span class="hidden sm:block text-xs num text-ink-60">{{ $m->games->map(fn ($g) => bn_digits($g->team1_score).'-'.bn_digits($g->team2_score))->implode(' ') }}</span>
                <div class="text-right">
                    <span class="{{ $m->status->value === 'in_progress' ? 'badge-yellow' : 'badge-muted' }}">{{ $m->status->label() }}</span>
                    <p class="text-[11px] text-ink-40 mt-1">{{ $m->tournament?->name ?? ago($m->created_at) }}</p>
                </div>
            </a>
        @empty
            <x-empty icon="swords" :title="__('ui.none_found')" />
        @endforelse
    </div>
    {{ $matches->links() }}
</div>
