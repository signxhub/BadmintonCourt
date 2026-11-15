<?php

namespace App\Livewire\Admin;

use App\Actions\Members\ManageMember;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Permissions extends Component
{
    /** @var array<int, array<int, string>> managerId => permission names */
    public array $grants = [];

    public function mount(): void
    {
        foreach (User::role(User::ROLE_MANAGER)->get() as $m) {
            $this->grants[$m->id] = $m->getDirectPermissions()->pluck('name')->all();
        }
    }

    public function toggle(int $managerId, string $permission, ManageMember $action): void
    {
        $current = $this->grants[$managerId] ?? [];
        $current = in_array($permission, $current, true)
            ? array_values(array_diff($current, [$permission]))
            : [...$current, $permission];

        $action->setManagerPermissions(User::query()->findOrFail($managerId), $current, auth()->user());
        $this->grants[$managerId] = $current;
        $this->dispatch('toast', message: __('ui.permissions_saved'));
    }

    public function toggleAll(int $managerId, bool $on, ManageMember $action): void
    {
        $all = $on ? collect(config('chapde.permissions'))->flatten()->all() : [];
        $action->setManagerPermissions(User::query()->findOrFail($managerId), $all, auth()->user());
        $this->grants[$managerId] = $all;
        $this->dispatch('toast', message: __('ui.permissions_saved'));
    }

    public function render()
    {
        return view('livewire.admin.permissions', [
            'managers' => User::role(User::ROLE_MANAGER)->orderBy('name')->get(),
            'groups' => config('chapde.permissions'),
        ])->title(__('ui.permissions_title'));
    }
}
