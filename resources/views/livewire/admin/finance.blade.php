@php $p = fn (int $paisa) => taka($paisa / 100); @endphp
<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3 animate-fade-up">
        <h1 class="text-3xl font-bold tracking-tight">{{ __('finance.title') }}</h1>
        @if ($canManage)
            <div class="flex flex-wrap gap-2">
                <button wire:click="newEntry('income')" class="btn-primary btn-sm"><x-lucide-trending-up class="size-4" /> {{ __('finance.add_income') }}</button>
                <button wire:click="newEntry('expense')" class="btn-dark btn-sm"><x-lucide-trending-down class="size-4" /> {{ __('finance.add_expense') }}</button>
                <button wire:click="newEntry('transfer')" class="btn-outline btn-sm"><x-lucide-arrow-left-right class="size-4" /> {{ __('finance.transfer') }}</button>
            </div>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-2">
        @foreach (['overview' => 'overview', 'entries' => 'entries', 'accounts' => 'accounts', 'funds' => 'funds', 'loans' => 'loans'] as $k => $l)
            <button wire:click="$set('tab', '{{ $k }}')" class="chip {{ $tab === $k ? 'chip-active' : '' }}">{{ __('finance.'.$l) }}</button>
        @endforeach
        <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2 w-full sm:w-auto sm:ml-auto">
            <input type="date" wire:model.live="from" class="input h-10! text-sm sm:w-40!">
            <span class="text-ink-40">–</span>
            <input type="date" wire:model.live="to" class="input h-10! text-sm sm:w-40!">
        </div>
    </div>

    <div wire:key="tab-{{ $tab }}" class="animate-tab space-y-5">
    @if ($tab === 'overview')
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 stagger">
            <div class="card-yellow"><p class="text-sm opacity-70">{{ __('finance.income') }}</p><p class="text-2xl font-bold num mt-1">{{ $p($summary['income']) }}</p></div>
            <div class="card-dark"><p class="text-sm text-white/60">{{ __('finance.expense') }}</p><p class="text-2xl font-bold num mt-1">{{ $p($summary['expense']) }}</p></div>
            <div class="card"><p class="text-sm text-ink-60">{{ __('finance.net') }}</p><p class="text-2xl font-bold num mt-1">{{ $p($summary['net']) }}</p></div>
            <div class="card"><p class="text-sm text-ink-60">{{ __('finance.available') }}</p><p class="text-2xl font-bold num mt-1">{{ $p($summary['available']) }}</p><p class="text-[11px] text-ink-40">{{ __('finance.available_hint') }}</p></div>
        </div>
        <div class="grid lg:grid-cols-2 gap-4">
            <div class="card animate-fade-up">
                <p class="font-bold mb-3">{{ __('finance.income') }}</p>
                @foreach ([['finance.match_fees', $summary['fees']['match_fees']], ['finance.day_fees', $summary['fees']['day_fees']], ['finance.tournament_fees', $summary['fees']['tournament_fees']], ['finance.other_income', $summary['other_income']], ['finance.wallet_refunds', -$summary['fees']['refunds']]] as [$l, $v])
                    <div class="flex justify-between py-2 border-t border-ink-5 first:border-0 text-sm"><span>{{ __($l) }}</span><span class="font-semibold num">{{ $p($v) }}</span></div>
                @endforeach
            </div>
            <div class="card animate-fade-up">
                <p class="font-bold mb-3">{{ __('finance.accounts') }}</p>
                @foreach ($summary['accounts'] as $a)
                    <div class="flex justify-between py-2 border-t border-ink-5 first:border-0 text-sm"><span>{{ $a['account']->name }}</span><span class="font-semibold num">{{ $p($a['balance']) }}</span></div>
                @endforeach
                <div class="flex justify-between py-2 border-t-2 border-ink text-sm font-bold"><span>{{ __('finance.cash_total') }}</span><span class="num">{{ $p($summary['cash_total']) }}</span></div>
                <div class="flex justify-between py-2 text-sm"><span>− {{ __('finance.wallet_liability') }}</span><span class="num">{{ $p($summary['wallet_liability']) }}</span></div>
                <div class="flex justify-between py-2 text-sm"><span>− {{ __('finance.funds') }}</span><span class="num">{{ $p($summary['funds']) }}</span></div>
                <div class="flex justify-between py-2 text-sm text-ink-60"><span>{{ __('finance.loans_payable') }} / {{ __('finance.loans_receivable') }}</span><span class="num">{{ $p($summary['loans_payable']) }} / {{ $p($summary['loans_receivable']) }}</span></div>
            </div>
        </div>
        <p class="text-xs text-ink-60 flex gap-1.5"><x-lucide-info class="size-4 shrink-0" /> {{ __('wallet.liability_note') }} {{ __('finance.no_delete_note') }}</p>
    @elseif ($tab === 'entries')
        <div class="card p-0! overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="text-xs text-ink-40 text-left"><tr><th class="px-4 py-3">{{ __('finance.date') }}</th><th>{{ __('finance.category') }}</th><th>{{ __('finance.account') }}</th><th>{{ __('finance.party') }}</th><th class="text-right px-4">{{ __('wallet.amount') }}</th><th></th></tr></thead>
                <tbody class="divide-y divide-ink-5">
                    @forelse ($entries as $e)
                        @php $rev = isset($reversedIds[$e->id]); @endphp
                        <tr class="{{ $rev || $e->reverses_id ? 'text-ink-40' : '' }}">
                            <td class="px-4 py-2.5 num whitespace-nowrap">{{ bn_digits($e->entry_date->format('d/m/y')) }}</td>
                            <td class="py-2.5"><span class="font-medium">{{ $e->category?->name ?? __('finance.kind_'.$e->kind) }}</span>
                                @if ($e->fund) · {{ $e->fund->name }} ({{ __('finance.'.$e->fund_direction) }})@endif
                                @if ($e->loan) · {{ $e->loan->party }}@endif
                                @if ($e->reverses_id)<span class="badge-muted">{{ __('finance.reversal_of', ['id' => bn_digits($e->reverses_id)]) }}</span>@endif
                                <span class="block text-xs text-ink-40">{{ $e->note }}</span></td>
                            <td class="py-2.5">{{ $e->account?->name ?? '–' }}</td>
                            <td class="py-2.5">{{ $e->party }}@if ($e->receipt_path) <a href="{{ route('files.receipt', ['finance', $e->id]) }}" target="_blank"><x-lucide-paperclip class="inline size-3.5" /></a>@endif</td>
                            <td class="py-2.5 px-4 text-right font-bold num whitespace-nowrap">{{ $e->direction === 'out' ? '−' : ($e->direction === 'in' ? '+' : '') }}{{ taka($e->amount) }}</td>
                            <td class="pr-3">@if ($canManage && ! $rev && ! $e->reverses_id && $e->kind !== 'wallet_topup' && $e->kind !== 'refund_payout')
                                <button wire:click="reverse({{ $e->id }})" wire:confirm="{{ __('finance.reverse') }}?" class="btn-ghost btn-sm" title="{{ __('finance.reverse') }}"><x-lucide-undo-2 class="size-4" /></button>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty icon="receipt-text" :title="__('finance.no_entries')" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $entries->links() }}
    @elseif ($tab === 'accounts')
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3 stagger">
            @foreach ($summary['accounts'] as $a)
                <div class="card lift">
                    <span class="grid place-items-center size-10 rounded-xl bg-ink-5 mb-3"><x-dynamic-component :component="'lucide-'.['cash' => 'banknote', 'bank' => 'landmark', 'mfs' => 'smartphone'][$a['account']->type]" class="size-5" /></span>
                    <p class="font-semibold">{{ $a['account']->name }}</p>
                    <p class="text-xs text-ink-40">{{ __('finance.type_'.$a['account']->type) }} {{ $a['account']->details }}</p>
                    <p class="text-2xl font-bold num mt-2">{{ $p($a['balance']) }}</p>
                </div>
            @endforeach
            @if ($canManage)
                <button wire:click="open('account')" class="card border-2 border-dashed border-ink-10 ring-0! grid place-items-center text-ink-60 hover:text-ink hover:border-ink transition"><span class="flex items-center gap-2"><x-lucide-plus class="size-5" /> {{ __('finance.new_account') }}</span></button>
            @endif
        </div>
        @if ($canManage)<button wire:click="open('category')" class="btn-ghost btn-sm"><x-lucide-tags class="size-4" /> {{ __('finance.new_category') }}</button>@endif
    @elseif ($tab === 'funds')
        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-3 stagger">
            @foreach ($funds as $f)
                <div class="card">
                    <p class="font-bold">{{ $f['fund']->name }}</p>
                    <p class="text-xs text-ink-60">{{ $f['fund']->purpose }}</p>
                    <p class="text-2xl font-bold num mt-2">{{ $p($f['balance']) }}</p>
                    @if ($f['fund']->target)
                        @php $pct = min(100, round($f['balance'] / max(1, \App\Support\Money::toPaisa($f['fund']->target)) * 100)); @endphp
                        <div class="h-2 rounded-full bg-ink-10 mt-2 overflow-hidden"><div class="h-full bg-brand transition-all duration-700" style="width: {{ $pct }}%"></div></div>
                        <p class="text-xs text-ink-40 mt-1 num">{{ bn_digits($pct) }}% · {{ __('finance.target') }} {{ taka($f['fund']->target) }}</p>
                    @endif
                </div>
            @endforeach
        </div>
        @if ($canManage)
            <div class="flex gap-2"><button wire:click="open('fund')" class="btn-outline btn-sm"><x-lucide-plus class="size-4" /> {{ __('finance.new_fund') }}</button>
                <button wire:click="newEntry('fund')" class="btn-dark btn-sm"><x-lucide-piggy-bank class="size-4" /> {{ __('finance.allocate') }} / {{ __('finance.release') }}</button></div>
        @endif
    @else
        <div class="card p-0! divide-y divide-ink-5">
            @forelse ($loans as $l)
                <div class="flex items-center gap-3 px-5 py-3">
                    <span class="{{ $l['loan']->direction === 'payable' ? 'badge-black' : 'badge-yellow' }}">{{ __('finance.loan_'.$l['loan']->direction) }}</span>
                    <div class="flex-1"><p class="font-semibold">{{ $l['loan']->party }}</p><p class="text-xs text-ink-40">{{ __('finance.principal') }} {{ taka($l['loan']->principal) }} · {{ bn_digits($l['loan']->opened_on->format('d/m/Y')) }}</p></div>
                    <div class="text-right"><p class="text-xs text-ink-60">{{ __('finance.outstanding') }}</p><p class="font-bold num">{{ $p($l['outstanding']) }}</p></div>
                </div>
            @empty
                <x-empty icon="hand-coins" :title="__('finance.no_entries')" />
            @endforelse
        </div>
        @if ($canManage)
            <div class="flex gap-2"><button wire:click="open('loan')" class="btn-outline btn-sm"><x-lucide-plus class="size-4" /> {{ __('finance.new_loan') }}</button>
                <button wire:click="newEntry('loan')" class="btn-dark btn-sm"><x-lucide-hand-coins class="size-4" /> {{ __('finance.repay') }}</button></div>
        @endif
    @endif

    </div>

    @if ($canManage)
        <x-modal name="entry" :title="__('finance.kind_'.$kind)">
            <form wire:submit="saveEntry" class="space-y-3">
                <x-money-input />
                @if (in_array($kind, ['income', 'expense']))
                    <select wire:model="categoryId" class="input"><option value="">{{ __('finance.category') }}</option>
                        @foreach ($categories->where('type', $kind) as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select>
                    @error('categoryId') <p class="field-error">{{ $message }}</p> @enderror
                @endif
                @if ($kind === 'fund')
                    <select wire:model="fundId" class="input"><option value="">{{ __('finance.fund') }}</option>@foreach ($funds as $f)<option value="{{ $f['fund']->id }}">{{ $f['fund']->name }}</option>@endforeach</select>
                    <div class="grid grid-cols-2 gap-2">@foreach (['allocate', 'release'] as $d)<button type="button" wire:click="$set('fundDirection', '{{ $d }}')" class="h-11 rounded-2xl font-semibold ring-1 {{ $fundDirection === $d ? 'bg-ink text-paper ring-ink' : 'ring-ink-10' }}">{{ __('finance.'.$d) }}</button>@endforeach</div>
                @else
                    <select wire:model="accountId" class="input"><option value="">{{ $kind === 'transfer' ? __('finance.transfer_from') : __('finance.account') }}</option>@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
                    @error('accountId') <p class="field-error">{{ $message }}</p> @enderror
                @endif
                @if ($kind === 'transfer')
                    <select wire:model="toAccountId" class="input"><option value="">{{ __('finance.transfer_to') }}</option>@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
                    @error('toAccountId') <p class="field-error">{{ $message }}</p> @enderror
                @endif
                @if ($kind === 'loan')
                    <select wire:model="loanId" class="input"><option value="">{{ __('finance.loans') }}</option>@foreach ($loans as $l)<option value="{{ $l['loan']->id }}">{{ $l['loan']->party }} ({{ __('finance.loan_'.$l['loan']->direction) }})</option>@endforeach</select>
                    <div class="grid grid-cols-2 gap-2">@foreach (['in' => 'inflow', 'out' => 'outflow'] as $d => $l)<button type="button" wire:click="$set('loanFlow', '{{ $d }}')" class="h-11 rounded-2xl font-semibold ring-1 {{ $loanFlow === $d ? 'bg-ink text-paper ring-ink' : 'ring-ink-10' }}">{{ __('finance.'.$l) }}</button>@endforeach</div>
                @endif
                <div class="grid grid-cols-2 gap-2">
                    <input wire:model="party" class="input" placeholder="{{ __('finance.party') }}">
                    <input wire:model="reference" class="input" placeholder="{{ __('finance.reference') }}">
                </div>
                <input wire:model="date" type="date" class="input">
                <input wire:model="note" class="input" placeholder="{{ __('finance.note') }}">
                <label class="flex items-center gap-2 text-sm text-ink-60"><x-lucide-paperclip class="size-4" /> {{ __('finance.receipt') }} <input wire:model="receipt" type="file" class="text-xs"></label>
                <button class="btn-primary w-full"><x-lucide-loader-circle wire:loading wire:target="saveEntry" class="size-5 animate-spin" /> {{ __('ui.save') }}</button>
            </form>
        </x-modal>
        <x-modal name="new-account" :title="__('finance.new_account')">
            <form wire:submit="createAccount" class="space-y-3">
                <input wire:model="name" class="input" placeholder="{{ __('finance.account_name') }}">
                <select wire:model="type" class="input">@foreach (['cash', 'bank', 'mfs'] as $t)<option value="{{ $t }}">{{ __('finance.type_'.$t) }}</option>@endforeach</select>
                <input wire:model="extra" class="input" placeholder="{{ __('finance.details') }}">
                <x-money-input :label="__('finance.opening_balance')" />
                <button class="btn-dark w-full">{{ __('ui.save') }}</button>
            </form>
        </x-modal>
        <x-modal name="new-fund" :title="__('finance.new_fund')">
            <form wire:submit="createFund" class="space-y-3">
                <input wire:model="name" class="input" placeholder="{{ __('finance.fund_name') }}">
                <input wire:model="extra" class="input" placeholder="{{ __('finance.purpose') }}">
                <x-money-input :label="__('finance.target')" />
                <button class="btn-dark w-full">{{ __('ui.save') }}</button>
            </form>
        </x-modal>
        <x-modal name="new-loan" :title="__('finance.new_loan')">
            <form wire:submit="createLoan" class="space-y-3">
                <div class="grid grid-cols-2 gap-2">@foreach (['payable', 'receivable'] as $d)<button type="button" wire:click="$set('type', '{{ $d }}')" class="h-11 rounded-2xl text-sm font-semibold ring-1 {{ $type === $d ? 'bg-ink text-paper ring-ink' : 'ring-ink-10' }}">{{ __('finance.loan_'.$d) }}</button>@endforeach</div>
                <input wire:model="party" class="input" placeholder="{{ __('finance.party') }}">
                @error('party') <p class="field-error">{{ $message }}</p> @enderror
                <x-money-input :label="__('finance.principal')" />
                <select wire:model="accountId" class="input"><option value="">{{ __('finance.account') }}</option>@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach</select>
                <input wire:model="note" class="input" placeholder="{{ __('finance.note') }}">
                <button class="btn-dark w-full">{{ __('ui.save') }}</button>
            </form>
        </x-modal>
        <x-modal name="new-category" :title="__('finance.new_category')">
            <form wire:submit="createCategory" class="space-y-3">
                <div class="grid grid-cols-2 gap-2">@foreach (['income', 'expense'] as $d)<button type="button" wire:click="$set('type', '{{ $d }}')" class="h-11 rounded-2xl font-semibold ring-1 {{ $type === $d ? 'bg-ink text-paper ring-ink' : 'ring-ink-10' }}">{{ __('finance.'.$d) }}</button>@endforeach</div>
                <input wire:model="name" class="input" placeholder="{{ __('finance.category') }}">
                <button class="btn-dark w-full">{{ __('ui.save') }}</button>
            </form>
        </x-modal>
    @endif
</div>
