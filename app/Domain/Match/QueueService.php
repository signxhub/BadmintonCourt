<?php

namespace App\Domain\Match;

use App\Domain\Notify\Notifier;
use App\Domain\Rating\RatingService;
use App\Domain\Wallet\WalletLedger;
use App\Domain\Wallet\WalletService;
use App\Enums\MatchStatus;
use App\Enums\QueueStatus;
use App\Enums\UserStatus;
use App\Models\Court;
use App\Models\GameMatch;
use App\Models\MatchPlayer;
use App\Models\PlayerMatchStat;
use App\Models\QueueEntry;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * One shared queue. FIFO + fair rotation: whoever has played fewer matches
 * today goes first; ties go to whoever joined earlier. Rejoining after a
 * match puts you at the back automatically (new queued_at).
 */
class QueueService
{
    public function __construct(
        private WalletLedger $ledger,
        private WalletService $wallets,
        private RatingService $ratings,
        private TeamBalancer $balancer,
        private LiveFeed $feed,
        private Notifier $notifier,
        private ClubDayService $days,
    ) {}

    public function join(User $user, ?User $actor = null): QueueEntry
    {
        $actor ??= $user;
        if ($actor->isNot($user)) {
            abort_unless($actor->can('booking.manage'), 403);
        }
        $fail = fn (string $key, array $r = []) => throw ValidationException::withMessages(['queue' => __($key, $r)]);

        // Staff adding someone still awaiting approval approves them on the spot.
        if ($user->status === UserStatus::Pending && $actor->isNot($user)) {
            $user->forceFill(['status' => UserStatus::Active, 'approved_at' => now(), 'approved_by' => $actor->id])->save();
            Audit::log('member.approved', $user, ['via' => 'queue']);
        }
        if (! $user->isActive()) {
            $fail('match.queue_inactive');
        }
        if (setting('maintenance.enabled')) {
            $fail('match.queue_maintenance');
        }
        $playing = MatchPlayer::query()->where('user_id', $user->id)->where('status', 'active')
            ->whereHas('match', fn ($q) => $q->whereIn('status', [...MatchStatus::pending(), MatchStatus::InProgress]))->exists();
        if ($this->activeEntry($user) || $playing) {
            $fail('match.queue_already');
        }

        try {
            $entry = QueueEntry::query()->create([
                'user_id' => $user->id,
                'status' => QueueStatus::Waiting,
                'active_lock' => $user->id, // unique: blocks a second active entry even under races
                'queued_at' => now(),
                'session_date' => today(),
                'added_by' => $actor->id,
            ]);
        } catch (QueryException) {
            $fail('match.queue_already');
        }

        Audit::log('queue.joined', $user, $actor->isNot($user) ? ['by' => $actor->id] : []);
        $this->formNextMatch();
        $this->feed->publish();

        return $entry;
    }

    public function leave(User $user): void
    {
        $entry = $this->activeEntry($user);
        if (! $entry) {
            return;
        }
        if ($entry->status !== QueueStatus::Waiting) {
            throw ValidationException::withMessages(['queue' => __('match.queue_leave_assigned')]);
        }
        $this->close($entry, QueueStatus::Left, $user, null);
        Audit::log('queue.left', $user);
        $this->feed->publish();
    }

    /** Staff removes someone from the queue (reason required). */
    public function remove(QueueEntry $entry, User $actor, string $reason): void
    {
        abort_unless($actor->can('queue.edit'), 403);
        if ($entry->status !== QueueStatus::Waiting) {
            throw ValidationException::withMessages(['queue' => __('match.queue_leave_assigned')]);
        }
        $this->close($entry, QueueStatus::Removed, $actor, $reason);
        Audit::log('queue.removed', $entry->user, [], $reason);
        $this->feed->publish();
    }

    /** Staff override: move an entry to the front or back of the queue. */
    public function move(QueueEntry $entry, string $where, User $actor, string $reason): void
    {
        abort_unless($actor->can('queue.edit'), 403);
        $before = $entry->queued_at;
        $edge = QueueEntry::query()->waiting()->{$where === 'front' ? 'min' : 'max'}('queued_at');
        $edge = $edge ? Carbon::parse($edge) : now();
        $entry->forceFill(['queued_at' => $where === 'front' ? $edge->copy()->subSecond() : $edge->copy()->addSecond()])->save();
        Audit::log('queue.override', $entry->user, ['before' => (string) $before, 'after' => (string) $entry->queued_at, 'where' => $where], $reason);
        $this->feed->publish();
    }

    public function activeEntry(User $user): ?QueueEntry
    {
        return QueueEntry::query()->active()->where('user_id', $user->id)->first();
    }

    public function close(QueueEntry $entry, QueueStatus $status, ?User $actor, ?string $reason): void
    {
        $entry->forceFill([
            'status' => $status, 'active_lock' => null, 'closed_by' => $actor?->id,
            'close_reason' => $reason, 'closed_at' => now(),
        ])->save();
    }

    /** Waiting entries in fair-rotation order. */
    public function ordered(): Collection
    {
        $entries = QueueEntry::query()->with('user.wallet', 'user.rating')->waiting()->get();
        $played = PlayerMatchStat::query()->whereIn('user_id', $entries->pluck('user_id'))
            ->where('played_at', '>=', $this->days->since())->selectRaw('user_id, count(*) as c')->groupBy('user_id')->pluck('c', 'user_id');

        // games_today is display/sort data only: mark it clean so it is never saved.
        return $entries->each(fn ($e) => $e->setAttribute('games_today', (int) ($played[$e->user_id] ?? 0))->syncOriginalAttribute('games_today'))
            ->sortBy([['games_today', 'asc'], ['queued_at', 'asc'], ['id', 'asc']])->values();
    }

    /**
     * Builds the next regular match when the court has no pending one and 4 eligible
     * players are waiting. Players who can no longer pay are skipped (they keep their place).
     */
    public function formNextMatch(?User $actor = null): ?GameMatch
    {
        $match = DB::transaction(function () use ($actor) {
            $court = Court::query()->lockForUpdate()->findOrFail(Court::main()->id);
            $hasPending = GameMatch::query()->where('court_id', $court->id)->regular()
                ->whereIn('status', MatchStatus::pending())->exists();
            if ($hasPending || setting('maintenance.enabled')) {
                return null;
            }

            $fee = (string) setting('club.match_fee');
            // No balance check: fees are charged even into a negative balance (staff collect dues).
            $chosen = $this->ordered()->take(4);
            if ($chosen->count() < 4) {
                return null;
            }

            $match = GameMatch::query()->create([
                'court_id' => $court->id,
                'status' => MatchStatus::Full,
                'fee_snapshot' => $fee,
                'rules_snapshot' => Rules::fromSettings()->toArray(),
                'created_by' => $actor?->id,
            ]);
            foreach ($chosen as $e) {
                MatchPlayer::query()->create(['match_id' => $match->id, 'user_id' => $e->user_id]);
                $e->forceFill(['status' => QueueStatus::Assigned, 'match_id' => $match->id])->save();
            }
            $this->assignBalancedTeams($match);
            $match->transitionTo(MatchStatus::Ready);
            $match->ready_at = now();
            $match->save();

            return $match;
        });

        if ($match) {
            Audit::log('match.formed', $match, ['players' => $match->players()->pluck('user_id')->all(), 'teams' => $match->team_proposal]);
            $this->notifier->send(
                $match->players()->with('user')->get()->pluck('user'),
                __('notify.match_ready_title'), __('notify.match_ready_body'), route('queue'), 'list-ordered',
            );
            $this->feed->publish();
        }

        return $match;
    }

    /** Runs matchmaking and stores both the proposal and the assignment. */
    public function assignBalancedTeams(GameMatch $match): array
    {
        $players = $match->activePlayers()->get();
        $ids = $players->pluck('user_id')->all();
        $result = $this->balancer->balance($this->ratings->ratingsFor($ids), $this->recentPairs($ids));
        foreach ($players as $p) {
            $p->forceFill(['team' => in_array($p->user_id, $result['team1'], true) ? 1 : 2])->save();
        }
        $match->team_proposal = $result + ['ratings' => $this->ratings->ratingsFor($ids)];
        $match->save();

        return $result;
    }

    /** @param array<int> $ids */
    private function recentPairs(array $ids): array
    {
        $pairs = [];
        $rows = MatchPlayer::query()->whereIn('user_id', $ids)->whereNotNull('team')
            ->whereHas('match', fn ($q) => $q->where('status', MatchStatus::Completed)->where('ended_at', '>=', now()->subDays(7)))
            ->get(['match_id', 'user_id', 'team'])->groupBy(fn ($r) => $r->match_id.'-'.$r->team);
        foreach ($rows as $group) {
            $u = $group->pluck('user_id')->values();
            if ($u->count() === 2) {
                $k = TeamBalancer::pairKey($u[0], $u[1]);
                $pairs[$k] = ($pairs[$k] ?? 0) + 1;
            }
        }

        return $pairs;
    }

    /** Approximate wait in minutes for a member, from recent match durations. */
    public function estimatedWait(int $position): int
    {
        $avg = GameMatch::query()->where('status', MatchStatus::Completed)->whereNotNull('started_at')
            ->latest('ended_at')->limit(10)->get()
            ->avg(fn ($m) => $m->started_at->diffInMinutes($m->ended_at)) ?: 15;
        $matchesAhead = intdiv(max(0, $position - 1), 4) + 1;

        return (int) round($avg * $matchesAhead);
    }
}
