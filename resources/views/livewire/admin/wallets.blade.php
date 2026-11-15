<div class="space-y-5">
    <h1 class="text-3xl font-bold tracking-tight animate-fade-up">{{ __('wallet.wallets_title') }}</h1>

    <div class="relative animate-fade-up">
        <x-lucide-search class="absolute left-4 top-1/2 -translate-y-1/2 size-5 text-ink-40" />
        <input wire:model.live.debounce.250ms="search" class="input pl-12" placeholder="{{ __('wallet.select_member') }} – {{ __('ui.search_placeholder') }}">
        @if ($results->isNotEmpty())
            <div class="absolute z-20 inset-x-0 mt-2 card p-2! shadow-xl animate-slide-down">
                @foreach ($results as $r)
                    <button wire:click="choose({{ $r->id }})" class="w-full flex items-center gap-3 rounded-xl px-3 py-2 hover:bg-ink-3 text-left">
                        <x-avatar :user="$r" size="size-9" />
                        <span class="flex-1"><span class="font-medium">{{ $r->name }}</span> <span class="text-xs text-ink-60 num">{{ bn_digits($r->phone) }}</span></span>
                        <span class="font-bold num">{{ taka($r->walletBalance()) }}</span>
                    </button>
                @endforeach
            </div>
        @endif
    </div>

    @if ($selected)
        <div class="grid lg:grid-cols-3 gap-5" wire:key="w-{{ $selected->id }}">
            <div class="space-y-4">
                <div class="card-dark animate-fade-up">
                    <div class="flex items-center gap-3">
                        <x-avatar :user="$selected" size="size-12" class="ring-0!" />
                        <div><p class="font-bold">{{ $selected->name }}</p><p class="text-xs text-white/60 num">{{ bn_digits($selected->phone) }}</p></div>
                    </div>
                    <p class="text-white/60 text-sm mt-5">{{ __('wallet.balance') }}</p>
                    <p class="text-4xl font-bold num {{ (float) $wallet->balance < 0 ? 'text-brand' : '' }}">{{ taka($wallet->balance, 2) }}</p>
                    @if ((float) $wallet->balance < 0)
                        <p class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-brand text-ink px-3 py-1 text-xs font-bold"><x-lucide-circle-alert class="size-3.5" /> {{ __('wallet.due', ['amount' => taka(abs((float) $wallet->balance))]) }}</p>
                    @endif
                </div>
                <div class="grid grid-cols-2 gap-2 animate-fade-up">
                    @can('payment.collect')
                        @if ((float) $wallet->balance < 0)
                            <button wire:click="settleDue" class="btn-dark col-span-2"><x-lucide-hand-coins class="size-5" /> {{ __('wallet.settle_due', ['amount' => taka(abs((float) $wallet->balance))]) }}</button>
                        @endif
                        <button wire:click="open('cash')" class="btn-primary col-span-2"><x-lucide-banknote class="size-5" /> {{ __('wallet.cash_deposit') }}</button>
                    @endcan
                    @if (auth()->user()->isAdmin())
                        <button wire:click="open('adjust')" class="btn-outline"><x-lucide-scale class="size-4" /> {{ __('wallet.adjustment') }}</button>
                        <button wire:click="open('refund')" class="btn-outline"><x-lucide-undo-2 class="size-4" /> {{ __('wallet.refund') }}</button>
                        <button wire:click="open('freeplay')" class="btn-outline col-span-2"><x-lucide-gift class="size-4" /> {{ __('wallet.grant_free_play') }}</button>
                    @endif
                </div>
                @if ($grants->isNotEmpty())
                    <div class="card animate-fade-up">
                        <p class="font-bold mb-2">{{ __('wallet.active_grants') }}</p>
                        @foreach ($grants as $g)
                            <div class="flex items-center gap-2 py-2 border-t border-ink-5 first:border-0 text-sm">
                                <x-lucide-gift class="size-4" /><span class="flex-1">{{ $g->reason }}@if ($g->expires_at) <span class="text-ink-40">· {{ bn_digits($g->expires_at->format('d/m/Y')) }}</span>@endif</span>
                                @if (auth()->user()->isAdmin())<button wire:click="revoke({{ $g->id }})" class="btn-ghost btn-sm">{{ __('wallet.revoke') }}</button>@endif
                            </div>
                        @endforeach
                    </div>
                @endif
                <p class="text-xs text-ink-60 flex gap-1.5"><x-lucide-info class="size-4 shrink-0" /> {{ __('wallet.liability_note') }}</p>
            </div>

            <div class="lg:col-span-2 card p-0! overflow-hidden animate-fade-up">
                <p class="font-bold px-5 pt-5 pb-2">{{ __('wallet.history') }}</p>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-ink-5">
                            @forelse ($transactions as $tx)
                                <tr>
                                    <td class="px-5 py-3"><p class="font-medium">{{ $tx->type->label() }}</p><p class="text-xs text-ink-40">{{ $tx->note }}</p></td>
                                    <td class="py-3 text-xs text-ink-60">{{ $tx->method ? __('wallet.method_'.$tx->method) : '' }}<br>{{ $tx->reference }}</td>
                                    <td class="py-3 text-xs text-ink-60">{{ bn_digits($tx->created_at->format('d/m/y h:i A')) }}<br>{{ $tx->actor?->name }}</td>
                                    <td class="py-3 px-5 text-right"><p class="font-bold num">{{ $tx->signedAmount() }}</p><p class="text-[11px] text-ink-40 num">{{ taka($tx->balance_after) }}</p></td>
                                </tr>
                            @empty
                                <tr><td><x-empty icon="receipt-text" :title="__('wallet.no_history')" /></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @else
        <div class="card"><x-empty icon="wallet" :title="__('wallet.select_member')" /></div>
    @endif

    <x-modal name="cash" :title="__('wallet.cash_deposit')">
        <form wire:submit="cash" class="space-y-3">
            <x-money-input quick />
            <input wire:model="note" class="input" placeholder="{{ __('finance.note') }}">
            <button class="btn-primary w-full">{{ __('ui.confirm') }}</button>
        </form>
    </x-modal>
    <x-modal name="adjust" :title="__('wallet.adjustment')">
        <form wire:submit="adjust" class="space-y-3">
            <div class="grid grid-cols-2 gap-2">
                @foreach (['credit' => 'adjust_add', 'debit' => 'adjust_deduct'] as $d => $l)
                    <button type="button" wire:click="$set('direction', '{{ $d }}')" class="h-11 rounded-2xl font-semibold ring-1 {{ $direction === $d ? 'bg-ink text-paper ring-ink' : 'ring-ink-10' }}">{{ __('wallet.'.$l) }}</button>
                @endforeach
            </div>
            <x-money-input quick />
            <input wire:model="note" class="input" placeholder="{{ __('ui.reason_placeholder') }}">
            @error('note') <p class="field-error">{{ $message }}</p> @enderror
            <button class="btn-dark w-full">{{ __('ui.confirm') }}</button>
        </form>
    </x-modal>
    <x-modal name="refund" :title="__('wallet.refund')">
        <form wire:submit="refund" class="space-y-3">
            <div class="grid grid-cols-1 gap-2">
                @foreach (['wallet' => 'refund_to_wallet', 'external' => 'refund_external'] as $d => $l)
                    <button type="button" wire:click="$set('destination', '{{ $d }}')" class="h-11 rounded-2xl font-semibold ring-1 text-sm {{ $destination === $d ? 'bg-ink text-paper ring-ink' : 'ring-ink-10' }}">{{ __('wallet.'.$l) }}</button>
                @endforeach
            </div>
            @if ($destination === 'external')
                <select wire:model="accountId" class="input">
                    <option value="">{{ __('wallet.refund_from_account') }}</option>
                    @foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach
                </select>
            @endif
            <x-money-input quick />
            <input wire:model="note" class="input" placeholder="{{ __('ui.reason_placeholder') }}">
            @error('note') <p class="field-error">{{ $message }}</p> @enderror
            <button class="btn-dark w-full">{{ __('ui.confirm') }}</button>
        </form>
    </x-modal>
    <x-modal name="freeplay" :title="__('wallet.grant_free_play')">
        <form wire:submit="freePlay" class="space-y-3">
            <p class="text-sm text-ink-60">{{ __('wallet.free_play_scope_next') }}</p>
            <input wire:model="note" class="input" placeholder="{{ __('ui.reason_placeholder') }}">
            @error('note') <p class="field-error">{{ $message }}</p> @enderror
            <div><label class="label">{{ __('wallet.expires_at') }}</label><input wire:model="expiresAt" type="date" class="input"></div>
            <button class="btn-primary w-full"><x-lucide-gift class="size-5" /> {{ __('wallet.grant_free_play') }}</button>
        </form>
    </x-modal>
</div>
