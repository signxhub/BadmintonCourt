@props(['model' => 'pin', 'length' => 4, 'submit' => null, 'lengthExpr' => null])
{{-- Big, thumb-friendly numeric keypad. Works with a physical keyboard too. --}}
<div x-data="pinPad({ model: @js($model), length: {{ $lengthExpr ?? (int) $length }}, submit: @js($submit) })"
     @if ($lengthExpr) x-effect="length = {{ $lengthExpr }}" @endif
     @keydown.window="onKey($event)" @pin-error.window="error()" @pin-clear.window="clear()"
     {{ $attributes->class('select-none') }}>
    <div class="flex justify-center gap-3 mb-7 md:mb-5" :class="shaking && 'animate-shake'">
        <template x-for="i in length" :key="i">
            <span class="size-4 rounded-full transition-all duration-300 ease-[cubic-bezier(.34,1.56,.64,1)]"
                  :class="value.length >= i ? 'bg-ink scale-110' : 'bg-ink-10 scale-90'"></span>
        </template>
    </div>
    <div class="grid grid-cols-3 gap-3 md:gap-2 max-w-[18rem] md:max-w-[14.5rem] mx-auto">
        @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $d)
            <button type="button" @click="press({{ $d }})"
                    class="h-16 md:h-12 rounded-2xl md:rounded-xl text-2xl md:text-xl font-semibold num bg-ink-3 ring-1 ring-ink-5 transition duration-150 active:scale-90 hover:bg-ink-5"
                    :class="pressed === {{ $d }} && 'bg-brand! ring-brand!'">{{ bn_digits($d) }}</button>
        @endforeach
        <span></span>
        <button type="button" @click="press(0)"
                class="h-16 md:h-12 rounded-2xl md:rounded-xl text-2xl md:text-xl font-semibold num bg-ink-3 ring-1 ring-ink-5 transition duration-150 active:scale-90 hover:bg-ink-5"
                :class="pressed === 0 && 'bg-brand! ring-brand!'">{{ bn_digits(0) }}</button>
        <button type="button" @click="backspace()" aria-label="Delete"
                class="h-16 md:h-12 rounded-2xl md:rounded-xl grid place-items-center transition active:scale-90 hover:bg-ink-5">
            <x-lucide-delete class="size-7" />
        </button>
    </div>
</div>
