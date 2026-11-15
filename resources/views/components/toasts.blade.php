<div x-data class="pointer-events-none fixed inset-x-0 top-0 z-[100] flex flex-col items-center gap-2 px-4 pt-[max(1rem,env(safe-area-inset-top))]"
     @if (session('toast')) x-init="$nextTick(() => toast(@js(session('toast'))))" @endif>
    <template x-for="t in $store.toasts.items" :key="t.id">
        <div x-transition:enter="transition duration-500 ease-[cubic-bezier(.16,1,.3,1)]"
             x-transition:enter-start="opacity-0 -translate-y-6 scale-95"
             x-transition:leave="transition duration-200" x-transition:leave-end="opacity-0 -translate-y-3"
             class="pointer-events-auto flex items-center gap-3 rounded-2xl bg-ink text-paper pl-3 pr-4 py-3 shadow-2xl max-w-sm w-full"
             @click="$store.toasts.remove(t.id)">
            <span class="grid place-items-center size-7 rounded-full shrink-0" :class="t.type === 'error' ? 'bg-paper text-ink' : 'bg-brand text-ink'">
                <template x-if="t.type === 'error'"><x-lucide-x class="size-4" stroke-width="3" /></template>
                <template x-if="t.type === 'demo'"><x-lucide-info class="size-4" stroke-width="3" /></template>
                <template x-if="t.type !== 'error' && t.type !== 'demo'"><x-lucide-check class="size-4" stroke-width="3" /></template>
            </span>
            <span class="text-sm font-medium" x-text="t.message"></span>
        </div>
    </template>
</div>
