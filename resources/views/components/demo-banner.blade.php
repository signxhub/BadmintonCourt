@if (\App\Support\Demo::active())
    <div id="demo-banner" class="relative z-50 bg-ink text-paper text-xs sm:text-sm pt-[env(safe-area-inset-top)]">
        <div class="max-w-6xl mx-auto px-4 py-2 flex items-center justify-center gap-2 text-center">
            <x-lucide-lock class="size-4 shrink-0 text-brand" />
            <span>{{ __('ui.demo_banner') }}</span>
            @auth
                @if (Route::has('admin.console') && auth()->user()->isStaff())
                    <a href="{{ route('admin.console') }}" wire:navigate class="shrink-0 font-semibold text-brand underline underline-offset-2">{{ __('match.console_title') }}</a>
                @endif
            @endauth
        </div>
    </div>
@endif
