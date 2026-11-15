<div class="space-y-5">
    <div class="flex items-end justify-between animate-fade-up">
        <h1 class="text-3xl font-bold tracking-tight">{{ __('ops.maintenance_title') }}</h1>
        <button x-data @click="$dispatch('open-modal', 'record')" class="btn-primary btn-sm"><x-lucide-plus class="size-4" /> {{ __('ops.new_record') }}</button>
    </div>
    <div class="{{ $mode ? 'card-dark' : 'card' }} space-y-3 animate-fade-up transition-colors duration-500">
        <div class="flex items-center gap-3">
            <x-lucide-construction class="size-7 {{ $mode ? 'text-brand' : '' }}" />
            <div class="flex-1"><p class="font-bold">{{ __('ops.maintenance_mode') }}</p><p class="text-sm opacity-60">{{ __('ops.maintenance_mode_help') }}</p></div>
            <button type="button" role="switch" class="switch" aria-checked="{{ $mode ? 'true' : 'false' }}" wire:click="$toggle('mode')"><span></span></button>
        </div>
        <input wire:model="message" class="input {{ $mode ? 'bg-white/10! text-paper ring-white/20!' : '' }}" placeholder="{{ __('ops.maintenance_message') }}">
        <button wire:click="saveMode" class="{{ $mode ? 'btn-primary' : 'btn-dark' }} btn-sm">{{ __('ui.save') }}</button>
    </div>
    <div class="card p-0! divide-y divide-ink-5">
        @forelse ($records as $r)
            <div class="flex items-center gap-3 px-5 py-3 {{ in_array($r->status, ['done', 'cancelled']) ? 'opacity-60' : '' }}">
                <span class="grid place-items-center size-10 rounded-xl bg-ink-5 shrink-0"><x-lucide-wrench class="size-5" /></span>
                <div class="flex-1 min-w-0">
                    <p class="font-semibold">{{ $r->title }} <span class="text-xs text-ink-40">· {{ __('ops.type_'.$r->type) }}</span></p>
                    <p class="text-xs text-ink-60">@if ($r->scheduled_for){{ bn_digits($r->scheduled_for->format('d/m/Y h:i A')) }} · @endif{{ $r->creator->name }}@if ($r->cost) · {{ taka($r->cost) }}@endif</p>
                    @if ($r->description)<p class="text-sm text-ink-80 mt-1">{{ $r->description }}</p>@endif
                </div>
                <span class="{{ $r->status === 'done' ? 'badge-black' : 'badge-yellow' }}">{{ __('ops.status_'.$r->status) }}</span>
                @if (in_array($r->status, ['scheduled', 'in_progress']))
                    @if ($r->status === 'scheduled')<button wire:click="setStatus({{ $r->id }}, 'in_progress')" class="btn-ghost btn-sm"><x-lucide-play class="size-4" /></button>@endif
                    <button wire:click="askDone({{ $r->id }})" class="btn-outline btn-sm"><x-lucide-check class="size-4" /> {{ __('ops.mark_done') }}</button>
                @endif
            </div>
        @empty
            <x-empty icon="wrench" :title="__('ops.no_records')" />
        @endforelse
    </div>

    <x-modal name="record" :title="__('ops.new_record')">
        <form wire:submit="create" class="space-y-3">
            <input wire:model="title" class="input" placeholder="{{ __('ops.title') }}">
            @error('title') <p class="field-error">{{ $message }}</p> @enderror
            <select wire:model="type" class="input">@foreach (\App\Livewire\Admin\Maintenance::TYPES as $t)<option value="{{ $t }}">{{ __('ops.type_'.$t) }}</option>@endforeach</select>
            <textarea wire:model="description" rows="3" class="input h-auto! py-3" placeholder="{{ __('ops.description') }}"></textarea>
            <div><label class="label">{{ __('ops.scheduled_for') }}</label><input wire:model="scheduledFor" type="datetime-local" class="input"></div>
            <button class="btn-primary w-full">{{ __('ui.save') }}</button>
        </form>
    </x-modal>
    <x-modal name="done" :title="__('ops.mark_done')">
        <form wire:submit="markDone" class="space-y-3">
            <x-money-input model="cost" :label="__('ops.cost')" />
            <button class="btn-dark w-full">{{ __('ui.confirm') }}</button>
        </form>
    </x-modal>
</div>
