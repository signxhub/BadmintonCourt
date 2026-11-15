<?php

namespace App\Livewire\Admin;

use App\Domain\Match\MatchService;
use App\Domain\Match\QueueService;
use App\Domain\Match\ScoreState;
use App\Enums\MatchStatus;
use App\Livewire\Admin\Concerns\StaffAction;
use App\Models\GameMatch;
use App\Models\QueueEntry;
use App\Models\User;
use App\Support\Phone;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class Console extends Component
{
    use StaffAction;

    public string $search = '';

    public string $reason = '';

    public array $teamA = [];

    public ?int $serveServer = null;

    public bool $choosingServe = false;

    public ?int $actionMatch = null;

    public ?int $actionUser = null;

    public ?int $actionEntry = null;

    public function mount(): void
    {
        $this->authorizeAny(['match.start', 'match.complete', 'score.edit', 'queue.edit', 'booking.manage', 'match.team_override']);
    }

    private function match(int $id): GameMatch
    {
        return GameMatch::query()->findOrFail($id);
    }

    public function formNext(QueueService $queue): void
    {
        $this->authorizeAny(['queue.edit', 'match.start']);
        $m = $queue->formNextMatch(auth()->user());
        $this->dispatch('toast', message: __($m ? 'match.formed' : 'match.not_enough_players'), type: $m ? 'success' : 'error');
    }

    public function start(int $id, MatchService $svc): void
    {
        $this->attempt(fn () => $svc->start($this->match($id), auth()->user()), 'match.started');
    }

    public function point(int $matchId, int $playerId, string $key, MatchService $svc): void
    {
        $this->attempt(fn () => $svc->recordPoint($this->match($matchId), $playerId, auth()->user(), $key));
    }

    public function pickServer(int $userId): void
    {
        $this->serveServer = $userId ?: null;
    }

    public function setServe(int $matchId, int $receiverId, MatchService $svc): void
    {
        if ($this->serveServer && $this->attempt(fn () => $svc->setServe($this->match($matchId), $this->serveServer, $receiverId, auth()->user()), 'match.serve_saved')) {
            $this->serveServer = null;
            $this->choosingServe = false;
        }
    }

    public function changeServe(): void
    {
        $this->serveServer = null;
        $this->choosingServe = ! $this->choosingServe;
    }

    public function undo(int $matchId, MatchService $svc): void
    {
        $this->attempt(fn () => $svc->undo($this->match($matchId), auth()->user()));
    }

    public function complete(int $matchId, MatchService $svc): void
    {
        if ($this->attempt(fn () => $svc->complete($this->match($matchId), auth()->user()), 'match.completed')) {
            $this->dispatch('celebrate');
        }
    }

    /** Opens the reason sheet for actions that need one. */
    public function ask(string $action, ?int $matchId = null, ?int $userId = null, ?int $entryId = null): void
    {
        $this->reset('reason');
        $this->resetErrorBag();
        [$this->actionMatch, $this->actionUser, $this->actionEntry] = [$matchId, $userId, $entryId];
        if ($action === 'teams' && $matchId) {
            $this->teamA = $this->match($matchId)->activePlayers()->where('team', 1)->pluck('user_id')->all();
        }
        $this->dispatch('open-modal', name: $action);
    }

    public function toggleTeamA(int $userId): void
    {
        $this->teamA = in_array($userId, $this->teamA, true)
            ? array_values(array_diff($this->teamA, [$userId]))
            : array_slice([...$this->teamA, $userId], -2);
    }

    public function doDeclare(int $team, MatchService $svc): void
    {
        if ($this->needReason() && $this->attempt(fn () => $svc->declareWinner($this->match($this->actionMatch), $team, auth()->user(), $this->reason), 'match.winner_declared')) {
            $this->close('declare');
            $this->dispatch('celebrate');
        }
    }

    public function doAbandon(MatchService $svc): void
    {
        $this->needReason() && $this->attempt(fn () => $svc->abandon($this->match($this->actionMatch), auth()->user(), $this->reason), 'match.abandoned') && $this->close('abandon');
    }

    public function doCancel(MatchService $svc): void
    {
        $this->needReason() && $this->attempt(fn () => $svc->cancel($this->match($this->actionMatch), auth()->user(), $this->reason), 'match.cancelled') && $this->close('cancel');
    }

    public function doReplace(string $status, MatchService $svc): void
    {
        $this->needReason() && $this->attempt(fn () => $svc->replacePlayer($this->match($this->actionMatch), $this->actionUser, $status, auth()->user(), $this->reason), 'match.replaced') && $this->close('replace');
    }

    public function doTeams(MatchService $svc): void
    {
        $this->needReason() && $this->attempt(fn () => $svc->overrideTeams($this->match($this->actionMatch), $this->teamA, auth()->user(), $this->reason), 'match.teams_saved') && $this->close('teams');
    }

    public function doRemove(QueueService $queue): void
    {
        $this->needReason() && $this->attempt(fn () => $queue->remove(QueueEntry::query()->findOrFail($this->actionEntry), auth()->user(), $this->reason), 'match.queue_updated') && $this->close('remove');
    }

    public function doMove(string $where, QueueService $queue): void
    {
        $this->needReason() && $this->attempt(fn () => $queue->move(QueueEntry::query()->findOrFail($this->actionEntry), $where, auth()->user(), $this->reason), 'match.queue_updated') && $this->close('move');
    }

    public function addToQueue(int $userId, QueueService $queue): void
    {
        $this->attempt(fn () => $queue->join(User::query()->findOrFail($userId), auth()->user()), 'match.queue_updated');
        $this->reset('search');
    }

    private function needReason(): bool
    {
        if (trim($this->reason) === '') {
            $this->addError('reason', __('match.reason_required'));

            return false;
        }

        return true;
    }

    private function close(string $name): void
    {
        $this->dispatch('close-modal', name: $name);
        $this->reset('reason');
    }

    public function render(QueueService $queue)
    {
        $live = GameMatch::query()->with(['activePlayers.user', 'team1', 'team2', 'tournament'])->where('status', MatchStatus::InProgress)->first();
        $pending = GameMatch::query()->with(['activePlayers.user', 'team1', 'team2', 'tournament'])->where('status', MatchStatus::Ready)
            ->orderByRaw('case when tournament_id is null then 0 else 1 end')->orderBy('id')->limit(6)->get();
        $inQueue = QueueEntry::query()->active()->pluck('user_id');

        return view('livewire.admin.console', [
            'live' => $live,
            'state' => $live ? ScoreState::for($live) : null,
            'pending' => $pending,
            'entries' => $queue->ordered(),
            'candidates' => strlen($this->search) >= 2 ? User::query()->where('status', 'active')->whereNotIn('id', $inQueue)
                ->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('phone', 'like', '%'.Phone::asciiDigits($this->search).'%'))
                ->with('wallet')->limit(6)->get() : collect(),
            'actionMatchModel' => $this->actionMatch ? GameMatch::query()->with('activePlayers.user')->find($this->actionMatch) : null,
        ])->title(__('match.console_title'));
    }
}
