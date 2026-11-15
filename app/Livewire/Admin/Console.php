<?php

namespace App\Livewire\Admin;

use App\Actions\Members\ManageMember;
use App\Domain\Match\ClubDayService;
use App\Domain\Match\Commentary;
use App\Domain\Match\MatchService;
use App\Domain\Match\QueueService;
use App\Domain\Match\ScoreState;
use App\Enums\MatchStatus;
use App\Livewire\Admin\Concerns\StaffAction;
use App\Models\GameMatch;
use App\Models\QueueEntry;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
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

    public string $manualSearch = '';

    /** Add-by-phone sheet (someone without an account yet). */
    public string $guestPhone = '';

    public string $guestName = '';

    public string $guestFor = 'queue'; // queue | manual

    /** @var array<int> */
    public array $manualIds = [];

    /** @var array<int> */
    public array $manualTeamA = [];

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

    public function startDay(ClubDayService $days): void
    {
        $this->attempt(fn () => $days->start(auth()->user()), 'match.day_started');
    }

    public function endDay(ClubDayService $days): void
    {
        $this->attempt(fn () => $days->end(auth()->user()), 'match.day_ended') && $this->dispatch('close-modal', name: 'end-day');
    }

    /** Staff takes the daily fee from a member's wallet. */
    public function giveDayPass(int $userId, ClubDayService $days): void
    {
        $this->attempt(fn () => $days->buyPass(User::query()->findOrFail($userId), auth()->user()), 'match.day_pass_bought');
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

    public function serveMode(int $matchId, string $mode, MatchService $svc): void
    {
        $this->attempt(fn () => $svc->setServeMode($this->match($matchId), $mode, auth()->user()), 'match.serve_mode_changed');
    }

    public function serviceOver(int $matchId, string $key, MatchService $svc): void
    {
        $this->attempt(fn () => $svc->serviceOver($this->match($matchId), auth()->user(), $key));
    }

    public function point(int $matchId, int $playerId, string $key, MatchService $svc): void
    {
        $this->attempt(fn () => $svc->recordPoint($this->match($matchId), $playerId, auth()->user(), $key));
    }

    public function openManual(): void
    {
        $this->authorizeAny(['match.start']);
        $this->reset('manualSearch', 'manualIds', 'manualTeamA');
        $this->dispatch('open-modal', name: 'manual');
    }

    public function manualToggle(int $userId): void
    {
        if (in_array($userId, $this->manualIds, true)) {
            $this->manualIds = array_values(array_diff($this->manualIds, [$userId]));
            $this->manualTeamA = array_values(array_diff($this->manualTeamA, [$userId]));
        } elseif (count($this->manualIds) < 4) {
            $this->manualIds[] = $userId;
        }
        $this->manualSearch = '';
    }

    public function manualTeam(int $userId): void
    {
        $this->manualTeamA = in_array($userId, $this->manualTeamA, true)
            ? array_values(array_diff($this->manualTeamA, [$userId]))
            : array_slice([...$this->manualTeamA, $userId], -2);
    }

    public function createManual(bool $startNow, MatchService $svc): void
    {
        $team = count($this->manualIds) === 4 && count($this->manualTeamA) === 2 ? $this->manualTeamA : [];
        if ($this->attempt(fn () => $svc->createManual($this->manualIds, $team, auth()->user(), $startNow), $startNow ? 'match.started' : 'match.manual_created')) {
            $this->reset('manualSearch', 'manualIds', 'manualTeamA');
            $this->dispatch('close-modal', name: 'manual');
        }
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
        // Always a swap so the teams stay two a side.
        if (in_array($userId, $this->teamA, true)) {
            $all = $this->match($this->actionMatch)->activePlayers()->pluck('user_id')->map(fn ($id) => (int) $id);
            $other = $all->reject(fn ($id) => in_array($id, $this->teamA, true))->first();
            $this->teamA = array_values(array_filter([...array_diff($this->teamA, [$userId]), $other]));
        } else {
            $this->teamA = array_slice([...$this->teamA, $userId], -2);
        }
    }

    /** From the drag-and-drop editor: the players now in team A. */
    public function setTeamA(array $ids): void
    {
        $this->teamA = array_values(array_slice(array_map('intval', $ids), 0, 2));
    }

    public function doDeclare(int $team, MatchService $svc): void
    {
        if ($this->attempt(fn () => $svc->declareWinner($this->match($this->actionMatch), $team, auth()->user(), $this->reason), 'match.winner_declared')) {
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

    /** Open the add-by-number sheet, pre-filled with what was typed in the search. */
    public function askPhone(string $for): void
    {
        $this->guestFor = $for === 'manual' ? 'manual' : 'queue';
        $this->guestPhone = Phone::asciiDigits($for === 'manual' ? $this->manualSearch : $this->search);
        $this->guestName = '';
        $this->resetErrorBag();
        if ($this->guestFor === 'manual') {
            $this->dispatch('close-modal', name: 'manual'); // one sheet at a time; it reopens after adding
        }
        $this->dispatch('open-modal', name: 'add-phone');
    }

    public function addByPhone(ManageMember $members, QueueService $queue): void
    {
        $this->authorizeAny(['booking.manage', 'match.start']);
        try {
            $user = $members->addByPhone($this->guestPhone, $this->guestName, auth()->user());
        } catch (ValidationException $e) {
            $this->addError('guestPhone', collect($e->errors())->flatten()->first());

            return;
        }
        if ($this->guestFor === 'manual') {
            if (! in_array($user->id, $this->manualIds, true) && count($this->manualIds) < 4) {
                $this->manualIds[] = $user->id;
            }
            $this->manualSearch = '';
            $this->dispatch('close-modal', name: 'add-phone');
            $this->dispatch('open-modal', name: 'manual');

            return;
        }
        if ($this->attempt(fn () => $queue->join($user, auth()->user()), 'match.queue_updated')) {
            $this->reset('search', 'guestPhone', 'guestName');
            $this->dispatch('close-modal', name: 'add-phone');
        }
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

    /** Members to pick from: waiting players first, then recently active, then A–Z. */
    private function people(string $term, array $exclude, int $limit)
    {
        $term = trim($term);
        $digits = Phone::asciiDigits($term);

        return User::query()->whereIn('status', ['active', 'pending'])->whereNotIn('id', $exclude ?: [0])
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")
                ->when($digits !== '', fn ($x) => $x->orWhere('phone', 'like', "%{$digits}%"))))
            ->with('wallet')
            ->orderByRaw('case when exists (select 1 from '.DB::getTablePrefix().'queue_entries q where q.user_id = '.DB::getTablePrefix().'users.id and q.status = ?) then 0 else 1 end', ['waiting'])
            ->orderByDesc('last_login_at')->orderBy('name')
            ->limit($limit)->get();
    }

    /** Whatever was typed looks like a phone number nobody has yet. */
    public function newPhone(string $term): ?string
    {
        $phone = Phone::normalize($term);

        return Phone::isValid($phone) && ! User::query()->where('phone', $phone)->exists() ? $phone : null;
    }

    public function render(QueueService $queue, ClubDayService $days)
    {
        $day = $days->current();
        $live = GameMatch::query()->with(['activePlayers.user', 'team1', 'team2', 'tournament'])->where('status', MatchStatus::InProgress)->first();
        $pending = GameMatch::query()->with(['activePlayers.user', 'team1', 'team2', 'tournament'])->where('status', MatchStatus::Ready)
            ->orderByRaw('case when tournament_id is null then 0 else 1 end')->orderBy('id')->limit(6)->get();
        $inQueue = QueueEntry::query()->active()->pluck('user_id');

        return view('livewire.admin.console', [
            'live' => $live,
            'state' => $state = ($live ? ScoreState::for($live) : null),
            'narration' => $live ? Commentary::lines($live, $state) : [],
            'pending' => $pending,
            'entries' => $queue->ordered(),
            // Name chips are shown straight away; typing narrows them down.
            'candidates' => $this->people($this->search, $inQueue->all(), 30),
            'actionMatchModel' => $this->actionMatch ? GameMatch::query()->with('activePlayers.user')->find($this->actionMatch) : null,
            'manualPicked' => User::query()->with('wallet')->findMany($this->manualIds)->sortBy(fn ($u) => array_search($u->id, $this->manualIds))->values(),
            'manualResults' => $this->people($this->manualSearch, $this->manualIds, 40),
            'waitingUsers' => $queue->ordered()->take(8)->pluck('user'),
            'day' => $day,
            'daySummary' => $day ? $days->summary($day) : null,
            'dayFee' => $days->dayFeeEnabled() ? $days->dayFee() : null,
            'passHolders' => $day ? $day->passes()->pluck('user_id')->flip() : collect(),
        ])->title(__('match.console_title'));
    }
}
