<?php

namespace App\Livewire\Member;

use App\Domain\Match\ClubDayService;
use App\Domain\Match\QueueService;
use App\Enums\MatchStatus;
use App\Models\GameMatch;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class Queue extends Component
{
    public function join(QueueService $queue): void
    {
        try {
            $queue->join(auth()->user());
            $this->dispatch('toast', message: __('match.joined'));
        } catch (ValidationException $e) {
            $this->dispatch('toast', message: $e->validator->errors()->first(), type: 'error');
        }
    }

    public function buyDayPass(ClubDayService $days): void
    {
        try {
            $days->buyPass(auth()->user());
            $this->dispatch('toast', message: __('match.day_pass_bought'));
            $this->dispatch('celebrate', count: 60);
        } catch (ValidationException $e) {
            $this->dispatch('toast', message: $e->validator->errors()->first(), type: 'error');
        }
    }

    public function leave(QueueService $queue): void
    {
        try {
            $queue->leave(auth()->user());
            $this->dispatch('toast', message: __('match.left'));
        } catch (ValidationException $e) {
            $this->dispatch('toast', message: $e->validator->errors()->first(), type: 'error');
        }
    }

    public function render(QueueService $queue, ClubDayService $days)
    {
        $user = auth()->user();
        $ordered = $queue->ordered();
        $mine = $queue->activeEntry($user);
        $position = $mine && $mine->status->value === 'waiting' ? $ordered->search(fn ($e) => $e->id === $mine->id) + 1 : null;

        $next = GameMatch::query()->with('activePlayers.user')->regular()->whereIn('status', MatchStatus::pending())->latest('id')->first();
        $live = GameMatch::query()->with('activePlayers.user')->where('status', MatchStatus::InProgress)->first();

        return view('livewire.member.queue', [
            'user' => $user,
            'entries' => $ordered,
            'mine' => $mine,
            'position' => $position,
            'wait' => $position ? $queue->estimatedWait($position) : null,
            'next' => $next,
            'live' => $live,
            'fee' => setting('club.match_fee'),
            'day' => $days->current(),
            'dayFee' => $days->dayFeeEnabled() ? $days->dayFee() : null,
            'pass' => $days->passFor($user),
        ])->title(__('match.queue_title'));
    }
}
