<?php

namespace Tests\Feature;

use App\Domain\Finance\FinanceBook;
use App\Domain\Wallet\InsufficientBalance;
use App\Domain\Wallet\WalletLedger;
use App\Domain\Wallet\WalletService;
use App\Enums\PaymentMethod;
use App\Enums\WalletTxType;
use App\Models\FinancialAccount;
use App\Models\WalletTransaction;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Concerns\ClubFixtures;
use Tests\TestCase;

class WalletTest extends TestCase
{
    use ClubFixtures;

    public function test_ledger_is_idempotent_and_balances_reconcile(): void
    {
        $u = $this->makeUser();
        $ledger = app(WalletLedger::class);
        $ledger->credit($u, WalletTxType::Deposit, '100', 'k1');
        $ledger->credit($u, WalletTxType::Deposit, '100', 'k1'); // replay
        $ledger->debit($u, WalletTxType::MatchFee, '30', 'k2');

        $this->assertSame('70.00', $ledger->walletFor($u)->balance);
        $this->assertSame(2, WalletTransaction::query()->count());
        $this->assertSame([], $ledger->reconcile());
    }

    public function test_debit_beyond_balance_is_refused(): void
    {
        $u = $this->makeUser();
        $this->expectException(InsufficientBalance::class);
        app(WalletLedger::class)->debit($u, WalletTxType::MatchFee, '30', 'k');
    }

    public function test_ledger_rows_cannot_be_edited_or_deleted(): void
    {
        $u = $this->makeUser();
        $tx = app(WalletLedger::class)->credit($u, WalletTxType::Deposit, '50', 'k');
        $tx->amount = '5000';
        $this->assertFalse($tx->save());
        $this->assertFalse($tx->delete());
        $this->assertSame('50.00', $tx->fresh()->amount);
    }

    public function test_topup_request_approval_credits_wallet_and_club_account(): void
    {
        $member = $this->makeUser();
        $manager = $this->makeUser('manager');
        $manager->givePermissionTo('topup.verify');
        $svc = app(WalletService::class);

        $req = $svc->requestTopup($member, '500', PaymentMethod::Bkash, 'abc123', '01711111111', null);
        $this->assertSame('ABC123', $req->trx_id);

        $svc->approveTopup($req, $manager);
        $this->assertSame('500.00', $member->fresh()->wallet->balance);
        $this->assertSame('approved', $req->fresh()->status);

        $s = app(FinanceBook::class)->summary(today(), today());
        $this->assertSame(50000, $s['cash_total']);
        $this->assertSame(50000, $s['wallet_liability']);
        $this->assertSame(0, $s['income']); // a deposit is not income
        $this->assertSame(0, $s['available']);

        // Second approval of the same request is impossible.
        $this->expectException(ValidationException::class);
        $svc->approveTopup($req->fresh(), $manager);
    }

    public function test_duplicate_transaction_id_is_rejected(): void
    {
        $svc = app(WalletService::class);
        $svc->requestTopup($this->makeUser(), '100', PaymentMethod::Nagad, 'TX1', null, null);
        $this->expectException(ValidationException::class);
        $svc->requestTopup($this->makeUser(), '100', PaymentMethod::Nagad, 'tx1', null, null);
    }

    public function test_manager_cannot_refund_adjust_or_grant_free_play(): void
    {
        $manager = $this->makeUser('manager');
        $manager->givePermissionTo(collect(config('chapde.permissions'))->flatten()->all());
        $member = $this->makeUser();
        $svc = app(WalletService::class);

        foreach ([
            fn () => $svc->refund($member, '10', 'wallet', 'x', $manager, 'r1'),
            fn () => $svc->adjust($member, 'credit', '10', 'x', $manager, 'a1'),
            fn () => $svc->grantFreePlay($member, 'x', $manager),
        ] as $fn) {
            try {
                $fn();
                $this->fail('Manager should be refused');
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }
        $this->assertSame('0.00', app(WalletLedger::class)->walletFor($member)->balance);
    }

    public function test_refund_is_posted_once(): void
    {
        $admin = $this->staff();
        $member = $this->makeUser();
        $svc = app(WalletService::class);
        $svc->refund($member, '30', 'wallet', 'court light failed', $admin, 'same-key');
        $svc->refund($member, '30', 'wallet', 'court light failed', $admin, 'same-key');
        $this->assertSame('30.00', $member->fresh()->wallet->balance);
    }

    public function test_external_refund_pays_out_from_account(): void
    {
        $admin = $this->staff();
        $member = $this->makeUser();
        $svc = app(WalletService::class);
        $svc->cashDeposit($member, '200', $admin, null, 'dep');
        $svc->refund($member, '200', 'external', 'leaving club', $admin, 'out');

        $s = app(FinanceBook::class)->summary(today(), today());
        $this->assertSame('0.00', $member->fresh()->wallet->balance);
        $this->assertSame(0, $s['cash_total']);
        $this->assertSame(0, $s['wallet_liability']);
    }

    public function test_income_and_expense_entries_count_in_todays_summary(): void
    {
        $this->actingAs($this->staff());
        $book = app(FinanceBook::class);
        $cash = FinancialAccount::forMethod('cash')->id;
        $book->record(['kind' => 'income', 'direction' => 'in', 'amount' => '2000', 'financial_account_id' => $cash]);
        $e = $book->record(['kind' => 'expense', 'direction' => 'out', 'amount' => '500', 'financial_account_id' => $cash]);

        $s = $book->summary(today()->startOfMonth(), today());
        $this->assertSame(200000, $s['income']);
        $this->assertSame(50000, $s['expense']);
        $this->assertSame(150000, $s['cash_total']);

        $book->reverse($e, 'typo');
        $this->assertSame(0, $book->summary(today(), today())['expense']);
        $this->expectException(\InvalidArgumentException::class);
        $book->reverse($e->fresh(), 'again');
    }
}
