<?php

namespace App\Domain\Wallet;

use App\Enums\WalletTxType;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Support\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The only code allowed to change a wallet balance.
 * Every change is an immutable ledger row; duplicates are blocked by idempotency key.
 */
class WalletLedger
{
    public function walletFor(User $user): Wallet
    {
        return Wallet::query()->firstOrCreate(['user_id' => $user->id], ['balance' => 0]);
    }

    public function credit(User $user, WalletTxType $type, string $amount, string $key, array $meta = []): WalletTransaction
    {
        return $this->post($user, $type, 'credit', $amount, $key, $meta);
    }

    public function debit(User $user, WalletTxType $type, string $amount, string $key, array $meta = []): WalletTransaction
    {
        return $this->post($user, $type, 'debit', $amount, $key, $meta);
    }

    /**
     * @param  array{method?:string,reference?:string,note?:string,actor_id?:int,approver_id?:int,source?:Model,allow_negative?:bool}  $meta
     */
    public function post(User $user, WalletTxType $type, string $direction, string $amount, string $key, array $meta = []): WalletTransaction
    {
        $paisa = Money::toPaisa($amount);
        if ($paisa <= 0) {
            throw new InvalidArgumentException('Amount must be positive');
        }
        if (! in_array($direction, ['credit', 'debit'], true)) {
            throw new InvalidArgumentException('Bad direction');
        }

        return DB::transaction(function () use ($user, $type, $direction, $paisa, $key, $meta) {
            if ($existing = WalletTransaction::query()->where('idempotency_key', $key)->first()) {
                return $existing; // same request replayed – never post twice
            }

            $this->walletFor($user);
            $wallet = Wallet::query()->where('user_id', $user->id)->lockForUpdate()->first();
            $balance = Money::toPaisa($wallet->balance);
            $after = $direction === 'credit' ? $balance + $paisa : $balance - $paisa;

            if ($after < 0 && empty($meta['allow_negative'])) {
                throw new InsufficientBalance($user, Money::fromPaisa($paisa), Money::fromPaisa($balance));
            }

            $wallet->forceFill(['balance' => Money::fromPaisa($after)])->save();

            $source = $meta['source'] ?? null;

            return WalletTransaction::query()->create([
                'wallet_id' => $wallet->id,
                'user_id' => $user->id,
                'type' => $type,
                'direction' => $direction,
                'amount' => Money::fromPaisa($paisa),
                'balance_after' => Money::fromPaisa($after),
                'method' => $meta['method'] ?? null,
                'reference' => $meta['reference'] ?? null,
                'idempotency_key' => $key,
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
                'actor_id' => $meta['actor_id'] ?? auth()->id(),
                'approver_id' => $meta['approver_id'] ?? null,
                'note' => $meta['note'] ?? null,
            ]);
        }, 3);
    }

    public function canAfford(User $user, string $amount): bool
    {
        return Money::toPaisa($this->walletFor($user)->balance) >= Money::toPaisa($amount);
    }

    /** @return array<int, array{user_id:int, cached:string, ledger:string}> wallets whose cache ≠ ledger */
    public function reconcile(): array
    {
        $mismatches = [];
        Wallet::query()->each(function (Wallet $w) use (&$mismatches) {
            $credit = Money::sumToPaisa(WalletTransaction::query()->where('wallet_id', $w->id)->where('direction', 'credit')->sum('amount'));
            $debit = Money::sumToPaisa(WalletTransaction::query()->where('wallet_id', $w->id)->where('direction', 'debit')->sum('amount'));
            $ledger = $credit - $debit;
            if ($ledger !== Money::toPaisa($w->balance)) {
                $mismatches[] = ['user_id' => $w->user_id, 'cached' => (string) $w->balance, 'ledger' => Money::fromPaisa($ledger)];
            }
        });

        return $mismatches;
    }
}
