<div class="space-y-4 stagger">
    <div class="pt-1">
        <p class="text-ink-60 text-sm">{{ $greeting }},</p>
        <h1 class="text-3xl font-extrabold tracking-tight">{{ $user->name }}</h1>
    </div>

    {{-- Wallet card --}}
    <div class="card-dark relative overflow-hidden lift">
        <div aria-hidden="true" class="absolute -right-10 -top-12 size-44 rounded-full bg-brand/15"></div>
        <div aria-hidden="true" class="absolute -right-2 -bottom-16 size-36 rounded-full bg-brand/10"></div>
        <div class="relative flex items-start justify-between">
            <div>
                <p class="text-white/60 text-sm flex items-center gap-1.5"><x-lucide-wallet class="size-4" /> {{ __('ui.wallet_balance') }}</p>
                <p class="text-4xl font-extrabold mt-2 num">৳<span x-data x-countup="0">০</span></p>
            </div>
            <span class="badge-yellow">{{ __('ui.coming_soon') }}</span>
        </div>
        <div class="relative mt-5 flex gap-2">
            <a href="{{ route('wallet') }}" wire:navigate class="btn-primary btn-sm"><x-lucide-plus class="size-4" /> {{ __('ui.top_up') }}</a>
        </div>
    </div>

    {{-- Queue + court --}}
    <div class="grid grid-cols-2 gap-3">
        <a href="{{ route('queue') }}" wire:navigate class="card-yellow lift flex flex-col justify-between min-h-36">
            <span class="grid place-items-center size-11 rounded-2xl bg-ink text-brand"><x-lucide-list-ordered class="size-5" /></span>
            <div>
                <p class="text-xs font-semibold opacity-70">{{ __('ui.queue_status') }}</p>
                <p class="font-bold leading-tight mt-0.5">{{ __('ui.join_queue') }}</p>
            </div>
        </a>
        <a href="{{ route('live') }}" wire:navigate class="card lift flex flex-col justify-between min-h-36">
            <span class="relative grid place-items-center size-11 rounded-2xl bg-ink-5">
                <x-lucide-radio class="size-5" />
                <span class="absolute top-2 right-2 size-2 rounded-full bg-brand ring-2 ring-paper"></span>
            </span>
            <div>
                <p class="text-xs font-semibold text-ink-60">{{ __('ui.court_status') }}</p>
                <p class="font-bold leading-tight mt-0.5">{{ __('ui.court_free') }}</p>
            </div>
        </a>
    </div>

    {{-- Rating --}}
    <a href="{{ route('leaderboard') }}" wire:navigate class="card lift flex items-center gap-4">
        <span class="grid place-items-center size-14 rounded-2xl bg-brand shrink-0"><x-lucide-trophy class="size-7" /></span>
        <div class="flex-1 min-w-0">
            <p class="text-xs font-semibold text-ink-60">{{ __('ui.my_rating') }}</p>
            <p class="font-bold">{{ __('ui.unrated') }}</p>
            <p class="text-xs text-ink-40 truncate">{{ __('ui.rating_hint') }}</p>
        </div>
        <x-lucide-chevron-right class="size-5 text-ink-40" />
    </a>

    {{-- Notices --}}
    <div class="card">
        <div class="flex items-center gap-2 mb-1">
            <x-lucide-megaphone class="size-5" />
            <h2 class="font-bold">{{ __('ui.notices') }}</h2>
        </div>
        <x-empty icon="bell-off" :title="__('ui.no_notices')" class="py-6!" />
    </div>
</div>
