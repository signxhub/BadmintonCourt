<?php

namespace App\Domain\Reports;

use App\Domain\Finance\FinanceBook;
use App\Models\FinanceEntry;
use App\Models\FinancialAccount;
use App\Models\GameMatch;
use App\Models\InventoryItem;
use App\Models\Refund;
use App\Models\User;
use App\Models\WalletTransaction;
use App\Support\Money;
use Carbon\CarbonInterface;

/** Builds tabular reports shared by the PDF and Excel exports. */
class ReportBuilder
{
    public const TYPES = ['income_expense', 'matches', 'payments', 'refunds', 'liability', 'reconciliation', 'inventory'];

    public function __construct(private FinanceBook $book) {}

    /** @return array{title:string, columns:array<string>, rows:array<array>, totals:?array} */
    public function build(string $type, CarbonInterface $from, CarbonInterface $to, ?int $userId = null, ?string $filter = null): array
    {
        $range = [$from->copy()->startOfDay(), $to->copy()->endOfDay()];
        $t = fn ($v) => Money::fromPaisa(is_int($v) ? $v : Money::toPaisa((string) $v));

        return match ($type) {
            'income_expense' => (function () use ($from, $to, $t, $filter) {
                $rows = FinanceEntry::query()->with(['category', 'account'])->whereIn('kind', ['income', 'expense'])
                    ->when($filter, fn ($q) => $q->where('kind', $filter))
                    ->onDates($from->toDateString(), $to->toDateString())->orderBy('entry_date')->get()
                    ->map(fn ($e) => [$e->entry_date->format('d/m/Y'), __('finance.kind_'.$e->kind), $e->category?->name, $e->account?->name, $e->party, $e->note,
                        ($e->direction === 'in' ? '' : '-').$e->amount]);
                $s = $this->book->summary($from, $to);
                $fees = [[$from->format('d/m/Y').'–'.$to->format('d/m/Y'), __('finance.match_fees'), '', __('wallet.title'), '', '', $t($s['fees']['match_fees'])],
                    ['', __('finance.day_fees'), '', __('wallet.title'), '', '', $t($s['fees']['day_fees'])],
                    ['', __('finance.tournament_fees'), '', __('wallet.title'), '', '', $t($s['fees']['tournament_fees'])],
                    ['', __('finance.wallet_refunds'), '', __('wallet.title'), '', '', '-'.$t($s['fees']['refunds'])]];

                return ['title' => __('finance.report_income_expense'),
                    'columns' => [__('finance.date'), __('finance.kind_income').'/'.__('finance.kind_expense'), __('finance.category'), __('finance.account'), __('finance.party'), __('finance.note'), __('wallet.amount')],
                    'rows' => array_merge($fees, $rows->all()),
                    'totals' => [__('finance.income') => $t($s['income']), __('finance.expense') => $t($s['expense']), __('finance.net') => $t($s['net'])]];
            })(),
            'matches' => (function () use ($range, $userId) {
                $rows = GameMatch::query()->with(['activePlayers.user', 'games', 'tournament'])->whereBetween('created_at', $range)
                    ->when($userId, fn ($q) => $q->whereHas('players', fn ($p) => $p->where('user_id', $userId)))->orderBy('id')->get()
                    ->map(fn ($m) => ['#'.$m->id, $m->created_at->format('d/m/Y H:i'), $m->tournament?->name ?? '–', $m->status->label(),
                        $m->activePlayers->where('team', 1)->map(fn ($p) => $p->user->name)->implode(', '),
                        $m->activePlayers->where('team', 2)->map(fn ($p) => $p->user->name)->implode(', '),
                        $m->games->map(fn ($g) => $g->team1_score.'-'.$g->team2_score)->implode(' '),
                        $m->fee_snapshot]);

                return ['title' => __('finance.report_matches'), 'columns' => ['#', __('finance.date'), __('tournament.title'), __('tournament.status'), __('match.team_a'), __('match.team_b'), __('match.points'), __('match.fee')],
                    'rows' => $rows->all(), 'totals' => [__('match.matches') => (string) $rows->count()]];
            })(),
            'payments' => (function () use ($range, $userId, $filter) {
                $q = WalletTransaction::query()->with('user')->whereBetween('created_at', $range)
                    ->when($userId, fn ($w) => $w->where('user_id', $userId))->when($filter, fn ($w) => $w->where('type', $filter))->orderBy('id');
                $rows = $q->get()->map(fn ($x) => [$x->created_at->format('d/m/Y H:i'), $x->user->name, $x->type->label(),
                    $x->method ? __('wallet.method_'.$x->method) : '', $x->reference, ($x->isCredit() ? '' : '-').$x->amount, $x->balance_after]);

                return ['title' => __('finance.report_payments'), 'columns' => [__('finance.date'), __('ui.nav_members'), __('finance.type_filter'), __('wallet.method'), __('finance.reference'), __('wallet.amount'), __('wallet.balance_after')],
                    'rows' => $rows->all(), 'totals' => null];
            })(),
            'refunds' => (function () use ($range, $userId) {
                $rows = Refund::query()->with(['user', 'approver'])->whereBetween('created_at', $range)->when($userId, fn ($w) => $w->where('user_id', $userId))->get()
                    ->map(fn ($r) => [$r->created_at->format('d/m/Y'), $r->user->name, $r->destination === 'wallet' ? __('wallet.refund_to_wallet') : __('wallet.refund_external'), $r->reason, $r->approver?->name, $r->amount]);

                return ['title' => __('finance.report_refunds'), 'columns' => [__('finance.date'), __('ui.nav_members'), __('finance.type_filter'), __('ui.reason'), __('ui.role_admin'), __('wallet.amount')],
                    'rows' => $rows->all(), 'totals' => [__('finance.total') => Money::fromPaisa($rows->sum(fn ($r) => Money::toPaisa($r[5])))]];
            })(),
            'liability' => (function () {
                $rows = User::query()->with('wallet')->whereHas('wallet', fn ($q) => $q->where('balance', '!=', 0))->orderBy('name')->get()
                    ->map(fn ($u) => [$u->name, $u->phone, $u->wallet->balance]);

                return ['title' => __('finance.report_liability'), 'columns' => [__('ui.full_name'), __('ui.phone'), __('wallet.balance')],
                    'rows' => $rows->all(), 'totals' => [__('finance.wallet_liability') => Money::fromPaisa($this->book->walletLiability())]];
            })(),
            'reconciliation' => (function () use ($from, $to) {
                $rows = FinancialAccount::query()->get()->map(function ($a) use ($from, $to) {
                    $opening = $this->book->accountBalance($a, $from->copy()->subDay());
                    $in = Money::sumToPaisa(FinanceEntry::query()->where('financial_account_id', $a->id)->where('direction', 'in')->onDates($from->toDateString(), $to->toDateString())->sum('amount'));
                    $out = Money::sumToPaisa(FinanceEntry::query()->where('financial_account_id', $a->id)->where('direction', 'out')->onDates($from->toDateString(), $to->toDateString())->sum('amount'));

                    return [$a->name, Money::fromPaisa($opening), Money::fromPaisa($in), Money::fromPaisa($out), Money::fromPaisa($opening + $in - $out)];
                });

                return ['title' => __('finance.report_reconciliation'), 'columns' => [__('finance.account'), __('finance.opening'), __('finance.inflow'), __('finance.outflow'), __('finance.closing')],
                    'rows' => $rows->all(), 'totals' => [__('finance.wallet_liability') => Money::fromPaisa($this->book->walletLiability())]];
            })(),
            'inventory' => (function () {
                $rows = InventoryItem::query()->orderBy('category')->orderBy('name')->get()
                    ->map(fn ($i) => [$i->name, __('ops.cat_'.$i->category), (string) $i->quantity, __('ops.cond_'.$i->condition), $i->unit_cost, $i->isLow() ? __('ops.low_stock') : '']);

                return ['title' => __('finance.report_inventory'), 'columns' => [__('ops.item_name'), __('ops.category'), __('ops.quantity'), __('ops.condition'), __('ops.unit_cost'), ''],
                    'rows' => $rows->all(), 'totals' => null];
            })(),
        };
    }
}
