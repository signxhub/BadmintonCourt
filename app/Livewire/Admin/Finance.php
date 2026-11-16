<?php

namespace App\Livewire\Admin;

use App\Domain\Finance\FinanceBook;
use App\Livewire\Admin\Concerns\StaffAction;
use App\Models\FinanceCategory;
use App\Models\FinanceEntry;
use App\Models\FinancialAccount;
use App\Models\Fund;
use App\Models\Loan;
use App\Support\Audit;
use App\Support\ImageStore;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Finance extends Component
{
    use StaffAction, WithFileUploads, WithPagination;

    #[Url]
    public string $tab = 'overview';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    // Entry form
    public string $kind = 'expense';

    public string $amount = '';

    public ?int $accountId = null;

    public ?int $toAccountId = null;

    public ?int $categoryId = null;

    public ?int $fundId = null;

    public ?int $loanId = null;

    public string $fundDirection = 'allocate';

    public string $loanFlow = 'in';

    public string $party = '';

    public string $reference = '';

    public string $note = '';

    public string $date = '';

    public $receipt;

    // Create forms
    public string $name = '';

    public string $type = 'cash';

    public string $extra = '';

    public string $formKey = '';

    public function mount(): void
    {
        $this->authorizeAny(['finance.view', 'finance.manage']);
        $this->from = $this->from ?: now()->startOfMonth()->toDateString();
        $this->to = $this->to ?: now()->toDateString();
        $this->date = now()->toDateString();
        $this->formKey = (string) Str::uuid();
    }

    private function canManage(): void
    {
        $this->authorizeAny(['finance.manage']);
    }

    public function newEntry(string $kind): void
    {
        $this->canManage();
        $this->reset('amount', 'categoryId', 'fundId', 'loanId', 'party', 'reference', 'note', 'receipt', 'toAccountId');
        $this->kind = $kind;
        $this->date = now()->toDateString();
        $this->accountId = FinancialAccount::query()->where('method', 'cash')->value('id');
        $this->formKey = (string) Str::uuid();
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'entry');
    }

    public function saveEntry(FinanceBook $book): void
    {
        $this->canManage();
        $this->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'accountId' => [$this->kind === 'fund' ? 'nullable' : 'required', 'integer'],
            'categoryId' => [in_array($this->kind, ['income', 'expense'], true) ? 'required' : 'nullable', 'integer'],
            'toAccountId' => [$this->kind === 'transfer' ? 'required' : 'nullable', 'integer', 'different:accountId'],
            'fundId' => [$this->kind === 'fund' ? 'required' : 'nullable', 'integer'],
            'loanId' => [$this->kind === 'loan' ? 'required' : 'nullable', 'integer'],
            'receipt' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $receipt = $this->receipt ? ImageStore::store($this->receipt, 'finance', 1800, 'local') : null;
        $base = [
            'amount' => (string) $this->amount, 'entry_date' => $this->date, 'party' => $this->party ?: null,
            'reference' => $this->reference ?: null, 'note' => $this->note ?: null, 'receipt_path' => $receipt,
            'approved_by' => auth()->id(),
        ];

        $ok = $this->attempt(function () use ($book, $base) {
            DB::transaction(function () use ($book, $base) {
                match ($this->kind) {
                    'income', 'expense' => $book->record($base + [
                        'kind' => $this->kind, 'direction' => $this->kind === 'income' ? 'in' : 'out',
                        'financial_account_id' => $this->accountId, 'category_id' => $this->categoryId,
                        'idempotency_key' => 'fe:'.$this->formKey,
                    ]),
                    'transfer' => [
                        $book->record($base + ['kind' => 'transfer', 'direction' => 'out', 'financial_account_id' => $this->accountId, 'idempotency_key' => 'fe:'.$this->formKey.':out']),
                        $book->record($base + ['kind' => 'transfer', 'direction' => 'in', 'financial_account_id' => $this->toAccountId, 'idempotency_key' => 'fe:'.$this->formKey.':in']),
                    ],
                    'fund' => $book->record($base + ['kind' => 'fund', 'fund_id' => $this->fundId, 'fund_direction' => $this->fundDirection, 'idempotency_key' => 'fe:'.$this->formKey]),
                    'loan' => $book->record($base + ['kind' => 'loan', 'loan_id' => $this->loanId, 'direction' => $this->loanFlow, 'financial_account_id' => $this->accountId, 'idempotency_key' => 'fe:'.$this->formKey]),
                };
            });
        }, 'finance.recorded');
        if ($ok) {
            $this->dispatch('close-modal', name: 'entry');
        }
    }

    public function reverse(int $id, FinanceBook $book): void
    {
        $this->canManage();
        $this->attempt(fn () => $book->reverse(FinanceEntry::query()->findOrFail($id), __('finance.reversal_of', ['id' => $id])), 'finance.reversed');
    }

    public function open(string $modal): void
    {
        $this->canManage();
        $this->reset('name', 'extra', 'amount', 'note', 'party');
        $this->type = $modal === 'loan' ? 'payable' : ($modal === 'category' ? 'expense' : 'cash');
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'new-'.$modal);
    }

    public function createAccount(): void
    {
        $this->canManage();
        $this->validate(['name' => 'required|string|max:80', 'type' => 'required|in:cash,bank,mfs', 'amount' => 'nullable|numeric|min:0']);
        $a = FinancialAccount::query()->create(['name' => $this->name, 'type' => $this->type, 'details' => $this->extra ?: null, 'opening_balance' => $this->amount ?: 0]);
        Audit::log('finance.account_created', $a);
        $this->dispatch('close-modal', name: 'new-account');
        $this->dispatch('toast', message: __('finance.saved'));
    }

    public function createFund(): void
    {
        $this->canManage();
        $this->validate(['name' => 'required|string|max:100', 'amount' => 'nullable|numeric|min:0']);
        $f = Fund::query()->create(['name' => $this->name, 'purpose' => $this->extra ?: null, 'target' => $this->amount ?: null]);
        Audit::log('finance.fund_created', $f);
        $this->dispatch('close-modal', name: 'new-fund');
        $this->dispatch('toast', message: __('finance.saved'));
    }

    public function createLoan(FinanceBook $book): void
    {
        $this->canManage();
        $this->validate(['party' => 'required|string|max:150', 'amount' => 'required|numeric|min:1', 'type' => 'required|in:payable,receivable', 'accountId' => 'required|integer']);
        DB::transaction(function () use ($book) {
            $loan = Loan::query()->create(['direction' => $this->type, 'party' => $this->party, 'principal' => $this->amount, 'opened_on' => now(), 'note' => $this->note ?: null, 'created_by' => auth()->id()]);
            $book->record(['kind' => 'loan', 'loan_id' => $loan->id, 'direction' => $this->type === 'payable' ? 'in' : 'out', 'amount' => (string) $this->amount, 'financial_account_id' => $this->accountId, 'party' => $this->party, 'source' => $loan]);
        });
        $this->dispatch('close-modal', name: 'new-loan');
        $this->dispatch('toast', message: __('finance.saved'));
    }

    public function createCategory(): void
    {
        $this->canManage();
        $this->validate(['name' => 'required|string|max:80', 'type' => 'required|in:income,expense']);
        FinanceCategory::query()->create(['name' => $this->name, 'type' => $this->type]);
        $this->dispatch('close-modal', name: 'new-category');
        $this->dispatch('toast', message: __('finance.saved'));
    }

    public function render(FinanceBook $book)
    {
        $from = Carbon::parse($this->from);
        $to = Carbon::parse($this->to);

        return view('livewire.admin.finance', [
            'summary' => $book->summary($from, $to),
            'entries' => $this->tab === 'entries' ? FinanceEntry::query()->with(['account', 'category', 'creator', 'fund', 'loan'])
                ->onDates($from->toDateString(), $to->toDateString())->latest('entry_date')->latest('id')->paginate(25) : null,
            'reversedIds' => FinanceEntry::query()->whereNotNull('reverses_id')->pluck('reverses_id')->flip(),
            'accounts' => FinancialAccount::query()->where('is_active', true)->get(),
            'categories' => FinanceCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'funds' => Fund::query()->get()->map(fn ($f) => ['fund' => $f, 'balance' => $book->fundBalance($f)]),
            'loans' => Loan::query()->latest()->get()->map(fn ($l) => ['loan' => $l, 'outstanding' => $book->loanOutstanding($l)]),
            'canManage' => auth()->user()->can('finance.manage'),
        ])->title(__('finance.title'));
    }
}
