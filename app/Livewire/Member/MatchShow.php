<?php

namespace App\Livewire\Member;

use App\Domain\Match\MatchService;
use App\Domain\Match\ScoreState;
use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\ScoreEvent;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class MatchShow extends Component
{
    public GameMatch $match;

    public ?int $correctingId = null;

    public ?int $newPlayer = null;

    public string $reason = '';

    public function startCorrection(int $eventId): void
    {
        $this->correctingId = $eventId;
        $this->newPlayer = null;
        $this->reason = '';
        $this->dispatch('open-modal', name: 'correct');
    }

    public function saveCorrection(MatchService $matches): void
    {
        $this->validate(['newPlayer' => ['required', 'integer'], 'reason' => ['required', 'string', 'max:300']]);
        try {
            $matches->correct(ScoreEvent::query()->where('match_id', $this->match->id)->findOrFail($this->correctingId), $this->newPlayer, auth()->user(), $this->reason);
            $this->dispatch('close-modal', name: 'correct');
            $this->dispatch('toast', message: __('match.corrected'));
        } catch (ValidationException $e) {
            $this->addError('reason', $e->validator->errors()->first());
        }
    }

    public function render()
    {
        $this->match->load(['activePlayers.user', 'games', 'stats', 'tournament', 'team1', 'team2']);
        $events = $this->match->events()->with(['player', 'author'])->get();
        $reversed = $events->where('type', 'reversal')->pluck('reverses_event_id')->flip();
        $user = auth()->user();
        $perm = $this->match->status === MatchStatus::Completed ? 'score.correct_completed' : 'score.edit';

        return view('livewire.member.match-show', [
            'state' => ScoreState::for($this->match, $events),
            'events' => $events->sortByDesc('sequence'),
            'reversed' => $reversed,
            'canCorrect' => $user->can($perm) && in_array($this->match->status, [MatchStatus::Completed, MatchStatus::InProgress], true),
            'stats' => $this->match->stats->keyBy('user_id'),
        ])->title(__('match.match_no', ['id' => bn_digits($this->match->id)]));
    }
}
