<div class="space-y-6">
    <div class="animate-fade-up">
        <p class="text-ink-60 text-sm">{{ now()->translatedFormat('l') }} · {{ bn_digits(now()->format('d/m/Y')) }}</p>
        <h1 class="text-3xl lg:text-4xl font-extrabold tracking-tight">{{ __('ui.admin_dashboard') }}</h1>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 lg:gap-4 stagger">
        @foreach ($stats as $i => [$icon, $label, $value])
            <div class="{{ $i === 0 ? 'card-dark' : ($i === 1 && $value > 0 ? 'card-yellow' : 'card') }} lift">
                <span class="grid place-items-center size-10 rounded-xl {{ $i === 0 ? 'bg-brand text-ink' : 'bg-ink-5' }}">
                    <x-dynamic-component :component="'lucide-'.$icon" class="size-5" />
                </span>
                <p class="text-3xl font-extrabold mt-4 num" x-data x-countup="{{ $value }}">{{ bn_digits($value) }}</p>
                <p class="text-sm {{ $i === 0 ? 'text-white/60' : 'opacity-70' }}">{{ __('ui.'.$label) }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid lg:grid-cols-5 gap-4">
        <div class="card lg:col-span-3 animate-fade-up">
            <div class="flex items-center justify-between mb-3">
                <h2 class="font-bold flex items-center gap-2"><x-lucide-user-check class="size-5" /> {{ __('ui.pending_approvals') }}</h2>
                <a href="{{ route('admin.members', ['status' => 'pending']) }}" wire:navigate class="btn-ghost btn-sm">{{ __('ui.all') }} <x-lucide-arrow-right class="size-4" /></a>
            </div>
            @forelse ($pending as $m)
                <div class="flex items-center gap-3 py-2.5 border-t border-ink-5 first:border-0">
                    <x-avatar :user="$m" size="size-9" />
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold truncate">{{ $m->name }}</p>
                        <p class="text-xs text-ink-60 num">{{ bn_digits($m->phone) }} · {{ ago($m->created_at) }}</p>
                    </div>
                    <span class="badge-outline">{{ $m->status->label() }}</span>
                </div>
            @empty
                <x-empty icon="party-popper" :title="__('ui.none_found')" class="py-6!" />
            @endforelse
        </div>

        <div class="card lg:col-span-2 animate-fade-up">
            <h2 class="font-bold flex items-center gap-2 mb-3"><x-lucide-rocket class="size-5" /> {{ __('ui.roadmap_title') }}</h2>
            <div class="grid grid-cols-2 gap-2">
                @foreach ($roadmap as [$icon, $label])
                    <div class="flex items-center gap-2 rounded-2xl bg-ink-3 p-3">
                        <x-dynamic-component :component="'lucide-'.$icon" class="size-4" />
                        <span class="text-sm font-medium">{{ __('ui.'.$label) }}</span>
                    </div>
                @endforeach
            </div>
        </div>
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
