<?php

namespace App\Domain\Wallet;

use App\Domain\Finance\FinanceBook;
use App\Domain\Notify\Notifier;
use App\Enums\PaymentMethod;
use App\Enums\WalletTxType;
use App\Models\FinancialAccount;
use App\Models\FreePlayGrant;
use App\Models\Refund;
use App\Models\TopupRequest;
use App\Models\User;
use App\Support\Audit;
use App\Support\ImageStore;
use App\Support\Money;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WalletService
{
    public function __construct(private WalletLedger $ledger, private FinanceBook $book, private Notifier $notifier) {}

    public function requestTopup(User $user, string $amount, PaymentMethod $method, ?string $trxId, ?string $sender, ?UploadedFile $receipt): TopupRequest
    {
        $trxId = $trxId ? strtoupper(trim($trxId)) : null;
        if ($method->isDigital() && ! $trxId) {
            throw ValidationException::withMessages(['trxId' => __('wallet.trx_required')]);
        }
        if ($trxId && TopupRequest::query()->where('method', $method)->where('trx_id', $trxId)->exists()) {
            throw ValidationException::withMessages(['trxId' => __('wallet.trx_duplicate')]);
        }

        $req = TopupRequest::query()->create([
            'user_id' => $user->id,
            'amount' => Money::fromPaisa(Money::toPaisa($amount)),
            'method' => $method,
            'trx_id' => $trxId,
            'sender_number' => $sender,
            'receipt_path' => $receipt ? ImageStore::store($receipt, 'receipts', 1600, 'local') : null,
            'status' => 'pending',
        ]);
        Audit::log('wallet.topup_requested', $req, ['amount' => $req->amount, 'method' => $method->value]);
        $this->notifier->toStaffWith('topup.verify', __('notify.topup_pending_title'), __('notify.topup_pending_body', ['name' => $user->name, 'amount' => taka($req->amount)]), route('admin.topups'));

        return $req;
    }

    public function approveTopup(TopupRequest $req, User $actor): void
    {
        abort_unless($actor->can('topup.verify'), 403);

        DB::transaction(function () use ($req, $actor) {
            $req = TopupRequest::query()->lockForUpdate()->findOrFail($req->id);
            if ($req->status !== 'pending') {
                throw ValidationException::withMessages(['topup' => __('wallet.already_reviewed')]);
            }
            $tx = $this->ledger->credit($req->user, WalletTxType::Deposit, $req->amount, 'topup:'.$req->id, [
                'method' => $req->method->value, 'reference' => $req->trx_id, 'source' => $req,
                'actor_id' => $req->user_id, 'approver_id' => $actor->id,
            ]);
            $this->book->record([
                'kind' => 'wallet_topup', 'direction' => 'in', 'amount' => $req->amount,
                'financial_account_id' => FinancialAccount::forMethod($req->method->value)->id,
                'party' => $req->user->name, 'reference' => $req->trx_id, 'source' => $req,
                'idempotency_key' => 'topup:'.$req->id, 'approved_by' => $actor->id,
            ]);
            $req->forceFill(['status' => 'approved', 'reviewed_by' => $actor->id, 'reviewed_at' => now(), 'wallet_transaction_id' => $tx->id])->save();
            Audit::log('wallet.topup_approved', $req, ['amount' => $req->amount]);
        });

        $this->notifier->send($req->user, __('notify.topup_ok_title'), __('notify.topup_ok_body', ['amount' => taka($req->amount)]), route('wallet'));
    }

    public function rejectTopup(TopupRequest $req, User $actor, string $note): void
    {
        abort_unless($actor->can('topup.verify'), 403);
        $updated = TopupRequest::query()->whereKey($req->id)->where('status', 'pending')
            ->update(['status' => 'rejected', 'reviewed_by' => $actor->id, 'reviewed_at' => now(), 'review_note' => $note]);
        if (! $updated) {
            throw ValidationException::withMessages(['topup' => __('wallet.already_reviewed')]);
        }
        Audit::log('wallet.topup_rejected', $req, [], $note);
        $this->notifier->send($req->user, __('notify.topup_rejected_title'), $note, route('wallet'));
    }

    /** Manager receives cash at the desk and credits the member immediately. */
    public function cashDeposit(User $member, string $amount, User $actor, ?string $note, string $key): void
    {
        abort_unless($actor->can('payment.collect'), 403);
        DB::transaction(function () use ($member, $amount, $actor, $note, $key) {
            $tx = $this->ledger->credit($member, WalletTxType::Deposit, $amount, 'cash:'.$key, [
                'method' => 'cash', 'note' => $note, 'actor_id' => $actor->id, 'approver_id' => $actor->id,
            ]);
            $this->book->record([
                'kind' => 'wallet_topup', 'direction' => 'in', 'amount' => $tx->amount,
                'financial_account_id' => FinancialAccount::forMethod('cash')->id,
                'party' => $member->name, 'source' => $tx, 'idempotency_key' => 'cash:'.$key, 'approved_by' => $actor->id,
            ]);
            Audit::log('wallet.cash_deposit', $member, ['amount' => $tx->amount]);
        });
        $this->notifier->send($member, __('notify.topup_ok_title'), __('notify.topup_ok_body', ['amount' => taka($amount)]), route('wallet'));
    }

    public function adjust(User $member, string $direction, string $amount, string $reason, User $actor, string $key): void
    {
        abort_unless($actor->isAdmin(), 403);
        $tx = $this->ledger->post($member, WalletTxType::Adjustment, $direction, $amount, 'adjust:'.$key, [
            'method' => 'system', 'note' => $reason, 'actor_id' => $actor->id, 'approver_id' => $actor->id,
        ]);
        Audit::log('wallet.adjusted', $member, ['direction' => $direction, 'amount' => $tx->amount], $reason);
    }

    /**
     * Admin-only refund. "wallet": money credited back to the member's wallet.
     * "external": member's wallet balance paid out in cash/MFS from a club account.
     */
    public function refund(User $member, string $amount, string $destination, string $reason, User $actor, string $key, ?int $accountId = null, ?int $matchId = null, ?string $reference = null): Refund
    {
        abort_unless($actor->isAdmin(), 403);

        return DB::transaction(function () use ($member, $amount, $destination, $reason, $actor, $key, $accountId, $matchId, $reference) {
            if ($r = Refund::query()->where('idempotency_key', $key)->first()) {
                return $r;
            }
            $refund = Refund::query()->create([
                'user_id' => $member->id, 'amount' => Money::fromPaisa(Money::toPaisa($amount)), 'destination' => $destination,
                'financial_account_id' => $accountId, 'reference' => $reference, 'reason' => $reason, 'match_id' => $matchId,
                'idempotency_key' => $key, 'approved_by' => $actor->id,
            ]);

            $tx = $this->ledger->post($member, WalletTxType::Refund, $destination === 'wallet' ? 'credit' : 'debit', $refund->amount, 'refund:'.$refund->id, [
                'method' => $destination === 'wallet' ? 'wallet' : 'external', 'note' => $reason, 'reference' => $reference,
                'source' => $refund, 'actor_id' => $actor->id, 'approver_id' => $actor->id,
            ]);
            if ($destination === 'external') {
                $this->book->record([
                    'kind' => 'refund_payout', 'direction' => 'out', 'amount' => $refund->amount,
                    'financial_account_id' => $accountId ?? FinancialAccount::forMethod('cash')->id,
                    'party' => $member->name, 'reference' => $reference, 'note' => $reason, 'source' => $refund,
                    'idempotency_key' => 'refund:'.$refund->id, 'approved_by' => $actor->id,
                ]);
            }
            $refund->forceFill(['wallet_transaction_id' => $tx->id])->save();
            Audit::log('wallet.refunded', $member, ['amount' => $refund->amount, 'destination' => $destination], $reason);
            $this->notifier->send($member, __('notify.refund_title'), __('notify.refund_body', ['amount' => taka($refund->amount)]), route('wallet'));

            return $refund;
        });
    }

    public function grantFreePlay(User $member, string $reason, User $actor, ?int $matchId = null, ?string $expiresAt = null): FreePlayGrant
    {
        abort_unless($actor->isAdmin(), 403); // Managers can never waive fees
        $grant = FreePlayGrant::query()->create([
            'user_id' => $member->id, 'match_id' => $matchId, 'reason' => $reason,
            'granted_by' => $actor->id, 'expires_at' => $expiresAt,
        ]);
        Audit::log('wallet.free_play_granted', $member, ['grant_id' => $grant->id, 'match_id' => $matchId], $reason);
        $this->notifier->send($member, __('notify.free_play_title'), $reason, route('home'));

        return $grant;
    }

    public function revokeFreePlay(FreePlayGrant $grant, User $actor): void
    {
        abort_unless($actor->isAdmin(), 403);
        if ($grant->used_at) {
            throw ValidationException::withMessages(['grant' => __('wallet.grant_used')]);
        }
        $grant->forceFill(['revoked_at' => now()])->save();
        Audit::log('wallet.free_play_revoked', $grant->user, ['grant_id' => $grant->id]);
    }

    /** A usable grant that covers this match (specific match first, then "next match"). */
    public function grantFor(User $user, ?int $matchId): ?FreePlayGrant
    {
        return FreePlayGrant::query()->usable()->where('user_id', $user->id)
            ->where(fn ($q) => $q->whereNull('match_id')->when($matchId, fn ($w) => $w->orWhere('match_id', $matchId)))
            ->orderByRaw('case when match_id is null then 1 else 0 end')->first();
    }
}
