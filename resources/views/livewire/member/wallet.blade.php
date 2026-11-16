<div class="space-y-4">
    <div class="card-dark relative overflow-hidden animate-fade-up">
        <div aria-hidden="true" class="absolute -right-10 -top-12 size-44 rounded-full bg-brand/15"></div>
        <p class="relative text-white/60 text-sm flex items-center gap-1.5"><x-lucide-wallet class="size-4" /> {{ __('wallet.available_balance') }}</p>
        <p class="relative text-5xl font-bold mt-2 num {{ (float) $wallet->balance < 0 ? 'text-brand' : '' }}">{{ (float) $wallet->balance < 0 ? '-' : '' }}৳<span x-data x-countup="{{ abs((float) $wallet->balance) }}">{{ bn_digits(number_format(abs((float) $wallet->balance))) }}</span></p>
        @if ((float) $wallet->balance < 0)<p class="relative mt-1 text-sm text-brand flex items-center gap-1"><x-lucide-circle-alert class="size-4" /> {{ __('wallet.due_member', ['amount' => taka(abs((float) $wallet->balance))]) }}</p>@endif
        <button class="relative btn-primary mt-5" x-data @click="$dispatch('open-modal', 'topup')"><x-lucide-plus class="size-5" /> {{ __('wallet.request_topup') }}</button>
    </div>

    @foreach ($grants as $g)
        <div class="card-yellow flex items-center gap-3 animate-fade-up">
            <x-lucide-gift class="size-6 shrink-0" />
            <div><p class="font-bold">{{ __('wallet.free_play_active') }}</p><p class="text-sm opacity-75">{{ __('wallet.free_play_active_body') }} · {{ $g->reason }}</p></div>
        </div>
    @endforeach

    @if ($pending->where('status', 'pending')->isNotEmpty())
        <div class="card animate-fade-up">
            <h2 class="font-bold mb-2 flex items-center gap-2"><x-lucide-hourglass class="size-5" /> {{ __('wallet.pending_requests') }}</h2>
            @foreach ($pending->where('status', 'pending') as $r)
                <div class="flex items-center justify-between py-2 border-t border-ink-5 first:border-0 text-sm">
                    <span>{{ $r->method->label() }} · <span class="font-mono">{{ $r->trx_id }}</span></span>
                    <span class="font-bold num">{{ taka($r->amount) }}</span>
                </div>
            @endforeach
        </div>
    @endif

    <div class="card p-0! overflow-hidden animate-fade-up">
        <h2 class="font-bold px-5 pt-5 pb-2 flex items-center gap-2"><x-lucide-receipt-text class="size-5" /> {{ __('wallet.history') }}</h2>
        <ul class="divide-y divide-ink-5 stagger">
            @forelse ($transactions as $tx)
                <li class="flex items-center gap-3 px-5 py-3">
                    <span class="grid place-items-center size-10 rounded-2xl shrink-0 {{ $tx->isCredit() ? 'bg-brand' : 'bg-ink-5' }}">
                        @if ($tx->type === \App\Enums\WalletTxType::MatchFee)
                            <x-icon.shuttle class="size-5" />
                        @else
                            <x-dynamic-component :component="'lucide-'.$tx->type->icon()" class="size-5" />
                        @endif
                    </span>
                    <div class="flex-1 min-w-0">
                        <p class="font-medium truncate">{{ $tx->type->label() }}@if ($tx->note) <span class="text-ink-40 font-normal">· {{ $tx->note }}</span>@endif</p>
                        <p class="text-xs text-ink-40">{{ bn_digits($tx->created_at->format('d/m/Y h:i A')) }}@if ($tx->method) · {{ __('wallet.method_'.$tx->method) }}@endif</p>
                    </div>
                    <div class="text-right">
                        <p class="font-bold num {{ $tx->isCredit() ? '' : 'text-ink-60' }}">{{ $tx->signedAmount() }}</p>
                        <p class="text-[11px] text-ink-40 num">{{ taka($tx->balance_after) }}</p>
                    </div>
                </li>
            @empty
                <li><x-empty icon="receipt-text" :title="__('wallet.no_history')" /></li>
            @endforelse
        </ul>
        <div class="px-4 pb-4">{{ $transactions->links() }}</div>
    </div>

    <x-modal name="topup" :title="__('wallet.topup_title')">
        <form wire:submit="submit" class="space-y-4">
            <div class="grid grid-cols-4 gap-2">
                @foreach ($methods as $m)
                    <button type="button" wire:click="$set('method', '{{ $m->value }}')"
                            class="h-12 rounded-2xl text-sm font-semibold ring-1 transition active:scale-95 {{ $method === $m->value ? 'bg-ink text-paper ring-ink' : 'ring-ink-10' }}">{{ $m->label() }}</button>
                @endforeach
            </div>
            @if ($method === 'cash')
                <p class="rounded-2xl bg-brand-soft p-4 text-sm">{{ __('wallet.cash_hint') }}</p>
            @else
                @if ($method !== 'bangla_qr' && setting('payment.'.$method))
                    <div class="rounded-2xl bg-ink-3 p-4 flex items-center justify-between" x-data>
                        <div><p class="text-xs text-ink-60">{{ __('wallet.send_to') }}</p><p class="font-bold num text-lg">{{ setting('payment.'.$method) }}</p></div>
                        <button type="button" class="btn-icon" @click="navigator.clipboard.writeText(@js(setting('payment.'.$method))); toast('{{ __('ops.copied') }}')"><x-lucide-copy class="size-4" /></button>
                    </div>
                @endif
                <div>
                    <label class="label">{{ __('wallet.amount') }}</label>
                    <div class="relative"><span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold">৳</span>
                        <input @if ($method === 'bangla_qr') wire:model.live.debounce.400ms="amount" @else wire:model="amount" @endif type="number" inputmode="decimal" min="10" class="input pl-9 num text-lg"></div>
                    @error('amount') <p class="field-error">{{ $message }}</p> @enderror
                    {{-- Quick amounts --}}
                    <div class="mt-2 grid grid-cols-6 gap-1.5">
                        @foreach ([30, 60, 100, 200, 500, 1000] as $quick)
                            <button type="button" wire:click="$set('amount', '{{ $quick }}')"
                                    class="h-10 rounded-xl text-sm font-semibold num ring-1 transition active:scale-95 {{ (string) $amount === (string) $quick ? 'bg-ink text-paper ring-ink' : 'ring-ink-10 hover:ring-ink' }}">{{ bn_digits($quick) }}</button>
                        @endforeach
                    </div>
                </div>
                @if ($method === 'bangla_qr')
                    {{-- Dynamic Bangla QR: the amount is already inside, the payer just confirms --}}
                    <div class="rounded-3xl bg-ink-3 p-4 text-center" x-data="qrImage({ fileName: 'bangla-qr-{{ (int) $amount }}.png', caption: @js(is_numeric($amount) ? taka($amount) : ''), sub: @js(brand_name()) })" x-effect="draw(@js($qrPayload))">
                        @if ($qrPayload)
                            <img :src="png" x-show="png" alt="Bangla QR" class="mx-auto w-56 max-w-full rounded-2xl bg-paper ring-1 ring-ink-10 animate-pop [-webkit-touch-callout:default]" wire:key="qr-{{ md5($qrPayload) }}">
                            <p class="mt-3 text-2xl font-bold num">{{ taka($amount, 2) }}</p>
                            <p class="text-xs text-ink-60">{{ __('wallet.bangla_qr_scan') }}</p>
                            <button type="button" @click="save()" class="btn-dark btn-sm mt-3"><x-lucide-image-down class="size-4" /> {{ __('wallet.bangla_qr_save_image') }}</button>
                            <p class="text-[11px] text-ink-40 mt-2">{{ __('wallet.bangla_qr_save_hint') }}</p>
                        @else
                            <x-lucide-qr-code class="size-12 mx-auto text-ink-40" />
                            <p class="text-sm text-ink-60 mt-2">{{ __('wallet.bangla_qr_enter_amount') }}</p>
                        @endif
                    </div>
                @endif
                <div>
                    <label class="label">{{ __('wallet.trx_id') }}</label>
                    <input wire:model="trxId" class="input font-mono uppercase" autocomplete="off">
                    @error('trxId') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">{{ __('wallet.sender_number') }}</label>
                    <input type="tel" inputmode="numeric" maxlength="11" data-phone wire:model="sender" class="input num">
                </div>
                <div>
                    <label class="label">{{ __('wallet.receipt') }}</label>
                    <input wire:model="receipt" type="file" accept="image/*" class="block w-full text-sm file:mr-3 file:btn-dark file:btn-sm file:border-0">
                    @error('receipt') <p class="field-error">{{ $message }}</p> @enderror
                </div>
                <button class="btn-primary w-full"><x-lucide-loader-circle wire:loading wire:target="submit" class="size-5 animate-spin" /> {{ __('wallet.submit_request') }}</button>
            @endif
        </form>
    </x-modal>
</div>
