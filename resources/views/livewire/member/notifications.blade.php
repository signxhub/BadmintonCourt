<div class="space-y-4">
    <div class="flex items-center justify-between animate-fade-up">
        <h1 class="text-3xl font-bold tracking-tight">{{ __('notify.title') }}</h1>
        <button wire:click="markAll" class="btn-ghost btn-sm"><x-lucide-check-check class="size-4" /> {{ __('notify.mark_all_read') }}</button>
    </div>

    <div x-data x-show="$store.push.supported && $store.push.state !== 'granted' && ! $store.push.subscribed" x-cloak class="card-yellow flex items-center gap-3 animate-fade-up">
        <x-lucide-bell-ring class="size-6 shrink-0" />
        <div class="flex-1">
            <p class="font-bold">{{ __('notify.enable_push') }}</p>
            <p class="text-sm opacity-75" x-text="$store.push.state === 'denied' ? @js(__('notify.push_denied')) : @js(__('notify.enable_push_body'))"></p>
        </div>
        <button class="btn-dark btn-sm" :disabled="$store.push.busy || $store.push.state === 'denied'" @click="$store.push.enable().then(() => $store.push.subscribed && toast(@js(__('notify.push_enabled'))))">{{ __('notify.enable') }}</button>
    </div>
    <p x-data x-show="! $store.push.supported && /iPhone|iPad/.test(navigator.userAgent)" x-cloak class="text-xs text-ink-60">{{ __('notify.push_ios') }}</p>

    <div class="card p-0! overflow-hidden">
        <ul class="divide-y divide-ink-5 stagger">
            @forelse ($items as $n)
                <li>
                    <button wire:click="open('{{ $n->id }}')" class="w-full flex items-start gap-3 px-4 py-3.5 text-left hover:bg-ink-3 transition {{ $n->read_at ? '' : 'bg-brand-soft/60' }}">
                        <span class="grid place-items-center size-10 rounded-2xl shrink-0 {{ $n->read_at ? 'bg-ink-5' : 'bg-brand' }}">
                            <x-dynamic-component :component="'lucide-'.($n->data['icon'] ?? 'bell')" class="size-5" />
                        </span>
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold">{{ $n->data['title'] ?? '' }}</p>
                            <p class="text-sm text-ink-60">{{ $n->data['body'] ?? '' }}</p>
                            <p class="text-xs text-ink-40 mt-0.5">{{ ago($n->created_at) }}</p>
                        </div>
                        @unless ($n->read_at)<span class="size-2.5 rounded-full bg-ink mt-2"></span>@endunless
                    </button>
                </li>
            @empty
                <li><x-empty icon="bell-off" :title="__('notify.empty')" /></li>
            @endforelse
        </ul>
    </div>
    {{ $items->links() }}
</div>
