<?php

namespace App\Livewire\Admin;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\Activitylog\Models\Activity;

#[Layout('layouts.admin')]
class AuditLog extends Component
{
    use WithPagination;

    #[Url]
    public string $event = '';

    public function render()
    {
        return view('livewire.admin.audit-log', [
            'logs' => Activity::query()->with(['causer', 'subject'])
                ->when($this->event, fn ($q) => $q->where('event', $this->event))
                ->latest('id')->paginate(30),
            'events' => Activity::query()->distinct()->orderBy('event')->pluck('event')->filter(),
        ])->title(__('ui.audit_title'));
    }
}
