<div class="space-y-5">
    <div class="animate-fade-up">
        <h1 class="text-3xl font-extrabold tracking-tight">{{ __('ui.texts_title') }}</h1>
        <p class="text-ink-60 mt-1">{{ __('ui.texts_subtitle') }}</p>
    </div>

    <div class="card p-3! flex flex-col lg:flex-row gap-3 animate-fade-up">
        <div class="relative flex-1">
            <x-lucide-search class="absolute left-4 top-1/2 -translate-y-1/2 size-5 text-ink-40" />
            <input wire:model.live.debounce.250ms="q" placeholder="{{ __('ui.search') }}…" class="input pl-12">
        </div>
        <div class="flex gap-2 items-center overflow-x-auto">
            @foreach (\App\Livewire\Admin\Texts::GROUPS as $g)
                <button wire:click="$set('group', '{{ $g }}')" class="chip shrink-0 {{ $group === $g ? 'chip-active' : '' }}">{{ __('ui.texts_group_'.$g) }}</button>
            @endforeach
            <button wire:click="$toggle('onlyEdited')" class="chip shrink-0 {{ $onlyEdited ? 'chip-active' : '' }}">
                <x-lucide-pencil class="size-4" /> {{ __('ui.only_edited') }} <span class="num">({{ bn_digits($editedCount) }})</span>
            </button>
        </div>
    </div>

    <p class="text-xs text-ink-60 flex items-center gap-1.5"><x-lucide-info class="size-4" /> {{ __('ui.texts_placeholder_note') }}</p>

    <div class="card p-0! overflow-hidden">
        <ul class="divide-y divide-ink-5">
            @forelse ($rows as $row)
                <li wire:key="t-{{ $group }}-{{ $row['key'] }}" class="px-4 py-3 {{ $editing === $row['key'] ? 'bg-brand-soft' : 'hover:bg-ink-3' }} transition">
                    @if ($editing === $row['key'])
                        <form wire:submit="save" class="space-y-2 animate-fade-in">
                            <p class="text-xs font-mono text-ink-40">{{ $row['key'] }}</p>
                            <textarea wire:model="value" rows="2" class="input h-auto! py-3" autofocus></textarea>
                            <p class="text-xs text-ink-60">{{ __('ui.default') }}: {{ $row['default'] }}</p>
                            <div class="flex gap-2">
                                <button class="btn-dark btn-sm"><x-lucide-check class="size-4" /> {{ __('ui.save') }}</button>
                                <button type="button" wire:click="$set('editing', null)" class="btn-ghost btn-sm">{{ __('ui.cancel') }}</button>
                            </div>
                        </form>
                    @else
                        <div class="flex items-center gap-3">
                            <button wire:click="edit('{{ $row['key'] }}')" class="flex-1 min-w-0 text-left">
                                <p class="text-xs font-mono text-ink-40 truncate">{{ $row['key'] }}</p>
                                <p class="font-medium">{{ $row['current'] ?? $row['default'] }}</p>
                                @if ($row['current'] !== null)
                                    <p class="text-xs text-ink-40 line-through truncate">{{ $row['default'] }}</p>
                                @endif
                            </button>
                            @if ($row['current'] !== null)
                                <span class="badge-yellow shrink-0">{{ __('ui.edited') }}</span>
                                <button wire:click="resetText('{{ $row['key'] }}')" class="btn-icon shrink-0" title="{{ __('ui.reset') }}"><x-lucide-undo-2 class="size-4" /></button>
                            @else
                                <x-lucide-pencil class="size-4 text-ink-40 shrink-0" />
                            @endif
                        </div>
                    @endif
                </li>
            @empty
                <li><x-empty icon="search-x" :title="__('ui.none_found')" /></li>
            @endforelse
        </ul>
    </div>
</div>
