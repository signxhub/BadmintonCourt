<?php

namespace App\Livewire\Admin;

use App\Domain\Finance\FinanceBook;
use App\Enums\MatchStatus;
use App\Enums\UserStatus;
use App\Models\GameMatch;
use App\Models\InventoryItem;
use App\Models\MaintenanceRecord;
use App\Models\QueueEntry;
use App\Models\TopupRequest;
use App\Models\Tournament;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Spatie\Activitylog\Models\Activity;

#[Layout('layouts.admin')]
class Dashboard extends Component
{
    public function render(FinanceBook $book)
    {
        $u = auth()->user();
        $seeMoney = $u->isAdmin() || $u->can('finance.view');
        $live = GameMatch::query()->with('activePlayers.user')->where('status', MatchStatus::InProgress)->first();
        $today = $seeMoney ? $book->summary(today(), today()) : null;
        $month = $seeMoney ? $book->summary(now()->startOfMonth(), today()) : null;

        $ops = [
            ['radio', 'stat_live', $live ? 1 : 0, 'admin.console'],
            ['list-ordered', 'stat_waiting', QueueEntry::query()->waiting()->count(), 'admin.console'],
            ['swords', 'stat_today_matches', GameMatch::query()->where('status', MatchStatus::Completed)->whereDate('ended_at', today())->count(), 'admin.matches'],
            ['users-round', 'stat_members', User::query()->where('status', UserStatus::Active)->count(), 'admin.members'],
        ];
        $alerts = collect();
        if (setting('maintenance.enabled')) {
            $alerts->push(['construction', __('ops.maintenance_on_banner'), 'admin.maintenance']);
        }
        if (($p = TopupRequest::query()->where('status', 'pending')->count()) && ($u->can('topup.verify'))) {
            $alerts->push(['badge-check', __('ui.stat_pending_topups').': '.bn_digits($p), 'admin.topups']);
        }
        if (($p = User::query()->where('status', UserStatus::Pending)->count()) && ($u->can('member.approve'))) {
            $alerts->push(['user-check', __('ui.stat_pending').': '.bn_digits($p), 'admin.members']);
        }
        foreach (InventoryItem::query()->where('low_stock_at', '>', 0)->whereColumn('quantity', '<=', 'low_stock_at')->get() as $i) {
            $alerts->push(['triangle-alert', __('ui.low_stock_alert', ['name' => $i->name, 'n' => bn_digits($i->quantity)]), 'admin.inventory']);
        }
        foreach (MaintenanceRecord::query()->whereIn('status', ['scheduled', 'in_progress'])->where('scheduled_for', '<=', now()->addDays(2))->get() as $r) {
            $alerts->push(['wrench', $r->title, 'admin.maintenance']);
        }

        return view('livewire.admin.dashboard', [
            'ops' => $ops,
            'live' => $live,
            'today' => $today,
            'month' => $month,
            'alerts' => $alerts,
            'pending' => User::query()->where('status', UserStatus::Pending)->latest()->limit(5)->get(),
            'tournament' => Tournament::query()->whereIn('status', ['registration', 'ongoing'])->latest()->first(),
            'activity' => $u->isAdmin() ? Activity::query()->with('causer')->latest('id')->limit(8)->get() : collect(),
        ])->title(__('ui.admin_dashboard'));
    }
}
