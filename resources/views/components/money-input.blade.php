@props(['model' => 'amount', 'label' => null])
<div>
    <label class="label">{{ $label ?? __('wallet.amount') }}</label>
    <div class="relative">
        <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold">৳</span>
        <input wire:model="{{ $model }}" type="number" step="0.01" min="0" inputmode="decimal" class="input pl-9 num text-lg">
    </div>
    @error($model) <p class="field-error">{{ $message }}</p> @enderror
</div>
