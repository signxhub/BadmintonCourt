<?php

namespace App\Livewire\Admin;

use App\Enums\UserStatus;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Activitylog\Models\Activity;

#[Layout('layouts.admin')]
class Dashboard extends Component
{
    public function render()
    {
        $stats = [
            ['users-round', 'stat_members', User::query()->where('status', UserStatus::Active)->count()],
            ['user-check', 'stat_pending', User::query()->where('status', UserStatus::Pending)->count()],
            ['sparkles', 'stat_new_month', User::query()->where('created_at', '>=', now()->startOfMonth())->count()],
            ['shield-check', 'stat_managers', User::role(User::ROLE_MANAGER)->count()],
        ];

        $roadmap = [
            ['wallet', 'nav_wallet'], ['list-ordered', 'nav_queue'], ['radio', 'nav_live'],
            ['trophy', 'nav_leaderboard'],
        ];

        return view('livewire.admin.dashboard', [
            'stats' => $stats,
            'pending' => User::query()->where('status', UserStatus::Pending)->latest()->limit(5)->get(),
            'activity' => auth()->user()->isAdmin()
                ? Activity::query()->with('causer')->latest()->limit(6)->get()
                : collect(),
            'roadmap' => $roadmap,
        ])->title(__('ui.admin_dashboard'));
    }
}
