<?php

namespace App\Livewire\Admin;

use App\Domain\Finance\FinanceBook;
use App\Domain\Match\LiveFeed;
use App\Livewire\Admin\Concerns\StaffAction;
use App\Models\FinanceCategory;
use App\Models\FinancialAccount;
use App\Models\MaintenanceRecord;
use App\Support\Audit;
use App\Support\Settings;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Maintenance extends Component
{
    use StaffAction;

    public const TYPES = ['closure', 'net', 'light', 'electricity', 'cleaning', 'damage', 'other'];

    public bool $mode = false;

    public string $message = '';

    public string $title = '';

    public string $type = 'cleaning';

    public string $description = '';

    public ?string $scheduledFor = null;

    public ?int $doneId = null;

    public string $cost = '';

    public function mount(): void
    {
        $this->authorizeAny(['maintenance.manage']);
        $this->mode = (bool) setting('maintenance.enabled');
        $this->message = (string) setting('maintenance.message');
    }

    public function saveMode(Settings $settings, LiveFeed $feed): void
    {
        $settings->set('maintenance.enabled', $this->mode, auth()->id());
        $settings->set('maintenance.message', $this->message, auth()->id());
        Audit::log('maintenance.mode', null, ['enabled' => $this->mode, 'message' => $this->message]);
        $feed->publish();
        $this->dispatch('toast', message: __('ops.saved'));
    }

    public function create(): void
    {
        $this->validate(['title' => 'required|string|max:150', 'type' => 'required|in:'.implode(',', self::TYPES), 'description' => 'nullable|string|max:2000', 'scheduledFor' => 'nullable|date']);
        $r = MaintenanceRecord::query()->create(['title' => $this->title, 'type' => $this->type, 'description' => $this->description ?: null, 'scheduled_for' => $this->scheduledFor, 'created_by' => auth()->id()]);
        Audit::log('maintenance.created', $r);
        $this->reset('title', 'description', 'scheduledFor');
        $this->dispatch('close-modal', name: 'record');
        $this->dispatch('toast', message: __('ops.saved'));
    }

    public function setStatus(int $id, string $status): void
    {
        abort_unless(in_array($status, ['scheduled', 'in_progress', 'cancelled'], true), 422);
        MaintenanceRecord::query()->findOrFail($id)->forceFill(['status' => $status])->save();
    }

    public function askDone(int $id): void
    {
        $this->doneId = $id;
        $this->cost = '';
        $this->dispatch('open-modal', name: 'done');
    }

    public function markDone(FinanceBook $book): void
    {
        $this->validate(['cost' => 'nullable|numeric|min:0']);
        $r = MaintenanceRecord::query()->findOrFail($this->doneId);
        $entryId = null;
        if ($this->cost && (float) $this->cost > 0 && auth()->user()->can('finance.manage')) {
            $slug = match ($r->type) {
                'electricity' => 'electricity', 'cleaning' => 'cleaning', 'net' => 'net', default => 'repair'
            };
            $entryId = $book->record(['kind' => 'expense', 'direction' => 'out', 'amount' => (string) $this->cost,
                'financial_account_id' => FinancialAccount::forMethod('cash')->id, 'category_id' => FinanceCategory::query()->where('slug', $slug)->value('id'),
                'note' => $r->title, 'source' => $r])->id;
        }
        $r->forceFill(['status' => 'done', 'completed_at' => now(), 'cost' => $this->cost ?: null, 'finance_entry_id' => $entryId])->save();
        Audit::log('maintenance.done', $r, ['cost' => $this->cost]);
        $this->dispatch('close-modal', name: 'done');
        $this->dispatch('toast', message: __('ops.saved'));
    }

    public function render()
    {
        return view('livewire.admin.maintenance', [
            'records' => MaintenanceRecord::query()->with('creator')->orderByRaw("case when status in ('scheduled','in_progress') then 0 else 1 end")->latest('scheduled_for')->latest()->limit(50)->get(),
        ])->title(__('ops.maintenance_title'));
    }
}
