<?php

namespace App\Livewire\Admin;

use App\Domain\Finance\FinanceBook;
use App\Livewire\Admin\Concerns\StaffAction;
use App\Models\FinanceCategory;
use App\Models\FinancialAccount;
use App\Models\InventoryItem;
use App\Models\InventoryMovement;
use App\Support\Audit;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Inventory extends Component
{
    use StaffAction;

    public const CATEGORIES = ['racket', 'shuttlecock', 'net', 'light', 'extension', 'other'];

    public string $name = '';

    public string $category = 'shuttlecock';

    public int $quantity = 0;

    public int $lowStockAt = 0;

    public string $condition = 'new';

    public ?string $purchasedOn = null;

    public string $unitCost = '';

    public bool $recordExpense = false;

    public ?int $itemId = null;

    public string $moveType = 'out';

    public int $moveQty = 1;

    public string $note = '';

    public function mount(): void
    {
        $this->authorizeAny(['inventory.manage']);
    }

    public function create(FinanceBook $book): void
    {
        $this->validate([
            'name' => 'required|string|max:120', 'category' => 'required|in:'.implode(',', self::CATEGORIES),
            'quantity' => 'required|integer|min:0', 'lowStockAt' => 'integer|min:0', 'condition' => 'required|in:new,good,fair,damaged',
            'purchasedOn' => 'nullable|date', 'unitCost' => 'nullable|numeric|min:0',
        ]);
        DB::transaction(function () use ($book) {
            $item = InventoryItem::query()->create([
                'name' => $this->name, 'category' => $this->category, 'quantity' => $this->quantity, 'low_stock_at' => $this->lowStockAt,
                'condition' => $this->condition, 'purchased_on' => $this->purchasedOn, 'unit_cost' => $this->unitCost ?: null,
            ]);
            InventoryMovement::query()->create(['inventory_item_id' => $item->id, 'type' => 'in', 'quantity' => $this->quantity, 'quantity_after' => $this->quantity, 'cost' => $this->unitCost ?: null, 'note' => 'opening', 'created_by' => auth()->id()]);
            if ($this->recordExpense && $this->unitCost && $this->quantity && auth()->user()->can('finance.manage')) {
                $slug = in_array($this->category, ['racket', 'shuttlecock', 'net'], true) ? $this->category : 'other_expense';
                $book->record(['kind' => 'expense', 'direction' => 'out', 'amount' => Money::fromPaisa(Money::toPaisa($this->unitCost) * $this->quantity),
                    'financial_account_id' => FinancialAccount::forMethod('cash')->id, 'category_id' => FinanceCategory::query()->where('slug', $slug)->value('id'),
                    'note' => $this->name, 'source' => $item, 'entry_date' => $this->purchasedOn ?: now()->toDateString()]);
            }
            Audit::log('inventory.created', $item);
        });
        $this->reset('name', 'quantity', 'lowStockAt', 'unitCost', 'purchasedOn', 'recordExpense');
        $this->dispatch('close-modal', name: 'item');
        $this->dispatch('toast', message: __('ops.saved'));
    }

    public function askMove(int $id): void
    {
        $this->itemId = $id;
        $this->moveType = 'out';
        $this->moveQty = 1;
        $this->note = '';
        $this->dispatch('open-modal', name: 'move');
    }

    public function move(): void
    {
        $this->validate(['moveType' => 'required|in:in,out,damaged,lost,adjust', 'moveQty' => 'required|integer|min:0', 'note' => 'nullable|string|max:300']);
        DB::transaction(function () {
            $item = InventoryItem::query()->lockForUpdate()->findOrFail($this->itemId);
            $change = match ($this->moveType) {
                'in' => $this->moveQty, 'adjust' => $this->moveQty - $item->quantity, default => -$this->moveQty,
            };
            $after = max(0, $item->quantity + $change);
            $item->forceFill(['quantity' => $after])->save();
            InventoryMovement::query()->create(['inventory_item_id' => $item->id, 'type' => $this->moveType, 'quantity' => $change, 'quantity_after' => $after, 'note' => $this->note ?: null, 'created_by' => auth()->id()]);
            Audit::log('inventory.moved', $item, ['type' => $this->moveType, 'change' => $change, 'after' => $after], $this->note ?: null);
        });
        $this->dispatch('close-modal', name: 'move');
        $this->dispatch('toast', message: __('ops.saved'));
    }

    public function render()
    {
        return view('livewire.admin.inventory', [
            'items' => InventoryItem::query()->orderBy('category')->orderBy('name')->get(),
            'log' => $this->itemId ? InventoryMovement::query()->with('creator')->where('inventory_item_id', $this->itemId)->latest('id')->limit(10)->get() : collect(),
        ])->title(__('ops.inventory_title'));
    }
}
