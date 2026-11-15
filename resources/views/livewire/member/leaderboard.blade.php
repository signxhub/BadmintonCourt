<div class="space-y-4">
    <div class="animate-fade-up">
        <h1 class="text-3xl font-bold tracking-tight">{{ __('match.leaderboard_title') }}</h1>
        <p class="text-ink-60 text-sm mt-1">{{ __('ui.rating_hint') }}</p>
    </div>

    <div class="grid grid-cols-2 gap-1 p-1 rounded-2xl bg-ink-5 animate-fade-up">
        @foreach (['qualified' => __('match.qualified'), 'overall' => __('match.overall')] as $k => $label)
            <button wire:click="$set('tab', '{{ $k }}')" class="h-10 rounded-xl font-semibold text-sm transition-all duration-300 {{ $tab === $k ? 'bg-ink text-paper shadow' : 'text-ink-60' }}">{{ $label }}</button>
        @endforeach
    </div>
    @if ($tab === 'qualified')<p class="text-xs text-ink-60 -mt-2">{{ __('match.qualified_note', ['n' => bn_digits($min)]) }}</p>@endif

    <div wire:key="lb-{{ $tab }}" class="animate-tab space-y-4">
    @php $top = $rows->take(3)->values(); @endphp
    @if ($top->count() >= 3)
        <div class="grid grid-cols-3 items-end gap-2 pt-4 animate-fade-up">
            @foreach ([1, 0, 2] as $i)
                @php $r = $top[$i]; $h = [0 => 'h-36', 1 => 'h-28', 2 => 'h-24'][$i]; @endphp
                <a href="{{ route('players.show', $r['user']) }}" wire:navigate class="flex flex-col items-center gap-2 lift">
                    @if ($i === 0)<x-lucide-crown class="size-6 text-ink animate-float" />@endif
                    <x-avatar :user="$r['user']" size="{{ $i === 0 ? 'size-16' : 'size-12' }}" />
                    <p class="text-sm font-semibold truncate max-w-full">{{ $r['user']->name }}</p>
                    <div style="animation-delay: {{ [1 => 0, 0 => 250, 2 => 120][$i] }}ms" class="podium-rise w-full {{ $h }} rounded-t-3xl {{ $i === 0 ? 'bg-brand' : 'bg-ink text-paper' }} flex flex-col items-center justify-start pt-3">
                        <span class="text-2xl font-bold num">{{ bn_digits($r['rank']) }}</span>
                        <span class="text-sm font-semibold num opacity-80">{{ bn_digits(number_format($r['rating']->rating, 2)) }}</span>
                    </div>
                </a>
            @endforeach
        </div>
    @endif

    <div class="card p-0! overflow-hidden">
        <ol class="divide-y divide-ink-5 stagger">
            @forelse ($rows as $r)
                <li wire:key="lb-{{ $r['user']->id }}">
                    <a href="{{ route('players.show', $r['user']) }}" wire:navigate class="flex items-center gap-3 px-4 py-3 hover:bg-ink-3 transition {{ $r['user']->id === auth()->id() ? 'bg-brand-soft' : '' }}">
                        <span class="w-8 text-center font-bold num {{ $r['rank'] <= 3 ? 'text-ink' : 'text-ink-40' }}">{{ bn_digits($r['rank']) }}</span>
                        <x-avatar :user="$r['user']" size="size-10" />
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold truncate flex items-center gap-1">
                                {{ $r['user']->name }}
                                @foreach ($achievements as $key => $uid)
                                    @if ($uid === $r['user']->id)<span title="{{ __('match.ach_'.$key) }}" class="inline-grid place-items-center size-5 rounded-full bg-brand"><x-lucide-award class="size-3" /></span>@endif
                                @endforeach
                            </p>
                            <p class="text-xs text-ink-40 num">{{ bn_digits($r['rating']->matches) }} {{ __('match.matches') }} · {{ bn_digits($r['rating']->wins) }} {{ __('match.wins') }}</p>
                        </div>
                        <span class="text-lg font-bold num">{{ bn_digits(number_format($r['rating']->rating, 2)) }}</span>
                    </a>
                </li>
            @empty
                <li><x-empty icon="trophy" :title="__('match.no_ratings')" /></li>
            @endforelse
        </ol>
    </div>
    </div>
    <p class="text-xs text-ink-40 flex gap-1.5"><x-lucide-info class="size-4 shrink-0" /> {{ __('match.rating_explain') }}</p>
</div>
