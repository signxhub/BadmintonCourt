<?php

namespace App\Livewire\Admin;

use App\Domain\Wallet\WalletLedger;
use App\Domain\Wallet\WalletService;
use App\Livewire\Admin\Concerns\StaffAction;
use App\Models\FinancialAccount;
use App\Models\FreePlayGrant;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Support\Phone;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.admin')]
class Wallets extends Component
{
    use StaffAction;

    #[Url]
    public ?int $member = null;

    public string $search = '';

    public string $amount = '';

    public string $note = '';

    public string $direction = 'credit';

    public string $destination = 'wallet';

    public ?int $accountId = null;

    public ?string $expiresAt = null;

    /** Prevents double posting when a button is pressed twice. */
    public string $formKey = '';

    public function mount(): void
    {
        $this->authorizeAny(['payment.collect']);
        $this->formKey = (string) Str::uuid();
    }

    public function choose(int $id): void
    {
        $this->member = $id;
        $this->reset('search');
    }

    public function open(string $modal): void
    {
        $this->reset('amount', 'note', 'expiresAt');
        $this->direction = 'credit';
        $this->destination = 'wallet';
        $this->formKey = (string) Str::uuid();
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: $modal);
    }

    /** Cash form pre-filled with what the member owes (negative balance). */
    public function settleDue(): void
    {
        $balance = (float) ($this->m()->wallet?->balance ?? 0);
        $this->open('cash');
        if ($balance < 0) {
            $this->amount = number_format(abs($balance), 2, '.', '');
            $this->note = __('wallet.settle_due_note');
        }
    }

    private function m(): User
    {
        return User::query()->findOrFail($this->member);
    }

    private function money(bool $noteRequired): bool
    {
        $this->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'note' => [$noteRequired ? 'required' : 'nullable', 'string', 'max:300'],
        ]);

        return true;
    }

    public function cash(WalletService $w): void
    {
        $this->money(false) && $this->attempt(fn () => $w->cashDeposit($this->m(), (string) $this->amount, auth()->user(), $this->note ?: null, $this->formKey), 'wallet.cash_deposited') && $this->dispatch('close-modal', name: 'cash');
    }

    public function adjust(WalletService $w): void
    {
        $this->money(true) && $this->attempt(fn () => $w->adjust($this->m(), $this->direction, (string) $this->amount, $this->note, auth()->user(), $this->formKey), 'wallet.adjusted') && $this->dispatch('close-modal', name: 'adjust');
    }

    public function refund(WalletService $w): void
    {
        $this->money(true) && $this->attempt(fn () => $w->refund($this->m(), (string) $this->amount, $this->destination, $this->note, auth()->user(), $this->formKey, $this->accountId), 'wallet.refunded') && $this->dispatch('close-modal', name: 'refund');
    }

    public function freePlay(WalletService $w): void
    {
        $this->validate(['note' => ['required', 'string', 'max:300'], 'expiresAt' => ['nullable', 'date', 'after:now']]);
        $this->attempt(fn () => $w->grantFreePlay($this->m(), $this->note, auth()->user(), null, $this->expiresAt), 'wallet.granted') && $this->dispatch('close-modal', name: 'freeplay');
    }

    public function revoke(int $grantId, WalletService $w): void
    {
        $this->attempt(fn () => $w->revokeFreePlay(FreePlayGrant::query()->findOrFail($grantId), auth()->user()), 'wallet.revoked');
    }

    public function render(WalletLedger $ledger)
    {
        $member = $this->member ? User::query()->find($this->member) : null;

        return view('livewire.admin.wallets', [
            'selected' => $member,
            'wallet' => $member ? $ledger->walletFor($member) : null,
            'transactions' => $member ? WalletTransaction::query()->with('actor')->where('user_id', $member->id)->latest('id')->limit(30)->get() : collect(),
            'grants' => $member ? FreePlayGrant::query()->usable()->where('user_id', $member->id)->get() : collect(),
            'results' => strlen($this->search) >= 2 ? User::query()->with('wallet')
                ->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('phone', 'like', '%'.Phone::asciiDigits($this->search).'%'))->limit(8)->get() : collect(),
            'accounts' => FinancialAccount::query()->where('is_active', true)->get(),
        ])->title(__('wallet.wallets_title'));
    }
}
