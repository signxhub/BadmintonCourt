<x-layouts.plain :title="__('ui.offline_title')">
    <x-empty icon="wifi-off" :title="__('ui.offline_title')" :body="__('ui.offline_body')">
        <button onclick="location.reload()" class="btn-dark mt-5"><x-lucide-rotate-cw class="size-4" /> {{ __('ui.retry') }}</button>
    </x-empty>
</x-layouts.plain>
