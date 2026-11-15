@props(['model' => 'amount', 'label' => null, 'quick' => false])
@php $presets = $quick ? [30, 60, 100, 200, 500, 1000] : []; @endphp
<div x-data>
    <label class="label">{{ $label ?? __('wallet.amount') }}</label>
    <div class="relative">
        <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold">৳</span>
        <input wire:model="{{ $model }}" type="number" step="0.01" min="0" inputmode="decimal" class="input pl-9 num text-lg">
    </div>
    @error($model) <p class="field-error">{{ $message }}</p> @enderror
    @if ($presets)
        {{-- Quick amounts --}}
        <div class="mt-2 grid grid-cols-6 gap-1.5">
            @foreach ($presets as $quick)
                <button type="button" @click="$wire.set('{{ $model }}', '{{ $quick }}')"
                        class="h-10 rounded-xl text-sm font-semibold num ring-1 ring-ink-10 transition hover:ring-ink active:scale-95"
                        :class="String($wire.{{ $model }}) === '{{ $quick }}' && 'bg-ink text-paper ring-ink!'">{{ bn_digits($quick) }}</button>
            @endforeach
        </div>
    @endif
</div>
