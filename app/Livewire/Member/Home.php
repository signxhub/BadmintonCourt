<?php

namespace App\Livewire\Member;

use App\Domain\Match\ClubDayService;
use App\Domain\Match\QueueService;
use App\Enums\MatchStatus;
use App\Models\FreePlayGrant;
use App\Models\GameMatch;
use App\Models\Notice;
use App\Models\Tournament;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Home extends Component
{
    public function render(QueueService $queue)
    {
        $user = auth()->user()->load('wallet', 'rating');
        $hour = now()->hour;
        $greeting = match (true) {
            $hour < 12 => __('ui.greeting_morning'),
            $hour < 17 => __('ui.greeting_afternoon'),
            default => __('ui.greeting_evening'),
        };
        $mine = $queue->activeEntry($user);
        $position = null;
        if ($mine && $mine->status->value === 'waiting') {
            $position = $queue->ordered()->search(fn ($e) => $e->id === $mine->id) + 1;
        }
        $live = GameMatch::query()->with('activePlayers.user')->where('status', MatchStatus::InProgress)->first();

        return view('livewire.member.home', [
            'user' => $user,
            'greeting' => $greeting,
            'mine' => $mine,
            'position' => $position,
            'waiting' => $queue->ordered()->count(),
            'live' => $live,
            'notices' => Notice::query()->visible()->limit(5)->get(),
            'grant' => FreePlayGrant::query()->usable()->where('user_id', $user->id)->exists(),
            'tournament' => Tournament::query()->whereIn('status', ['registration', 'ongoing'])->latest()->first(),
            'fee' => setting('club.match_fee'),
            'pass' => (bool) app(ClubDayService::class)->passFor($user),
        ])->title(__('ui.nav_home'));
    }
}
