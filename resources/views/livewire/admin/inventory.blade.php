<div class="space-y-5">
    <div class="flex items-end justify-between animate-fade-up">
        <h1 class="text-3xl font-bold tracking-tight">{{ __('ops.inventory_title') }}</h1>
        <button x-data @click="$dispatch('open-modal', 'item')" class="btn-primary btn-sm"><x-lucide-plus class="size-4" /> {{ __('ops.new_item') }}</button>
    </div>
    @php $icons = ['racket' => 'dumbbell', 'shuttlecock' => 'feather', 'net' => 'grid-3x3', 'light' => 'lightbulb', 'extension' => 'plug-zap', 'other' => 'package']; @endphp
    <div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-3 stagger">
        @forelse ($items as $i)
            <div class="card lift {{ $i->isLow() ? 'ring-2! ring-brand!' : '' }}" wire:key="i-{{ $i->id }}">
                <div class="flex items-start gap-3">
                    <span class="grid place-items-center size-11 rounded-2xl {{ $i->isLow() ? 'bg-brand' : 'bg-ink-5' }} shrink-0">
                        @if ($i->category === 'shuttlecock')<x-icon.shuttle class="size-5" />@else<x-dynamic-component :component="'lucide-'.$icons[$i->category]" class="size-5" />@endif
                    </span>
                    <div class="flex-1 min-w-0">
                        <p class="font-bold truncate">{{ $i->name }}</p>
                        <p class="text-xs text-ink-60">{{ __('ops.cat_'.$i->category) }} · {{ __('ops.cond_'.$i->condition) }}@if ($i->unit_cost) · {{ taka($i->unit_cost) }}@endif</p>
                    </div>
                    <p class="text-3xl font-bold num">{{ bn_digits($i->quantity) }}</p>
                </div>
                <div class="flex items-center justify-between mt-3">
                    @if ($i->isLow())<span class="badge-black"><x-lucide-triangle-alert class="size-3 text-brand" /> {{ __('ops.low_stock') }}</span>@else<span></span>@endif
                    <button wire:click="askMove({{ $i->id }})" class="btn-outline btn-sm"><x-lucide-arrow-up-down class="size-4" /> {{ __('ops.movement') }}</button>
                </div>
            </div>
        @empty
            <div class="card sm:col-span-2 xl:col-span-3"><x-empty icon="package" :title="__('ops.no_items')" /></div>
        @endforelse
    </div>

    <x-modal name="item" :title="__('ops.new_item')">
        <form wire:submit="create" class="space-y-3">
            <input wire:model="name" class="input" placeholder="{{ __('ops.item_name') }}">
            @error('name') <p class="field-error">{{ $message }}</p> @enderror
            <div class="grid grid-cols-2 gap-2">
                <select wire:model="category" class="input">@foreach (\App\Livewire\Admin\Inventory::CATEGORIES as $c)<option value="{{ $c }}">{{ __('ops.cat_'.$c) }}</option>@endforeach</select>
                <select wire:model="condition" class="input">@foreach (['new', 'good', 'fair', 'damaged'] as $c)<option value="{{ $c }}">{{ __('ops.cond_'.$c) }}</option>@endforeach</select>
                <div><label class="label">{{ __('ops.quantity') }}</label><input wire:model="quantity" type="number" min="0" class="input"></div>
                <div><label class="label">{{ __('ops.low_stock_at') }}</label><input wire:model="lowStockAt" type="number" min="0" class="input"></div>
                <div><label class="label">{{ __('ops.unit_cost') }}</label><input wire:model="unitCost" type="number" step="0.01" class="input"></div>
                <div><label class="label">{{ __('ops.purchased_on') }}</label><input wire:model="purchasedOn" type="date" class="input"></div>
            </div>
            @can('finance.manage')<label class="flex items-center gap-2 text-sm"><input type="checkbox" wire:model="recordExpense" class="size-4 accent-black"> {{ __('ops.record_expense') }}</label>@endcan
            <button class="btn-primary w-full">{{ __('ui.save') }}</button>
        </form>
    </x-modal>
    <x-modal name="move" :title="__('ops.movement')">
        <form wire:submit="move" class="space-y-3">
            <div class="grid grid-cols-3 gap-2">
                @foreach (['in', 'out', 'damaged', 'lost', 'adjust'] as $t)
                    <button type="button" wire:click="$set('moveType', '{{ $t }}')" class="min-h-11 px-2 rounded-2xl text-xs font-semibold ring-1 {{ $moveType === $t ? 'bg-ink text-paper ring-ink' : 'ring-ink-10' }} {{ $t === 'adjust' ? 'col-span-2' : '' }}">{{ __('ops.move_'.$t) }}</button>
                @endforeach
            </div>
            <input wire:model="moveQty" type="number" min="0" class="input num text-lg">
            <input wire:model="note" class="input" placeholder="{{ __('finance.note') }}">
            <button class="btn-dark w-full">{{ __('ui.save') }}</button>
            @if ($log->isNotEmpty())
                <div class="pt-2"><p class="label">{{ __('ops.log') }}</p>
                    @foreach ($log as $l)<p class="text-xs py-1 border-t border-ink-5 flex justify-between"><span>{{ __('ops.move_'.$l->type) }} {{ $l->note }} · {{ $l->creator?->name }}</span><span class="num">{{ $l->quantity > 0 ? '+' : '' }}{{ bn_digits($l->quantity) }} → {{ bn_digits($l->quantity_after) }}</span></p>@endforeach
                </div>
            @endif
        </form>
    </x-modal>
</div>
