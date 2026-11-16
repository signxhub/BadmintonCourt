<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>@include('partials.head')</head>
<body class="min-h-dvh bg-ink-3" x-data="{ nav: false }">
    <x-toasts />
    <x-demo-banner />
    <x-og-autogen />
    @php
        $user = auth()->user();
        $can = fn (...$p) => $user->isAdmin() || collect($p)->contains(fn ($x) => $user->can($x));
        $pendingTopups = $can('topup.verify') ? \App\Models\TopupRequest::query()->where('status', 'pending')->count() : 0;
        $sections = [
            [null, [
                ['admin.dashboard', 'layout-dashboard', 'ui.nav_dashboard', true, 0],
                ['admin.console', 'radio', 'match.console_title', $can('match.start', 'match.complete', 'score.edit', 'queue.edit', 'booking.manage', 'match.team_override'), 0],
                ['admin.matches', 'swords', 'match.matches_title', $can('match.start', 'match.complete', 'score.edit', 'score.correct_completed', 'queue.edit'), 0],
                ['admin.tournaments', 'trophy', 'tournament.title', $can('tournament.manage'), 0],
            ]],
            ['ui.nav_section_money', [
                ['admin.topups', 'badge-check', 'wallet.topups_title', $can('topup.verify'), $pendingTopups],
                ['admin.wallets', 'wallet', 'wallet.wallets_title', $can('payment.collect'), 0],
                ['admin.finance', 'landmark', 'finance.title', $can('finance.view', 'finance.manage'), 0],
                ['admin.reports', 'file-chart-column', 'finance.reports_title', $can('report.export'), 0],
            ]],
            ['ui.nav_section_club', [
                ['admin.members', 'users-round', 'ui.nav_members', $can('member.approve', 'member.reset_pin'), 0],
                ['admin.notices', 'megaphone', 'ops.notices_title', $can('notice.manage'), 0],
                ['admin.inventory', 'package', 'ops.inventory_title', $can('inventory.manage'), 0],
                ['admin.maintenance', 'wrench', 'ops.maintenance_title', $can('maintenance.manage'), 0],
            ]],
            ['ui.nav_section_system', [
                ['admin.permissions', 'shield-check', 'ui.nav_permissions', $user->isAdmin(), 0],
                ['admin.texts', 'languages', 'ui.nav_texts', $user->isAdmin(), 0],
                ['admin.settings', 'settings', 'ui.nav_settings', $user->isAdmin(), 0],
                ['admin.audit', 'history', 'ui.nav_audit', $user->isAdmin(), 0],
                ['admin.subscription', 'crown', 'ui.nav_subscription', $user->isAdmin() && \App\Support\Tenancy::current() && ! (\App\Support\Tenancy::entry(\App\Support\Tenancy::current())['legacy'] ?? false), 0],
            ]],
        ];
    @endphp

    {{-- Sidebar --}}
    <aside class="fixed inset-y-0 left-0 z-50 w-72 bg-ink text-paper flex flex-col transition-transform duration-500 ease-[cubic-bezier(.16,1,.3,1)] lg:translate-x-0"
           :class="nav ? 'translate-x-0' : '-translate-x-full'">
        <div class="h-20 px-6 flex items-center justify-between">
            @persist('admin-brand')<a href="{{ route('admin.dashboard') }}" wire:navigate><x-brand size="sm" dark /></a>@endpersist
            <button class="lg:hidden text-white/60" @click="nav = false"><x-lucide-x class="size-5" /></button>
        </div>
        <nav class="flex-1 px-3 space-y-0.5 overflow-y-auto pb-4">
            @foreach ($sections as [$heading, $items])
                @php $visibleItems = array_filter($items, fn ($i) => $i[3]); @endphp
                @continue(! $visibleItems)
                @if ($heading)<p class="px-4 pt-4 pb-1 text-[11px] font-semibold uppercase tracking-wider text-white/35">{{ __($heading) }}</p>@endif
                @foreach ($visibleItems as [$route, $icon, $label, $visible, $badge])
                    @php $active = request()->routeIs($route) || request()->routeIs($route.'.*'); @endphp
                    <a href="{{ route($route) }}" wire:navigate
                       class="group flex items-center gap-3 h-11 px-4 rounded-2xl font-medium transition-all duration-300 {{ $active ? 'bg-brand text-ink' : 'text-white/70 hover:bg-white/10 hover:text-white' }}">
                        <x-dynamic-component :component="'lucide-'.$icon" class="size-5 transition-transform duration-300 group-hover:scale-110" />
                        <span class="flex-1">{{ __($label) }}</span>
                        @if ($badge)<span class="min-w-5 h-5 px-1.5 rounded-full grid place-items-center text-[11px] font-bold num {{ $active ? 'bg-ink text-brand' : 'bg-brand text-ink' }}">{{ bn_digits($badge) }}</span>@endif
                    </a>
                @endforeach
            @endforeach
        </nav>
        <div class="p-3 border-t border-white/10 space-y-1">
            <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-3 h-11 px-4 rounded-2xl text-white/70 hover:bg-white/10 hover:text-white transition">
                <x-lucide-smartphone class="size-5" /> {{ __('ui.nav_back_to_app') }}
            </a>
            <div class="flex items-center gap-3 px-4 py-3">
                <x-avatar :user="$user" size="size-9" class="ring-0!" />
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-semibold truncate">{{ $user->name }}</p>
                    <p class="text-xs text-white/50">{{ $user->roleLabel() }}</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="text-white/50 hover:text-brand transition" title="{{ __('ui.logout') }}"><x-lucide-log-out class="size-5" /></button>
                </form>
            </div>
        </div>
    </aside>
    <div x-show="nav" x-transition.opacity class="fixed inset-0 z-40 bg-ink/50 lg:hidden" @click="nav = false" x-cloak></div>

    <div class="lg:pl-72">
        <header class="sticky top-0 z-30 lg:hidden bg-paper/85 backdrop-blur-xl border-b border-ink-5 pt-[env(safe-area-inset-top)]">
            <div class="h-16 px-4 flex items-center justify-between">
                <button class="btn-icon -ml-2" @click="nav = true"><x-lucide-menu class="size-5" /></button>
                <x-brand size="sm" />
                <span class="size-10"></span>
            </div>
        </header>
        @php $lic = app(\App\Domain\Licensing\LicenseClient::class); $left = $lic->enabled() ? $lic->daysLeft() : null; @endphp
        @if ($left !== null && $left <= 7 && $user->isAdmin())
            <div class="bg-brand text-ink px-6 py-3 text-sm font-semibold flex items-center gap-2 animate-slide-down">
                <x-lucide-calendar-clock class="size-5 shrink-0" />
                {{ __('developer.expiring_banner', ['days' => bn_digits(max(0, $left)), 'date' => bn_digits($lic->expiresAt()?->format('d/m/Y'))]) }}
                @if ($lic->contact()) · {{ $lic->contact() }} @endif
            </div>
        @endif
        <main class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-10 py-6 lg:py-10 animate-page">
            {{ $slot }}
        </main>
    </div>

    @livewireScriptConfig
</body>
</html>
