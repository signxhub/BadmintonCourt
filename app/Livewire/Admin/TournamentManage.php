<?php

namespace App\Livewire\Admin;

use App\Domain\Tournament\TournamentService;
use App\Enums\TournamentStatus;
use App\Livewire\Admin\Concerns\StaffAction;
use App\Models\GameMatch;
use App\Models\Tournament;
use App\Models\TournamentTeam;
use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.admin')]
class TournamentManage extends Component
{
    use StaffAction;

    public Tournament $tournament;

    public string $search = '';

    public array $pair = [];

    public string $teamName = '';

    public bool $paidCash = false;

    public ?int $woMatch = null;

    public string $reason = '';

    public function mount(): void
    {
        $this->authorizeAny(['tournament.manage']);
    }

    public function status(string $status, TournamentService $svc): void
    {
        $this->attempt(fn () => $svc->setStatus($this->tournament, TournamentStatus::from($status), auth()->user()), 'ui.saved');
    }

    public function fixtures(TournamentService $svc): void
    {
        $this->attempt(fn () => $svc->generateFixtures($this->tournament, auth()->user()), 'tournament.fixtures_generated');
    }

    public function pick(int $id): void
    {
        $this->pair = array_slice(array_values(array_unique([...$this->pair, $id])), -2);
        $this->search = '';
    }

    public function addTeam(TournamentService $svc): void
    {
        if (count($this->pair) !== 2) {
            $this->dispatch('toast', message: __('tournament.bad_partner'), type: 'error');

            return;
        }
        [$a, $b] = User::query()->findMany($this->pair)->sortBy(fn ($u) => array_search($u->id, $this->pair))->values();
        if ($this->attempt(fn () => $svc->addTeam($this->tournament, $a, $b, $this->teamName, auth()->user(), $this->paidCash), 'tournament.confirmed')) {
            $this->reset('pair', 'teamName', 'paidCash');
            $this->dispatch('close-modal', name: 'add-team');
        }
    }

    public function withdraw(int $teamId, TournamentService $svc): void
    {
        $this->attempt(fn () => $svc->withdrawTeam(TournamentTeam::query()->findOrFail($teamId), auth()->user(), 'admin'), 'ui.saved');
    }

    public function seed(int $teamId, int $seed): void
    {
        TournamentTeam::query()->where('tournament_id', $this->tournament->id)->findOrFail($teamId)->forceFill(['seed' => $seed ?: null])->save();
    }

    public function askWalkover(int $matchId): void
    {
        $this->woMatch = $matchId;
        $this->reason = '';
        $this->dispatch('open-modal', name: 'walkover');
    }

    public function walkover(int $side, TournamentService $svc): void
    {
        $this->validate(['reason' => 'required|string|max:300']);
        if ($this->attempt(fn () => $svc->walkover(GameMatch::query()->findOrFail($this->woMatch), $side, auth()->user(), $this->reason), 'ui.saved')) {
            $this->dispatch('close-modal', name: 'walkover');
        }
    }

    public function render()
    {
        $t = $this->tournament->refresh()->load(['teams.captain', 'teams.partner', 'champion']);

        return view('livewire.admin.tournament-manage', [
            't' => $t,
            'matches' => $t->matches()->with(['team1', 'team2', 'games'])->orderBy('round_no')->orderBy('bracket_pos')->orderBy('id')->get(),
            'candidates' => strlen($this->search) >= 2 ? User::query()->where('status', 'active')->where(fn ($q) => $q->where('name', 'like', "%{$this->search}%")->orWhere('phone', 'like', "%{$this->search}%"))->limit(6)->get() : collect(),
            'picked' => User::query()->findMany($this->pair),
            'woModel' => $this->woMatch ? GameMatch::query()->with('team1', 'team2')->find($this->woMatch) : null,
        ])->title($t->name);
    }
}
