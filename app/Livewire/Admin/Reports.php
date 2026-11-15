<?php

namespace App\Livewire\Admin;

use App\Domain\Reports\ReportBuilder;
use App\Livewire\Admin\Concerns\StaffAction;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Reports extends Component
{
    use StaffAction;

    public string $from = '';

    public string $to = '';

    public ?int $user = null;

    public function mount(): void
    {
        $this->authorizeAny(['report.export']);
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->toDateString();
    }

    public function render()
    {
        return view('livewire.admin.reports', [
            'types' => ReportBuilder::TYPES,
            'members' => User::query()->orderBy('name')->get(['id', 'name']),
        ])->title(__('finance.reports_title'));
    }
}
