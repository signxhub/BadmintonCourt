@php $r = $rating; $wr = $r && $r->matches ? round($r->wins / $r->matches * 100) : 0; @endphp
<div class="space-y-4">
    <div class="card-yellow flex items-center gap-4 animate-fade-up">
        <x-avatar :user="$user" size="size-20" class="text-2xl! ring-4! ring-ink!" />
        <div class="min-w-0 flex-1">
            <h1 class="text-2xl font-bold truncate">{{ $user->name }}</h1>
            <p class="text-sm opacity-70">{{ __('match.player_stats') }}</p>
        </div>
        <div class="text-right">
            <p class="text-xs font-semibold opacity-70">{{ __('match.rating') }}</p>
            <p class="text-4xl font-bold num">{{ $r && $r->matches ? bn_digits(number_format($r->rating, 2)) : '—' }}</p>
        </div>
    </div>

    @if ($achievements)
        <div class="flex flex-wrap gap-2 animate-fade-up">
            @foreach ($achievements as $a)
                <span class="badge-black py-1.5! px-3!"><x-lucide-award class="size-4 text-brand" /> {{ __('match.ach_'.$a) }}</span>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-3 gap-2 stagger">
        @foreach ([
            ['match.matches', $r?->matches ?? 0], ['match.wins', $r?->wins ?? 0], ['match.losses', $r?->losses ?? 0],
            ['match.win_rate', bn_digits($wr).'%'], ['match.total_points', $r?->total_points ?? 0], ['match.highest_mr', $r ? number_format($r->highest_mr, 2) : 0],
            ['match.best_streak', $r?->best_streak ?? 0],
        ] as [$label, $value])
            <div class="card p-4! {{ $loop->last ? 'col-span-3 flex items-center justify-between' : '' }}">
                <p class="text-xs text-ink-60">{{ __($label) }}</p>
                <p class="text-xl font-bold num mt-1">{{ is_numeric($value) ? bn_digits($value) : bn_digits($value) }}</p>
            </div>
        @endforeach
    </div>

    @if ($trend->count() > 1)
        @php
            $max = max(50, $trend->max()); $w = 300; $h = 80; $n = $trend->count();
            $pts = $trend->map(fn ($v, $i) => round($i / ($n - 1) * $w, 1).','.round($h - $v / $max * $h, 1))->implode(' ');
        @endphp
        <div class="card animate-fade-up">
            <p class="font-bold mb-3 flex items-center gap-2"><x-lucide-trending-up class="size-5" /> {{ __('match.recent_form') }} · MR</p>
            <svg viewBox="0 0 {{ $w }} {{ $h }}" class="w-full h-24 overflow-visible" preserveAspectRatio="none">
                <line x1="0" x2="{{ $w }}" y1="{{ $h - 25 / $max * $h }}" y2="{{ $h - 25 / $max * $h }}" stroke="currentColor" stroke-opacity=".15" stroke-dasharray="4 4" />
                <polyline points="{{ $pts }}" fill="none" stroke="#000" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" pathLength="1" class="[stroke-dasharray:1] [stroke-dashoffset:1] animate-[draw_1.2s_ease-out_forwards]" />
                @foreach ($trend as $i => $v)
                    <circle cx="{{ round($i / ($n - 1) * $w, 1) }}" cy="{{ round($h - $v / $max * $h, 1) }}" r="3.5" fill="#FFD300" stroke="#000" stroke-width="1.5" />
                @endforeach
            </svg>
            <div class="flex gap-1.5 mt-3">
                @foreach ($form as $won)
                    <span class="grid place-items-center size-7 rounded-lg text-xs font-bold {{ $won ? 'bg-brand' : 'bg-ink text-paper' }}">{{ $won ? __('match.won') : __('match.lost') }}</span>
                @endforeach
            </div>
        </div>
    @endif

    <div class="grid sm:grid-cols-2 gap-4">
        @foreach (['partners' => $partners, 'head_to_head' => $opponents] as $key => $list)
            <div class="card animate-fade-up">
                <p class="font-bold mb-2 flex items-center gap-2"><x-dynamic-component :component="$key === 'partners' ? 'lucide-handshake' : 'lucide-swords'" class="size-5" /> {{ __('match.'.$key) }}</p>
                @forelse ($list as $row)
                    <a href="{{ route('players.show', $row['user']) }}" wire:navigate class="flex items-center gap-3 py-2 border-t border-ink-5 first:border-0">
                        <x-avatar :user="$row['user']" size="size-8" />
                        <span class="flex-1 truncate text-sm font-medium">{{ $row['user']->name }}</span>
                        <span class="text-xs num text-ink-60">{{ bn_digits($row['won']) }}/{{ bn_digits($row['played']) }}</span>
                    </a>
                @empty
                    <p class="text-sm text-ink-40 py-2">—</p>
                @endforelse
            </div>
        @endforeach
    </div>

    <div class="card p-0! overflow-hidden animate-fade-up">
        <p class="font-bold px-5 pt-5 pb-2 flex items-center gap-2"><x-lucide-history class="size-5" /> {{ __('match.history_title') }}</p>
        @forelse ($recent as $s)
            <a href="{{ route('matches.show', $s->match_id) }}" wire:navigate class="flex items-center gap-3 px-5 py-3 border-t border-ink-5 hover:bg-ink-3 transition">
                <span class="grid place-items-center size-9 rounded-xl text-xs font-bold {{ $s->won ? 'bg-brand' : 'bg-ink text-paper' }}">{{ $s->won ? __('match.won') : __('match.lost') }}</span>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium">{{ __('match.match_no', ['id' => bn_digits($s->match_id)]) }}@if ($s->is_tournament) · <x-lucide-trophy class="inline size-3.5" />@endif</p>
                    <p class="text-xs text-ink-40">{{ ago($s->played_at) }} · {{ bn_digits($s->points) }}/{{ bn_digits($s->total_points) }} {{ __('match.points') }}</p>
                </div>
                <span class="font-bold num">{{ bn_digits(number_format($s->match_rating, 2)) }}</span>
            </a>
        @empty
            <x-empty icon="history" :title="__('match.no_ratings')" />
        @endforelse
    </div>
</div>
