<?php

namespace App\Livewire\Admin;

use App\Actions\Members\ManageMember;
use App\Enums\UserStatus;
use App\Models\User;
use App\Rules\BdPhone;
use App\Support\Phone;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.admin')]
class Members extends Component
{
    use WithPagination;

    #[Url]
    public string $q = '';

    #[Url]
    public string $status = '';

    #[Url]
    public string $role = '';

    public ?int $selectedId = null;

    public ?string $tempPin = null;

    public string $reason = '';

    public string $newName = '';

    public string $newPhone = '';

    public string $newRole = 'member';

    public ?array $created = null;

    public function mount(): void
    {
        $u = auth()->user();
        abort_unless($u->isAdmin() || $u->can('member.approve') || $u->can('member.reset_pin'), 403);
    }

    public function updating($field): void
    {
        if (in_array($field, ['q', 'status', 'role'], true)) {
            $this->resetPage();
        }
    }

    public function select(int $id): void
    {
        $this->selectedId = $id;
        $this->reset('reason', 'tempPin');
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'member');
    }

    public function openAdd(): void
    {
        $this->reset('newName', 'newPhone', 'newRole', 'created');
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'add-member');
    }

    public function addMember(ManageMember $action): void
    {
        $this->validate(['newName' => ['required', 'string', 'min:2', 'max:120'], 'newPhone' => ['required', new BdPhone]]);
        try {
            [$user, $pin] = $action->addMember($this->newName, $this->newPhone, auth()->user()->isAdmin() ? $this->newRole : 'member', auth()->user());
        } catch (ValidationException $e) {
            $this->setErrorBag($e->validator->errors());

            return;
        }
        $this->created = ['name' => $user->name, 'phone' => $user->phone, 'pin' => $pin];
        $this->reset('newName', 'newPhone', 'newRole');
        $this->dispatch('toast', message: __('ui.member_added'));
    }

    public function approve(int $id, ManageMember $action): void
    {
        $action->approve(User::query()->findOrFail($id), auth()->user());
        $this->dispatch('toast', message: __('ui.approved'));
    }

    public function resetPin(ManageMember $action): void
    {
        $this->tempPin = $action->resetPin($this->selected(), auth()->user());
    }

    public function unlock(ManageMember $action): void
    {
        $action->unlock($this->selected(), auth()->user());
        $this->dispatch('toast', message: __('ui.unlocked'));
    }

    public function setStatus(string $status, ManageMember $action): void
    {
        $this->run(fn () => $action->setStatus($this->selected(), UserStatus::from($status), auth()->user(), $this->reason ?: null), 'ui.status_changed');
    }

    public function setRole(string $role, ManageMember $action): void
    {
        $this->run(fn () => $action->setRole($this->selected(), $role, auth()->user(), $this->reason ?: null), 'ui.role_changed');
    }

    private function run(callable $fn, string $toast): void
    {
        try {
            $fn();
            $this->dispatch('toast', message: __($toast));
            $this->reset('reason');
        } catch (ValidationException $e) {
            $this->dispatch('toast', message: collect($e->errors())->flatten()->first(), type: 'error');
        }
    }

    private function selected(): User
    {
        return User::query()->findOrFail($this->selectedId);
    }

    public function render()
    {
        $members = User::query()
            ->with(['roles', 'wallet'])
            ->when($this->q, function ($q) {
                $term = Phone::asciiDigits($this->q);
                $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%"));
            })
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->when($this->role, fn ($q) => $q->role($this->role))
            ->orderByRaw("case when status = 'pending' then 0 else 1 end")
            ->latest()
            ->paginate(20);

        return view('livewire.admin.members', [
            'members' => $members,
            'selected' => $this->selectedId ? User::query()->with('roles', 'approver')->find($this->selectedId) : null,
            'statuses' => UserStatus::cases(),
            'canWallet' => auth()->user()->can('payment.collect'),
        ])->title(__('ui.members_title'));
    }
}
