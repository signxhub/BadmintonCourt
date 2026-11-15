<div class="space-y-4">
    <h1 class="text-3xl font-bold tracking-tight animate-fade-up">{{ __('tournament.title') }}</h1>
    <div class="space-y-3 stagger">
        @forelse ($tournaments as $t)
            <a href="{{ route('tournaments.show', $t) }}" wire:navigate class="block lift {{ $t->status->value === 'registration' ? 'card-yellow' : ($t->status->value === 'ongoing' ? 'card-dark' : 'card') }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="text-xl font-bold truncate">{{ $t->name }}</p>
                        <p class="text-sm opacity-70">{{ __('tournament.format_'.$t->format) }} · {{ bn_digits($t->teams_count) }} {{ __('tournament.teams') }}</p>
                    </div>
                    <span class="badge {{ $t->status->value === 'ongoing' ? 'bg-brand text-ink' : 'bg-ink text-paper' }}">{{ $t->status->label() }}</span>
                </div>
                @if ($t->champion)
                    <p class="mt-3 text-sm font-semibold flex items-center gap-1.5"><x-lucide-crown class="size-4" /> {{ $t->champion->name }}</p>
                @elseif ($t->status->value === 'registration' && $t->registration_ends_at)
                    <p class="mt-3 text-sm font-medium flex items-center gap-1.5"><x-lucide-calendar-clock class="size-4" /> {{ __('tournament.reg_end') }}: {{ bn_digits($t->registration_ends_at->format('d/m/Y')) }}</p>
                @endif
            </a>
        @empty
            <div class="card"><x-empty icon="trophy" :title="__('tournament.none')" /></div>
        @endforelse
    </div>
</div>
