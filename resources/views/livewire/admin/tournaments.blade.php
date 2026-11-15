<div class="space-y-5">
    <div class="flex items-end justify-between animate-fade-up">
        <h1 class="text-3xl font-bold tracking-tight">{{ __('tournament.title') }}</h1>
        <button x-data @click="$dispatch('open-modal', 'create')" class="btn-primary btn-sm"><x-lucide-plus class="size-4" /> {{ __('tournament.create') }}</button>
    </div>
    <div class="grid md:grid-cols-2 xl:grid-cols-3 gap-4 stagger">
        @forelse ($tournaments as $t)
            <a href="{{ route('admin.tournaments.show', $t) }}" wire:navigate class="card lift">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-lg font-bold">{{ $t->name }}</p>
                    <span class="{{ $t->status->value === 'ongoing' ? 'badge-yellow' : 'badge-black' }}">{{ $t->status->label() }}</span>
                </div>
                <p class="text-sm text-ink-60 mt-1">{{ __('tournament.format_'.$t->format) }} · {{ bn_digits($t->teams_count) }} {{ __('tournament.teams') }}</p>
            </a>
        @empty
            <div class="card md:col-span-2 xl:col-span-3"><x-empty icon="trophy" :title="__('tournament.none')" /></div>
        @endforelse
    </div>

    <x-modal name="create" :title="__('tournament.create')" max-width="max-w-xl">
        <form wire:submit="create" class="space-y-3 max-h-[70vh] overflow-y-auto pr-1">
            <input wire:model="name" class="input" placeholder="{{ __('tournament.name') }}">
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
            <textarea wire:model="description" rows="2" class="input h-auto! py-3" placeholder="{{ __('tournament.description') }}"></textarea>
            <div><p class="label">{{ __('tournament.format') }}</p>
                <div class="grid grid-cols-3 gap-2">@foreach (['knockout', 'league', 'group_knockout'] as $f)<button type="button" wire:click="$set('format', '{{ $f }}')" class="min-h-11 rounded-2xl text-xs font-semibold ring-1 px-2 {{ $format === $f ? 'bg-ink text-paper ring-ink' : 'ring-ink-10' }}">{{ __('tournament.format_'.$f) }}</button>@endforeach</div></div>
            @if ($format === 'group_knockout')
                <div class="grid grid-cols-2 gap-2">
                    <div><label class="label">{{ __('tournament.groups_count') }}</label><input wire:model="groups_count" type="number" min="1" class="input"></div>
                    <div><label class="label">{{ __('tournament.advance_per_group') }}</label><input wire:model="advance_per_group" type="number" min="1" class="input"></div>
                </div>
            @endif
            <div><p class="label">{{ __('tournament.fee_mode') }}</p>
                <div class="grid grid-cols-3 gap-2">@foreach (['wallet', 'cash', 'free'] as $f)<button type="button" wire:click="$set('fee_mode', '{{ $f }}')" class="h-11 rounded-2xl text-xs font-semibold ring-1 {{ $fee_mode === $f ? 'bg-ink text-paper ring-ink' : 'ring-ink-10' }}">{{ __('tournament.fee_mode_'.$f) }}</button>@endforeach</div></div>
            @if ($fee_mode !== 'free')<x-money-input model="entry_fee" :label="__('tournament.entry_fee')" />@endif
            <div class="grid grid-cols-2 gap-2">
                <div><label class="label">{{ __('tournament.reg_start') }}</label><input wire:model="reg_start" type="date" class="input"></div>
                <div><label class="label">{{ __('tournament.reg_end') }}</label><input wire:model="reg_end" type="date" class="input"></div>
            </div>
            <div><label class="label">{{ __('tournament.max_teams') }}</label><input wire:model="max_teams" type="number" class="input"></div>
            <textarea wire:model="rules_text" rows="3" class="input h-auto! py-3" placeholder="{{ __('tournament.rules') }}"></textarea>
            <button class="btn-primary w-full">{{ __('tournament.create') }}</button>
        </form>
    </x-modal>
</div>
