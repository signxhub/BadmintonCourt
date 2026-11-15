<div class="space-y-4">
    <div class="flex items-end justify-between animate-fade-up">
        <div>
            <h1 class="text-3xl font-bold tracking-tight">{{ __('match.live_title') }}</h1>
            <p class="text-ink-60 text-sm">{{ $court->name }}</p>
        </div>
        <a href="{{ route('tv') }}" target="_blank" class="btn-outline btn-sm"><x-lucide-tv class="size-4" /> {{ __('match.tv_mode') }}</a>
    </div>
    <div wire:ignore x-data="liveBoard({ url: @js(asset('feed/court-'.$court->id.'.json')) })" class="card animate-fade-up">
        <x-scoreboard />
        <p x-show="! online" x-cloak class="mt-3 text-center text-xs text-ink-60 flex items-center justify-center gap-1"><x-lucide-wifi-off class="size-3.5" /> {{ __('ui.offline_title') }}</p>
    </div>
    <p class="text-xs text-ink-40 flex gap-1.5"><x-lucide-info class="size-4 shrink-0" /> {{ __('match.contribution_note') }}</p>
</div>
