@php
    $balance = (float) ($user->wallet?->balance ?? 0);
    $low = $balance < 0;
@endphp
<div class="space-y-4 stagger" wire:poll.15s>
    <div class="pt-1">
        <p class="text-ink-60 text-sm">{{ $greeting }},</p>
        <h1 class="text-3xl font-bold tracking-tight">{{ $user->name }}</h1>
    </div>

    @if (setting('maintenance.enabled'))
        <div class="card-dark flex items-center gap-3">
            <x-lucide-construction class="size-6 text-brand shrink-0" />
            <div><p class="font-semibold">{{ __('ops.maintenance_on_banner') }}</p><p class="text-sm text-white/60">{{ setting('maintenance.message') }}</p></div>
        </div>
    @endif

    {{-- Wallet --}}
    <div class="card-dark relative overflow-hidden lift">
        <div aria-hidden="true" class="absolute -right-10 -top-12 size-44 rounded-full bg-brand/15"></div>
        <div aria-hidden="true" class="absolute -right-2 -bottom-16 size-36 rounded-full bg-brand/10"></div>
        <div class="relative">
            <p class="text-white/60 text-sm flex items-center gap-1.5"><x-lucide-wallet class="size-4" /> {{ __('ui.wallet_balance') }}</p>
            <p class="text-4xl font-bold mt-2 num {{ $balance < 0 ? 'text-brand' : '' }}">{{ $balance < 0 ? '-' : '' }}৳<span x-data x-countup="{{ abs($balance) }}">{{ bn_digits(number_format(abs($balance))) }}</span></p>
            @if ($pass)<p class="mt-1 text-sm text-brand flex items-center gap-1"><x-lucide-calendar-check class="size-4" /> {{ __('match.day_pass_active') }}</p>
            @elseif ($grant)<p class="mt-1 text-sm text-brand flex items-center gap-1"><x-lucide-gift class="size-4" /> {{ __('wallet.free_play_active') }}</p>
            @elseif ($low)<p class="mt-1 text-sm text-brand flex items-center gap-1"><x-lucide-circle-alert class="size-4" /> {{ __('wallet.due_member', ['amount' => taka(abs($balance))]) }}</p>@endif
        </div>
        <div class="relative mt-5 flex gap-2">
            <a href="{{ route('wallet') }}" wire:navigate class="btn-primary btn-sm"><x-lucide-plus class="size-4" /> {{ __('ui.top_up') }}</a>
            <a href="{{ route('wallet') }}" wire:navigate class="btn-sm btn text-paper ring-1 ring-white/20 hover:bg-white/10"><x-lucide-receipt-text class="size-4" /> {{ __('wallet.history') }}</a>
        </div>
    </div>

    {{-- Queue + court --}}
    <div class="grid grid-cols-2 gap-3">
        <a href="{{ route('queue') }}" wire:navigate class="card-yellow lift flex flex-col justify-between min-h-36">
            <span class="grid place-items-center size-11 rounded-2xl bg-ink text-brand"><x-lucide-list-ordered class="size-5" /></span>
            <div>
                <p class="text-xs font-semibold opacity-70">{{ __('ui.queue_status') }}</p>
                @if ($position)
                    <p class="font-bold leading-tight mt-0.5">{{ __('match.your_position') }}: <span class="text-2xl num">{{ bn_digits($position) }}</span></p>
                @elseif ($mine)
                    <p class="font-bold leading-tight mt-0.5">{{ __('match.next_match') }} <x-lucide-circle-check class="inline size-4 -mt-0.5" /></p>
                @else
                    <p class="font-bold leading-tight mt-0.5">{{ __('ui.join_queue') }}</p>
                    <p class="text-xs opacity-70 num">{{ __('match.waiting_list') }}: {{ bn_digits($waiting) }}</p>
                @endif
            </div>
        </a>
        <a href="{{ route('live') }}" wire:navigate class="card lift flex flex-col justify-between min-h-36">
            <span class="relative grid place-items-center size-11 rounded-2xl {{ $live ? 'bg-ink text-brand' : 'bg-ink-5' }}">
                <x-lucide-radio class="size-5" />
                @if ($live)<span class="absolute top-1.5 right-1.5 flex size-2.5"><span class="absolute inset-0 rounded-full bg-brand animate-ping-slow"></span><span class="relative size-2.5 rounded-full bg-brand"></span></span>@endif
            </span>
            <div>
                <p class="text-xs font-semibold text-ink-60">{{ __('ui.court_status') }}</p>
                <p class="font-bold leading-tight mt-0.5">{{ $live ? __('ui.live_now') : __('ui.court_free') }}</p>
            </div>
        </a>
    </div>

    {{-- Rating --}}
    <a href="{{ route('players.show', $user) }}" wire:navigate class="card lift flex items-center gap-4">
        <span class="grid place-items-center size-14 rounded-2xl bg-brand shrink-0"><x-lucide-trophy class="size-7" /></span>
        <div class="flex-1 min-w-0">
            <p class="text-xs font-semibold text-ink-60">{{ __('ui.my_rating') }}</p>
            @if ($user->rating && $user->rating->matches)
                <p class="font-bold text-2xl num">{{ bn_digits(number_format($user->rating->rating, 2)) }} <span class="text-sm font-medium text-ink-60">· {{ bn_digits($user->rating->matches) }} {{ __('match.matches') }}</span></p>
            @else
                <p class="font-bold">{{ __('ui.unrated') }}</p>
            @endif
            <p class="text-xs text-ink-40 truncate">{{ __('ui.rating_hint') }}</p>
        </div>
        <x-lucide-chevron-right class="size-5 text-ink-40" />
    </a>

    @if ($tournament)
        <a href="{{ route('tournaments.show', $tournament) }}" wire:navigate class="card lift flex items-center gap-4">
            <span class="grid place-items-center size-14 rounded-2xl bg-ink text-brand shrink-0"><x-lucide-medal class="size-7" /></span>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-semibold text-ink-60">{{ $tournament->status->label() }}</p>
                <p class="font-bold truncate">{{ $tournament->name }}</p>
            </div>
            <x-lucide-chevron-right class="size-5 text-ink-40" />
        </a>
    @endif

    {{-- Notices --}}
    <div class="card reveal">
        <div class="flex items-center gap-2 mb-2">
            <x-lucide-megaphone class="size-5" />
            <h2 class="font-bold">{{ __('ui.notices') }}</h2>
        </div>
        @forelse ($notices as $n)
            <div x-data="{ open: false }" class="py-3 border-t border-ink-5 first:border-0">
                <button class="w-full text-left flex items-start gap-2" @click="open = ! open">
                    @if ($n->is_pinned)<x-lucide-pin class="size-4 mt-1 shrink-0" />@endif
                    <span class="flex-1"><span class="font-semibold">{{ $n->title }}</span><span class="block text-xs text-ink-40">{{ ago($n->published_at) }}</span></span>
                    <x-lucide-chevron-down class="size-4 mt-1 text-ink-40 transition-transform" ::class="open && 'rotate-180'" />
                </button>
                <p x-show="open" x-collapse class="text-sm text-ink-80 mt-2 whitespace-pre-line">{{ $n->body }}</p>
            </div>
        @empty
            <x-empty icon="bell-off" :title="__('ui.no_notices')" class="py-6!" />
        @endforelse
    </div>

    <div class="grid grid-cols-2 gap-3">
        <a href="{{ route('tournaments') }}" wire:navigate class="card lift flex items-center gap-3 p-4!"><x-lucide-medal class="size-5" /><span class="font-semibold text-sm">{{ __('tournament.title') }}</span></a>
        <a href="{{ route('notifications') }}" wire:navigate class="card lift flex items-center gap-3 p-4!"><x-lucide-bell class="size-5" /><span class="font-semibold text-sm">{{ __('notify.title') }}</span></a>
    </div>
</div>
