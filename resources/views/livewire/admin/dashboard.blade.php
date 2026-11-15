@php $p = fn (int $paisa) => taka($paisa / 100); @endphp
<div class="space-y-6" wire:poll.30s>
    <div class="flex flex-wrap items-end justify-between gap-3 animate-fade-up">
        <div>
            <p class="text-ink-60 text-sm">{{ now()->translatedFormat('l') }} · {{ bn_digits(now()->format('d/m/Y')) }}</p>
            <h1 class="text-3xl lg:text-4xl font-bold tracking-tight">{{ __('ui.admin_dashboard') }}</h1>
        </div>
        <a href="{{ route('admin.console') }}" wire:navigate class="btn-primary"><x-lucide-radio class="size-5" /> {{ __('match.console_title') }}</a>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 lg:gap-4 stagger">
        @foreach ($ops as $i => [$icon, $label, $value, $route])
            <a href="{{ route($route) }}" wire:navigate class="{{ $i === 0 && $value ? 'card-yellow' : ($i === 0 ? 'card-dark' : 'card') }} lift">
                <span class="grid place-items-center size-10 rounded-xl {{ $i === 0 ? 'bg-ink text-brand' : 'bg-ink-5' }}"><x-dynamic-component :component="'lucide-'.$icon" class="size-5" /></span>
                <p class="text-3xl font-bold mt-4 num" x-data x-countup="{{ $value }}">{{ bn_digits($value) }}</p>
                <p class="text-sm opacity-70">{{ __('ui.'.$label) }}</p>
            </a>
        @endforeach
    </div>

    @if ($month)
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 stagger">
            <div class="card"><p class="text-sm text-ink-60">{{ __('ui.stat_income_today') }}</p><p class="text-2xl font-bold num mt-1">{{ $p($today['income']) }}</p></div>
            <div class="card"><p class="text-sm text-ink-60">{{ __('ui.stat_income_month') }}</p><p class="text-2xl font-bold num mt-1">{{ $p($month['income']) }}</p></div>
            <div class="card"><p class="text-sm text-ink-60">{{ __('ui.stat_expense_month') }}</p><p class="text-2xl font-bold num mt-1">{{ $p($month['expense']) }}</p></div>
            <div class="card-dark"><p class="text-sm text-white/60">{{ __('ui.stat_liability') }}</p><p class="text-2xl font-bold num mt-1">{{ $p($month['wallet_liability']) }}</p></div>
        </div>
        <div class="card flex flex-wrap gap-x-8 gap-y-3 animate-fade-up">
            @foreach ($month['accounts'] as $a)
                <div><p class="text-xs text-ink-60">{{ $a['account']->name }}</p><p class="font-bold num">{{ $p($a['balance']) }}</p></div>
            @endforeach
            <div class="ml-auto text-right"><p class="text-xs text-ink-60">{{ __('finance.available') }}</p><p class="font-bold num text-lg">{{ $p($month['available']) }}</p></div>
        </div>
    @endif

    <div class="grid lg:grid-cols-5 gap-4">
        <div class="lg:col-span-3 space-y-4">
            @if ($live)
                <a href="{{ route('admin.console') }}" wire:navigate class="card-dark block lift animate-fade-up">
                    <p class="text-sm text-brand font-semibold flex items-center gap-2"><span class="relative flex size-2.5"><span class="absolute inset-0 rounded-full bg-brand animate-ping-slow"></span><span class="relative size-2.5 rounded-full bg-brand"></span></span> {{ __('ui.live_now') }}</p>
                    <p class="font-bold mt-2">{{ $live->activePlayers->where('team', 1)->map(fn ($x) => $x->user->name)->implode(' & ') }} <span class="text-white/40">{{ __('match.vs') }}</span> {{ $live->activePlayers->where('team', 2)->map(fn ($x) => $x->user->name)->implode(' & ') }}</p>
                </a>
            @endif
            <div class="card animate-fade-up">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="font-bold flex items-center gap-2"><x-lucide-user-check class="size-5" /> {{ __('ui.pending_approvals') }}</h2>
                    <a href="{{ route('admin.members', ['status' => 'pending']) }}" wire:navigate class="btn-ghost btn-sm">{{ __('ui.all') }} <x-lucide-arrow-right class="size-4" /></a>
                </div>
                @forelse ($pending as $m)
                    <div class="flex items-center gap-3 py-2.5 border-t border-ink-5 first:border-0">
                        <x-avatar :user="$m" size="size-9" />
                        <div class="flex-1 min-w-0"><p class="font-semibold truncate">{{ $m->name }}</p><p class="text-xs text-ink-60 num">{{ bn_digits($m->phone) }} · {{ ago($m->created_at) }}</p></div>
                        <span class="badge-outline">{{ $m->status->label() }}</span>
                    </div>
                @empty
                    <x-empty icon="party-popper" :title="__('ui.none_found')" class="py-6!" />
                @endforelse
            </div>
            @if ($activity->isNotEmpty())
                <div class="card animate-fade-up">
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="font-bold flex items-center gap-2"><x-lucide-history class="size-5" /> {{ __('ui.recent_activity') }}</h2>
                        <a href="{{ route('admin.audit') }}" wire:navigate class="btn-ghost btn-sm">{{ __('ui.all') }} <x-lucide-arrow-right class="size-4" /></a>
                    </div>
                    <ol class="relative border-l-2 border-ink-5 ml-2 space-y-4">
                        @foreach ($activity as $a)
                            <li class="pl-5 relative">
                                <span class="absolute -left-[7px] top-1.5 size-3 rounded-full bg-brand ring-4 ring-paper"></span>
                                <p class="text-sm"><span class="font-semibold">{{ $a->causer?->name ?? __('ui.system') }}</span> · {{ __('ui.audit.'.$a->event) }}</p>
                                <p class="text-xs text-ink-40">{{ ago($a->created_at) }}</p>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif
        </div>
        <div class="lg:col-span-2 space-y-4">
            <div class="card animate-fade-up">
                <h2 class="font-bold flex items-center gap-2 mb-3"><x-lucide-bell-ring class="size-5" /> {{ __('ui.alerts') }}</h2>
                @forelse ($alerts as [$icon, $text, $route])
                    <a href="{{ route($route) }}" wire:navigate class="flex items-center gap-3 rounded-2xl bg-brand-soft px-3 py-2.5 mb-2 hover:bg-brand transition">
                        <x-dynamic-component :component="'lucide-'.$icon" class="size-5 shrink-0" /><span class="text-sm font-medium">{{ $text }}</span>
                    </a>
                @empty
                    <p class="text-sm text-ink-60 flex items-center gap-2"><x-lucide-circle-check class="size-5" /> {{ __('ui.no_alerts') }}</p>
                @endforelse
            </div>
            @if ($tournament)
                <a href="{{ route('admin.tournaments.show', $tournament) }}" wire:navigate class="card block lift animate-fade-up">
                    <p class="text-xs text-ink-60">{{ $tournament->status->label() }}</p>
                    <p class="font-bold flex items-center gap-2"><x-lucide-trophy class="size-5" /> {{ $tournament->name }}</p>
                </a>
            @endif
        </div>
    </div>
</div>
