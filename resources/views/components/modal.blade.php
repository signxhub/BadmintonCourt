@props(['name', 'title' => null, 'maxWidth' => 'max-w-md'])
{{-- Open with $dispatch('open-modal', '{{ $name }}'), close with 'close-modal'.
     Teleported to <body> so no animated/transformed parent (page transitions,
     cards) can trap it under the bottom navigation bar. --}}
<div x-data="{ open: false }"
     @open-modal.window="if (($event.detail?.name ?? $event.detail) === '{{ $name }}') open = true"
     @close-modal.window="if (! ($event.detail?.name ?? $event.detail) || ($event.detail?.name ?? $event.detail) === '{{ $name }}') open = false"
     @keydown.escape.window="open = false">
    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-[120] flex items-end sm:items-center justify-center p-0 sm:p-4">
            <div x-show="open" x-transition.opacity.duration.300ms class="absolute inset-0 bg-ink/50 backdrop-blur-[2px]" @click="open = false"></div>
            <div x-show="open"
                 x-transition:enter="transition duration-500 ease-[cubic-bezier(.16,1,.3,1)]"
                 x-transition:enter-start="translate-y-full sm:translate-y-6 sm:opacity-0 sm:scale-95"
                 x-transition:leave="transition duration-200 ease-in"
                 x-transition:leave-end="translate-y-full sm:translate-y-4 sm:opacity-0"
                 class="relative w-full {{ $maxWidth }} max-h-[92dvh] overflow-y-auto overscroll-contain bg-paper rounded-t-3xl sm:rounded-3xl p-6 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-2xl">
                <div class="sm:hidden mx-auto -mt-2 mb-4 h-1.5 w-12 rounded-full bg-ink-10"></div>
                @if ($title)
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-bold">{{ $title }}</h3>
                        <button type="button" class="btn-icon -mr-2" @click="open = false"><x-lucide-x class="size-5" /></button>
                    </div>
                @endif
                {{ $slot }}
            </div>
        </div>
    </template>
</div>
