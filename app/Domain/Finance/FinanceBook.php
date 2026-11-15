<?php

namespace App\Domain\Finance;

use App\Enums\WalletTxType;
use App\Models\FinanceEntry;
use App\Models\FinancialAccount;
use App\Models\Fund;
use App\Models\Loan;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Support\Audit;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Club money. Account balances move only through finance_entries.
 * Wallet balances are a liability (money held for members), never income.
 * Income is recognised when a match/tournament fee is deducted from a wallet.
 */
class FinanceBook
{
    public function record(array $data): FinanceEntry
    {
        $paisa = Money::toPaisa($data['amount'] ?? 0);
        if ($paisa <= 0) {
            throw new InvalidArgumentException('Amount must be positive');
        }

        return DB::transaction(function () use ($data, $paisa) {
            if (! empty($data['idempotency_key']) && $e = FinanceEntry::query()->where('idempotency_key', $data['idempotency_key'])->first()) {
                return $e;
            }
            $source = $data['source'] ?? null;
            unset($data['source']);

            $entry = FinanceEntry::query()->create(array_merge([
                'entry_date' => now()->toDateString(),
                'created_by' => auth()->id(),
            ], $data, [
                'amount' => Money::fromPaisa($paisa),
                'source_type' => $source?->getMorphClass(),
                'source_id' => $source?->getKey(),
            ]));
            Audit::log('finance.recorded', $entry, ['kind' => $entry->kind, 'amount' => $entry->amount, 'direction' => $entry->direction]);

            return $entry;
        });
    }

    /** Corrections never edit or delete: post an equal and opposite entry. */
    public function reverse(FinanceEntry $entry, string $reason): FinanceEntry
    {
        if ($entry->reverses_id || FinanceEntry::query()->where('reverses_id', $entry->id)->exists()) {
            throw new InvalidArgumentException(__('finance.already_reversed'));
        }
        if ($entry->source_type !== null && $entry->kind === 'wallet_topup') {
            throw new InvalidArgumentException(__('finance.cannot_reverse_linked'));
        }

        $opposite = ['in' => 'out', 'out' => 'in'][$entry->direction] ?? null;
        $fundOpposite = ['allocate' => 'release', 'release' => 'allocate'][$entry->fund_direction] ?? null;

        $rev = $this->record([
            'kind' => $entry->kind,
            'financial_account_id' => $entry->financial_account_id,
            'direction' => $opposite,
            'amount' => $entry->amount,
            'category_id' => $entry->category_id,
            'fund_id' => $entry->fund_id,
            'fund_direction' => $fundOpposite,
            'loan_id' => $entry->loan_id,
            'party' => $entry->party,
            'note' => $reason,
            'reverses_id' => $entry->id,
            'approved_by' => auth()->id(),
        ]);
        Audit::log('finance.reversed', $entry, ['reversal_id' => $rev->id], $reason);

        return $rev;
    }

    public function accountBalance(FinancialAccount $account, ?CarbonInterface $until = null): int
    {
        $q = fn ($dir) => FinanceEntry::query()->where('financial_account_id', $account->id)->where('direction', $dir)
            ->when($until, fn ($w) => $w->whereDate('entry_date', '<=', $until->toDateString()))->sum('amount');

        return Money::toPaisa($account->opening_balance) + Money::sumToPaisa($q('in')) - Money::sumToPaisa($q('out'));
    }

    /** @return array<int, array{account: FinancialAccount, balance: int}> */
    public function accountBalances(): array
    {
        return FinancialAccount::query()->orderBy('id')->get()
            ->map(fn ($a) => ['account' => $a, 'balance' => $this->accountBalance($a)])->all();
    }

    public function walletLiability(): int
    {
        return Money::sumToPaisa(Wallet::query()->sum('balance'));
    }

    public function fundBalance(Fund $fund): int
    {
        $s = fn ($d) => Money::sumToPaisa(FinanceEntry::query()->where('fund_id', $fund->id)->where('fund_direction', $d)->sum('amount'));

        return $s('allocate') - $s('release');
    }

    public function fundsTotal(): int
    {
        return Fund::query()->get()->sum(fn ($f) => $this->fundBalance($f));
    }

    public function loanOutstanding(Loan $loan): int
    {
        $s = fn ($d) => Money::sumToPaisa(FinanceEntry::query()->where('loan_id', $loan->id)->where('direction', $d)->sum('amount'));

        // payable: money came in, repayments go out. receivable: lent out, recoveries come in.
        return $loan->direction === 'payable' ? $s('in') - $s('out') : $s('out') - $s('in');
    }

    public function loansTotal(string $direction): int
    {
        return Loan::query()->where('direction', $direction)->get()->sum(fn ($l) => $this->loanOutstanding($l));
    }

    /** Fee income recognised from wallets (match, daily and tournament fees, minus wallet refunds). */
    public function feeIncome(CarbonInterface $from, CarbonInterface $to): array
    {
        $sum = fn (WalletTxType $t, string $dir) => Money::sumToPaisa(WalletTransaction::query()
            ->where('type', $t)->where('direction', $dir)
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->sum('amount'));

        return [
            'match_fees' => $sum(WalletTxType::MatchFee, 'debit'),
            'day_fees' => $sum(WalletTxType::DayFee, 'debit'),
            'tournament_fees' => $sum(WalletTxType::TournamentFee, 'debit'),
            'refunds' => $sum(WalletTxType::Refund, 'credit'),
        ];
    }

    /** Signed totals by kind for entries in a date range (reversals net out automatically). */
    public function kindTotal(string $kind, CarbonInterface $from, CarbonInterface $to, ?int $categoryId = null): int
    {
        $base = FinanceEntry::query()->where('kind', $kind)
            ->onDates($from->toDateString(), $to->toDateString())
            ->when($categoryId, fn ($q) => $q->where('category_id', $categoryId));
        $in = Money::sumToPaisa((clone $base)->where('direction', 'in')->sum('amount'));
        $out = Money::sumToPaisa((clone $base)->where('direction', 'out')->sum('amount'));

        return $kind === 'expense' ? $out - $in : $in - $out;
    }

    public function summary(CarbonInterface $from, CarbonInterface $to): array
    {
        $fees = $this->feeIncome($from, $to);
        $otherIncome = $this->kindTotal('income', $from, $to);
        $income = $fees['match_fees'] + $fees['day_fees'] + $fees['tournament_fees'] - $fees['refunds'] + $otherIncome;
        $expense = $this->kindTotal('expense', $from, $to);

        $accounts = $this->accountBalances();
        $cash = array_sum(array_column($accounts, 'balance'));
        $liability = $this->walletLiability();
        $funds = $this->fundsTotal();

        return [
            'fees' => $fees,
            'other_income' => $otherIncome,
            'income' => $income,
            'expense' => $expense,
            'net' => $income - $expense,
            'accounts' => $accounts,
            'cash_total' => $cash,
            'wallet_liability' => $liability,
            'funds' => $funds,
            'loans_payable' => $this->loansTotal('payable'),
            'loans_receivable' => $this->loansTotal('receivable'),
            'available' => $cash - $liability - $funds,
        ];
    }
}
