<?php

namespace App\Livewire\Member;

use App\Domain\Wallet\WalletLedger;
use App\Domain\Wallet\WalletService;
use App\Enums\PaymentMethod;
use App\Models\FreePlayGrant;
use App\Models\TopupRequest;
use App\Models\WalletTransaction;
use App\Rules\BdPhone;
use App\Support\EmvQr;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.app')]
class Wallet extends Component
{
    use WithFileUploads, WithPagination;

    public string $amount = '';

    public string $method = 'bkash';

    public string $trxId = '';

    public string $sender = '';

    public $receipt;

    public function submit(WalletService $wallets): void
    {
        $this->validate([
            'amount' => ['required', 'numeric', 'min:10', 'max:100000'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'trxId' => ['nullable', 'string', 'max:60'],
            'sender' => ['nullable', new BdPhone],
            'receipt' => ['nullable', 'image', 'max:8192'],
        ]);

        $key = 'topup:'.auth()->id();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('trxId', __('ui.too_many_requests'));

            return;
        }
        RateLimiter::hit($key, 3600);

        try {
            $wallets->requestTopup(auth()->user(), (string) $this->amount, PaymentMethod::from($this->method), $this->trxId ?: null, $this->sender ?: null, $this->receipt);
        } catch (ValidationException $e) {
            $this->addError('trxId', $e->validator->errors()->first());

            return;
        }
        $this->reset('amount', 'trxId', 'sender', 'receipt');
        $this->dispatch('close-modal', name: 'topup');
        $this->dispatch('toast', message: __('wallet.request_sent'));
    }

    /** Bangla QR with the typed amount filled in (null until there is a valid amount). */
    private function qrPayload(): ?string
    {
        if ($this->method !== PaymentMethod::BanglaQr->value || ! is_numeric($this->amount) || (float) $this->amount < 10 || (float) $this->amount > 100000) {
            return null;
        }
        $payload = setting('payment.bangla_qr');

        return EmvQr::isValid($payload) ? EmvQr::parse($payload)->withAmount($this->amount) : null;
    }

    public function render(WalletLedger $ledger)
    {
        $user = auth()->user();

        return view('livewire.member.wallet', [
            'wallet' => $ledger->walletFor($user),
            'transactions' => WalletTransaction::query()->where('user_id', $user->id)->latest('id')->paginate(15),
            'pending' => TopupRequest::query()->where('user_id', $user->id)->latest()->limit(5)->get(),
            'grants' => FreePlayGrant::query()->usable()->where('user_id', $user->id)->get(),
            'methods' => PaymentMethod::forTopup(),
            'qrPayload' => $this->qrPayload(),
        ])->title(__('wallet.title'));
    }
}
