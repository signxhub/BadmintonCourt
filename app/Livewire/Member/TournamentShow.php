<?php

namespace App\Livewire\Member;

use App\Domain\Tournament\TournamentService;
use App\Models\Tournament;
use App\Models\TournamentTeam;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.app')]
class TournamentShow extends Component
{
    public Tournament $tournament;

    public string $tab = 'fixtures';

    public ?int $partnerId = null;

    public string $teamName = '';

    public string $partnerSearch = '';

    public function register(TournamentService $svc): void
    {
        $this->validate(['partnerId' => ['required', 'integer'], 'teamName' => ['nullable', 'string', 'max:100']]);
        $this->guard(fn () => $svc->register($this->tournament, auth()->user(), User::query()->findOrFail($this->partnerId), $this->teamName), 'tournament.registered');
        $this->dispatch('close-modal', name: 'register');
    }

    public function confirm(int $teamId, TournamentService $svc): void
    {
        $this->guard(fn () => $svc->confirmPartner(TournamentTeam::query()->findOrFail($teamId), auth()->user()), 'tournament.confirmed');
        $this->dispatch('celebrate');
    }

    public function decline(int $teamId, TournamentService $svc): void
    {
        $this->guard(fn () => $svc->declinePartner(TournamentTeam::query()->findOrFail($teamId), auth()->user()), 'ui.saved');
    }

    private function guard(callable $fn, string $ok): void
    {
        try {
            $fn();
            $this->dispatch('toast', message: __($ok));
        } catch (ValidationException $e) {
            $this->dispatch('toast', message: collect($e->errors())->flatten()->first(), type: 'error');
        }
    }

    public function render(TournamentService $svc)
    {
        $t = $this->tournament->load(['teams.captain', 'teams.partner', 'champion', 'runnerUp']);
        $me = auth()->id();
        $matches = $t->matches()->with(['team1', 'team2', 'games'])->orderBy('round_no')->orderBy('bracket_pos')->orderBy('id')->get();
        $groups = $t->teams->whereNotNull('group_label')->pluck('group_label')->unique()->sort()->values();

        return view('livewire.member.tournament-show', [
            't' => $t,
            'myTeam' => $t->teams->first(fn ($team) => in_array($me, $team->memberIds(), true) && in_array($team->status, ['pending', 'confirmed'], true)),
            'matches' => $matches,
            'standings' => $t->format === 'league' ? ['' => $svc->standings($t)] : $groups->mapWithKeys(fn ($g) => [$g => $svc->standings($t, $g)])->all(),
            'candidates' => $this->partnerSearch !== '' ? User::query()->where('status', 'active')->where('id', '!=', $me)
                ->where(fn ($q) => $q->where('name', 'like', "%{$this->partnerSearch}%")->orWhere('phone', 'like', "%{$this->partnerSearch}%"))->limit(6)->get() : collect(),
        ])->title($t->name);
    }
}
