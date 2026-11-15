<div class="space-y-5">
    <h1 class="text-3xl font-extrabold tracking-tight animate-fade-up">{{ __('ui.audit_title') }}</h1>

    <div class="flex gap-2 overflow-x-auto pb-1 animate-fade-up">
        <button wire:click="$set('event', '')" class="chip shrink-0 {{ $event === '' ? 'chip-active' : '' }}">{{ __('ui.all') }}</button>
        @foreach ($events as $e)
            <button wire:click="$set('event', '{{ $e }}')" class="chip shrink-0 {{ $event === $e ? 'chip-active' : '' }}">{{ __('ui.audit.'.$e) }}</button>
        @endforeach
    </div>

    <div class="card p-0! overflow-hidden">
        <ul class="divide-y divide-ink-5 stagger">
            @forelse ($logs as $log)
                <li wire:key="log-{{ $log->id }}" x-data="{ open: false }" class="px-4 py-3">
                    <button class="w-full flex items-center gap-3 text-left" @click="open = ! open">
                        <span class="grid place-items-center size-9 rounded-xl bg-ink-5 shrink-0"><x-lucide-activity class="size-4" /></span>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm">
                                <span class="font-semibold">{{ $log->causer?->name ?? __('ui.system') }}</span>
                                <span class="text-ink-60">·</span> {{ __('ui.audit.'.$log->event) }}
                                @if ($log->subject && $log->subject_type === \App\Models\User::class && ! $log->subject->is($log->causer))
                                    <span class="text-ink-60">→</span> <span class="font-medium">{{ $log->subject->name }}</span>
                                @endif
                            </p>
                            <p class="text-xs text-ink-40">{{ bn_digits($log->created_at->format('d/m/Y h:i A')) }} · {{ ago($log->created_at) }}</p>
                        </div>
                        <x-lucide-chevron-down class="size-4 text-ink-40 transition-transform" ::class="open && 'rotate-180'" />
                    </button>
                    <pre x-show="open" x-collapse class="mt-3 text-xs bg-ink text-brand rounded-2xl p-4 overflow-x-auto">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                </li>
            @empty
                <li><x-empty icon="history" :title="__('ui.none_found')" /></li>
            @endforelse
        </ul>
    </div>
    {{ $logs->links() }}
</div>
