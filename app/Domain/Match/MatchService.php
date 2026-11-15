<?php

namespace App\Domain\Match;

use App\Domain\Notify\Notifier;
use App\Domain\Rating\RatingService;
use App\Domain\Tournament\TournamentService;
use App\Domain\Wallet\InsufficientBalance;
use App\Domain\Wallet\WalletLedger;
use App\Domain\Wallet\WalletService;
use App\Enums\MatchStatus;
use App\Enums\QueueStatus;
use App\Enums\UserStatus;
use App\Enums\WalletTxType;
use App\Models\Court;
use App\Models\GameMatch;
use App\Models\MatchGame;
use App\Models\MatchPlayer;
use App\Models\QueueEntry;
use App\Models\ScoreEvent;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MatchService
{
    public function __construct(
        private WalletLedger $ledger,
        private WalletService $wallets,
        private RatingService $ratings,
        private QueueService $queue,
        private LiveFeed $feed,
        private Notifier $notifier,
        private ClubDayService $days,
    ) {}

    private function fail(string $key, array $r = []): never
    {
        throw ValidationException::withMessages(['match' => __($key, $r)]);
    }

    /**
     * Starts a ready match. Atomically: the court must be free, and every player's
     * fee is deducted (or covered by an Admin free-play grant) – all or nothing.
     */
    public function start(GameMatch $match, User $actor): GameMatch
    {
        abort_unless($actor->can('match.start'), 403);
        if (setting('maintenance.enabled')) {
            $this->fail('match.maintenance_on');
        }

        try {
            DB::transaction(function () use ($match, $actor) {
                Court::query()->lockForUpdate()->findOrFail($match->court_id);
                $m = GameMatch::query()->lockForUpdate()->findOrFail($match->id);

                if ($m->status !== MatchStatus::Ready) {
                    $this->fail('match.not_ready');
                }
                if (GameMatch::query()->where('court_id', $m->court_id)->where('status', MatchStatus::InProgress)->exists()) {
                    $this->fail('match.court_busy');
                }
                $players = $m->activePlayers()->with('user')->get();
                // Doubles (2 v 2) or singles (1 v 1)
                $side = $players->where('team', 1)->count();
                if (! in_array($side, [1, 2], true) || $players->where('team', 2)->count() !== $side || $players->count() !== $side * 2) {
                    $this->fail('match.teams_incomplete');
                }

                if (! $m->isTournament()) {
                    foreach ($players as $p) {
                        // Paid the daily fee for today's club day → this match is free.
                        if ($pass = $this->days->passFor($p->user)) {
                            $p->forceFill(['fee_amount' => 0, 'day_pass_id' => $pass->id])->save();

                            continue;
                        }
                        // Free matches never touch the wallet (nor use up a free-play grant).
                        if ((float) $m->fee_snapshot <= 0) {
                            $p->forceFill(['fee_amount' => 0])->save();

                            continue;
                        }
                        $grant = $this->wallets->grantFor($p->user, $m->id);
                        if ($grant) {
                            $grant->forceFill(['used_at' => now(), 'used_match_id' => $m->id])->save();
                            $p->forceFill(['fee_amount' => 0, 'free_play_grant_id' => $grant->id])->save();
                            Audit::log('match.free_play_used', $p->user, ['match_id' => $m->id, 'grant_id' => $grant->id]);

                            continue;
                        }
                        $tx = $this->ledger->debit($p->user, WalletTxType::MatchFee, $m->fee_snapshot, "match:{$m->id}:user:{$p->user_id}", [
                            'method' => 'wallet', 'source' => $m, 'actor_id' => $actor->id, 'allow_negative' => true,
                            'note' => __('wallet.match_fee_note', ['id' => bn_digits($m->id)]),
                        ]);
                        $p->forceFill(['fee_amount' => $m->fee_snapshot, 'wallet_transaction_id' => $tx->id])->save();
                    }
                }

                $m->transitionTo(MatchStatus::InProgress);
                // Club matches play by the scoring rules in force when they start (a match
                // formed before an admin changed the rules picks up the change). Tournament
                // matches keep the tournament's rules.
                if (! $m->isTournament()) {
                    $m->rules_snapshot = Rules::fromSettings()->toArray();
                }
                $m->forceFill(['live_lock' => $m->court_id, 'started_at' => now(), 'started_by' => $actor->id])->save();
                MatchGame::query()->firstOrCreate(['match_id' => $m->id, 'game_no' => 1]);
            });
        } catch (InsufficientBalance $e) {
            $this->fail('match.player_cannot_pay', ['name' => $e->user->name]);
        } catch (QueryException $e) {
            // live_lock unique index: another match grabbed the court at the same instant.
            if (str_contains(strtolower($e->getMessage()), 'unique')) {
                $this->fail('match.court_busy');
            }
            throw $e;
        }

        $match->refresh();
        Audit::log('match.started', $match);
        $this->notifier->send($match->activePlayers()->with('user')->get()->pluck('user'), __('notify.match_started_title'), __('notify.match_started_body'), route('live'), 'radio');
        $this->feed->publish($match->court);

        return $match;
    }

    /** One tap: team score +1 and the chosen player's individual score +1. */
    public function recordPoint(GameMatch $match, int $playerId, User $actor, ?string $key = null): ScoreState
    {
        abort_unless($actor->can('score.edit'), 403);
        $key = $key ?: (string) Str::uuid();

        $state = DB::transaction(function () use ($match, $playerId, $actor, $key) {
            $m = GameMatch::query()->lockForUpdate()->findOrFail($match->id);
            if (ScoreEvent::query()->where('idempotency_key', $key)->exists()) {
                return ScoreState::for($m); // double tap / retry
            }
            if ($m->status !== MatchStatus::InProgress) {
                $this->fail('match.not_live');
            }
            $player = MatchPlayer::query()->where('match_id', $m->id)->where('user_id', $playerId)->where('status', 'active')->first();
            if (! $player || ! $player->team) {
                $this->fail('match.player_not_in_match');
            }

            $state = ScoreState::for($m);
            if ($state->isDecided()) {
                $this->fail('match.already_decided');
            }
            // Side-out scoring: only the serving side can win a point.
            if ($state->rules->isSideOut()) {
                if ($state->serveNeedsSetup || ! $state->servingTeam) {
                    $this->fail('match.serve_first');
                }
                if ((int) $player->team !== $state->servingTeam || $playerId !== $state->server) {
                    $this->fail('match.only_serving_scores');
                }
            }

            ScoreEvent::query()->create([
                'match_id' => $m->id,
                'sequence' => $this->nextSequence($m),
                'type' => 'point',
                'game_no' => $state->currentGame,
                'team' => $player->team,
                'credited_player_id' => $playerId,
                'idempotency_key' => $key,
                'created_by' => $actor->id,
            ]);

            return $this->syncCaches($m);
        });

        $this->feed->publish($match->court);

        return $state;
    }

    /** Switch a live match between side-out (service over) and rally scoring. */
    public function setServeMode(GameMatch $match, string $mode, User $actor): ScoreState
    {
        abort_unless($actor->can('score.edit'), 403);
        if (! in_array($mode, ['side_out', 'rally'], true)) {
            $this->fail('match.bad_request');
        }
        $state = DB::transaction(function () use ($match, $mode) {
            $m = GameMatch::query()->lockForUpdate()->findOrFail($match->id);
            if ($m->status !== MatchStatus::InProgress) {
                $this->fail('match.not_live');
            }
            $m->rules_snapshot = ['serve_mode' => $mode] + ($m->rules_snapshot ?? []);
            $m->save();

            return ScoreState::for($m);
        });
        Audit::log('match.serve_mode', $match, ['mode' => $mode]);
        $this->feed->publish($match->court);

        return $state;
    }

    /**
     * Side-out scoring: the serving side lost the rally (সার্ভিস কাটা). No point –
     * the service goes to the partner, or over to the other side.
     */
    public function serviceOver(GameMatch $match, User $actor, ?string $key = null): ScoreState
    {
        abort_unless($actor->can('score.edit'), 403);
        $key = $key ?: (string) Str::uuid();

        $state = DB::transaction(function () use ($match, $actor, $key) {
            $m = GameMatch::query()->lockForUpdate()->findOrFail($match->id);
            if (ScoreEvent::query()->where('idempotency_key', $key)->exists()) {
                return ScoreState::for($m);
            }
            if ($m->status !== MatchStatus::InProgress) {
                $this->fail('match.not_live');
            }
            $state = ScoreState::for($m);
            if ($state->isDecided()) {
                $this->fail('match.already_decided');
            }
            if (! $state->rules->isSideOut()) {
                $this->fail('match.bad_request');
            }
            if ($state->serveNeedsSetup || ! $state->servingTeam) {
                $this->fail('match.serve_first');
            }
            ScoreEvent::query()->create([
                'match_id' => $m->id, 'sequence' => $this->nextSequence($m), 'type' => 'serve_over',
                'game_no' => $state->currentGame, 'team' => $state->servingTeam, 'credited_player_id' => $state->server,
                'idempotency_key' => $key, 'created_by' => $actor->id,
            ]);

            return ScoreState::for($m);
        });

        $this->feed->publish($match->court);

        return $state;
    }

    /**
     * Who serves first and who receives first in the current game. From then on
     * the server is worked out automatically after every rally (BWF doubles rules).
     */
    public function setServe(GameMatch $match, int $serverId, int $receiverId, User $actor): ScoreState
    {
        abort_unless($actor->can('score.edit'), 403);

        $state = DB::transaction(function () use ($match, $serverId, $receiverId) {
            $m = GameMatch::query()->lockForUpdate()->findOrFail($match->id);
            if ($m->status !== MatchStatus::InProgress) {
                $this->fail('match.not_live');
            }
            $teams = $m->activePlayers()->pluck('team', 'user_id')->all();
            if (! isset($teams[$serverId], $teams[$receiverId]) || $teams[$serverId] === $teams[$receiverId]) {
                $this->fail('match.serve_invalid');
            }
            $game = ScoreState::for($m)->currentGame;
            $setup = $m->serve_setup ?? [];
            $setup[(string) $game] = ['server' => $serverId, 'receiver' => $receiverId];
            $m->forceFill(['serve_setup' => $setup])->save();
            Audit::log('score.serve_set', $m, ['game' => $game, 'server' => $serverId, 'receiver' => $receiverId]);

            return ScoreState::for($m);
        });

        $this->feed->publish($match->court);

        return $state;
    }

    /** Undo the last point by appending a reversal (the original row stays). */
    public function undo(GameMatch $match, User $actor, ?string $reason = null): ScoreState
    {
        abort_unless($actor->can('score.edit'), 403);

        $state = DB::transaction(function () use ($match, $actor, $reason) {
            $m = GameMatch::query()->lockForUpdate()->findOrFail($match->id);
            if ($m->status !== MatchStatus::InProgress) {
                $this->fail('match.not_live');
            }
            $last = ScoreState::for($m)->lastEventId;
            if (! $last) {
                $this->fail('match.nothing_to_undo');
            }
            $this->appendReversal($m, $last, $actor, $reason ?? __('match.undo'), false);
            Audit::log('score.undo', $m, ['event_id' => $last], $reason);

            return $this->syncCaches($m);
        });

        $this->feed->publish($match->court);

        return $state;
    }

    /**
     * Correct a recorded point (live or completed): the original stays, a reversal and
     * a replacement point are appended, and ratings are recalculated.
     */
    public function correct(ScoreEvent $event, int $newPlayerId, User $actor, string $reason): ScoreState
    {
        $match = GameMatch::query()->findOrFail($event->match_id);
        $perm = $match->status === MatchStatus::Completed ? 'score.correct_completed' : 'score.edit';
        abort_unless($actor->can($perm), 403);
        if (trim($reason) === '') {
            $this->fail('match.reason_required');
        }

        $state = DB::transaction(function () use ($match, $event, $newPlayerId, $actor, $reason) {
            $m = GameMatch::query()->lockForUpdate()->findOrFail($match->id);
            if (! in_array($m->status, [MatchStatus::InProgress, MatchStatus::Completed], true)) {
                $this->fail('match.not_live');
            }
            if ($event->type !== 'point' || ScoreEvent::query()->where('reverses_event_id', $event->id)->exists()) {
                $this->fail('match.event_not_correctable');
            }
            $player = MatchPlayer::query()->where('match_id', $m->id)->where('user_id', $newPlayerId)->where('status', 'active')->first();
            if (! $player) {
                $this->fail('match.player_not_in_match');
            }
            $before = ScoreState::for($m);

            $this->appendReversal($m, $event->id, $actor, $reason, true);
            ScoreEvent::query()->create([
                'match_id' => $m->id, 'sequence' => $this->nextSequence($m), 'type' => 'point',
                'game_no' => $event->game_no, 'team' => $player->team, 'credited_player_id' => $newPlayerId,
                'is_correction' => true, 'reason' => $reason, 'idempotency_key' => (string) Str::uuid(), 'created_by' => $actor->id,
            ]);
            $after = $this->syncCaches($m);

            if ($m->status === MatchStatus::Completed) {
                // A winner decided by a manager stays; otherwise follow the corrected score.
                if (! str_starts_with((string) $m->end_reason, 'manual:')) {
                    $m->forceFill(['winner_team' => $after->winner])->save();
                }
                $this->ratings->recordMatch($m->fresh());
            }
            Audit::log('score.corrected', $m, [
                'event_id' => $event->id,
                'before' => ['player' => $event->credited_player_id, 'games' => $before->games],
                'after' => ['player' => $newPlayerId, 'games' => $after->games],
            ], $reason);

            return $after;
        });

        $this->feed->publish($match->court);

        return $state;
    }

    public function complete(GameMatch $match, User $actor): GameMatch
    {
        abort_unless($actor->can('match.complete'), 403);

        DB::transaction(function () use ($match, $actor) {
            $m = GameMatch::query()->lockForUpdate()->findOrFail($match->id);
            if ($m->status !== MatchStatus::InProgress) {
                $this->fail('match.not_live');
            }
            $state = $this->syncCaches($m);
            if (! $state->isDecided()) {
                $this->fail('match.not_decided');
            }
            // Integrity rule: individual credits must add up to all points scored.
            if (array_sum($state->playerPoints) !== $state->totalPoints()) {
                $this->fail('match.points_mismatch');
            }

            $m->transitionTo(MatchStatus::Completed);
            $m->forceFill(['winner_team' => $state->winner, 'ended_at' => now(), 'ended_by' => $actor->id, 'live_lock' => null])->save();
            $this->closeEntries($m, QueueStatus::Done, $actor, null);
            $this->ratings->recordMatch($m);

            if ($m->isTournament()) {
                app(TournamentService::class)->onMatchCompleted($m);
            }
        });

        $match->refresh();
        Audit::log('match.completed', $match, ['winner' => $match->winner_team]);
        $this->notifier->send($match->activePlayers()->with('user')->get()->pluck('user'),
            __('notify.result_title'), __('notify.result_body', ['team' => $match->teamName($match->winner_team)]), route('matches.show', $match), 'trophy');
        $this->queue->formNextMatch($actor);
        $this->feed->publish($match->court);

        return $match;
    }

    /**
     * Manager decides the winner (e.g. time ran out, or a player retired).
     * The match is completed with the chosen team as winner; credited points
     * still count toward ratings, and the decision is kept even if a point is
     * corrected later.
     */
    /**
     * Team ahead on the score: the decided winner, else more games won, else
     * more points in the current game. Null when level.
     */
    public static function scoreLeader(ScoreState $state): ?int
    {
        if ($state->winner) {
            return $state->winner;
        }
        if ($state->gamesWon[1] !== $state->gamesWon[2]) {
            return $state->gamesWon[1] > $state->gamesWon[2] ? 1 : 2;
        }
        $cur = $state->current();

        return $cur['t1'] === $cur['t2'] ? null : ($cur['t1'] > $cur['t2'] ? 1 : 2);
    }

    /** A reason is only needed when the declared team is not ahead on points. */
    public function declareWinner(GameMatch $match, int $team, User $actor, string $reason = ''): GameMatch
    {
        abort_unless($actor->can('match.complete'), 403);
        if (! in_array($team, [1, 2], true)) {
            $this->fail('match.bad_request');
        }

        DB::transaction(function () use ($match, $team, $actor, &$reason) {
            $m = GameMatch::query()->lockForUpdate()->findOrFail($match->id);
            if ($m->status !== MatchStatus::InProgress) {
                $this->fail('match.not_live');
            }
            $state = $this->syncCaches($m);
            if (array_sum($state->playerPoints) !== $state->totalPoints()) {
                $this->fail('match.points_mismatch');
            }
            if (trim($reason) === '') {
                if (self::scoreLeader($state) !== $team) {
                    $this->fail('match.reason_required');
                }
                $reason = __('match.declare_by_points');
            }
            $m->transitionTo(MatchStatus::Completed);
            $m->forceFill([
                'winner_team' => $team, 'ended_at' => now(), 'ended_by' => $actor->id, 'live_lock' => null,
                'end_reason' => 'manual: '.$reason,
            ])->save();
            $this->closeEntries($m, QueueStatus::Done, $actor, null);
            $this->ratings->recordMatch($m);

            if ($m->isTournament()) {
                app(TournamentService::class)->onMatchCompleted($m);
            }
            Audit::log('match.winner_declared', $m, ['winner' => $team, 'score_leader' => $state->winner, 'games' => $state->games], $reason);
        });

        $match->refresh();
        $this->notifier->send($match->activePlayers()->with('user')->get()->pluck('user'),
            __('notify.result_title'), __('notify.result_body', ['team' => $match->teamName($match->winner_team)]), route('matches.show', $match), 'trophy');
        $this->queue->formNextMatch($actor);
        $this->feed->publish($match->court);

        return $match;
    }

    /**
     * Staff builds a match by hand: 2 players (singles) or 4 (doubles).
     * For doubles, $team1 holds the two Team A players; if empty the system balances
     * the teams. Players waiting in the queue are taken out of it for this match.
     * With $startNow the match starts at once when the court is free.
     *
     * @param  array<int>  $playerIds
     * @param  array<int>  $team1
     */
    public function createManual(array $playerIds, array $team1, User $actor, bool $startNow = true): GameMatch
    {
        abort_unless($actor->can('match.start'), 403);
        $ids = array_values(array_unique(array_map('intval', $playerIds)));
        if (! in_array(count($ids), [2, 4], true)) {
            $this->fail('match.manual_count');
        }
        if (setting('maintenance.enabled')) {
            $this->fail('match.maintenance_on');
        }
        $team1 = array_values(array_unique(array_map('intval', $team1)));
        if (count($ids) === 2) {
            $team1 = [$ids[0]];
        } elseif ($team1 && (count($team1) !== 2 || array_diff($team1, $ids))) {
            $this->fail('match.teams_incomplete');
        }

        $match = DB::transaction(function () use ($ids, $team1, $actor) {
            $court = Court::query()->lockForUpdate()->findOrFail(Court::main()->id);
            // Picking someone still awaiting approval approves them (staff vouch for them).
            User::query()->whereIn('id', $ids)->where('status', UserStatus::Pending)->get()
                ->each(fn ($u) => $u->forceFill(['status' => UserStatus::Active, 'approved_at' => now(), 'approved_by' => $actor->id])->save());
            $users = User::query()->whereIn('id', $ids)->where('status', 'active')->get();
            if ($users->count() !== count($ids)) {
                $this->fail('match.manual_inactive');
            }
            // Nobody may be in two matches at once.
            $busy = MatchPlayer::query()->whereIn('user_id', $ids)->where('status', 'active')
                ->whereHas('match', fn ($q) => $q->whereIn('status', [...MatchStatus::pending(), MatchStatus::InProgress]))
                ->with('user')->first();
            if ($busy) {
                $this->fail('match.manual_busy', ['name' => $busy->user->name]);
            }

            $m = GameMatch::query()->create([
                'court_id' => $court->id,
                'status' => MatchStatus::Full,
                'fee_snapshot' => (string) setting('club.match_fee'),
                'rules_snapshot' => Rules::fromSettings()->toArray(),
                'created_by' => $actor->id,
                'end_reason' => null,
            ]);
            foreach ($ids as $uid) {
                MatchPlayer::query()->create(['match_id' => $m->id, 'user_id' => $uid]);
            }
            // Take anyone waiting in the queue out of it (they're playing now).
            QueueEntry::query()->whereIn('user_id', $ids)->where('status', QueueStatus::Waiting)
                ->update(['status' => QueueStatus::Assigned, 'match_id' => $m->id]);

            if (count($ids) === 4 && ! $team1) {
                $this->queue->assignBalancedTeams($m);
            } else {
                foreach ($m->players as $p) {
                    $p->forceFill(['team' => in_array($p->user_id, $team1, true) ? 1 : 2])->save();
                }
            }
            $m->transitionTo(MatchStatus::Ready);
            $m->forceFill(['ready_at' => now()])->save();

            return $m;
        });

        Audit::log('match.manual_created', $match, ['players' => $ids, 'format' => count($ids) === 2 ? 'singles' : 'doubles']);

        $live = GameMatch::query()->where('court_id', $match->court_id)->where('status', MatchStatus::InProgress)->exists();
        if ($startNow && ! $live) {
            return $this->start($match, $actor);
        }
        $this->notifier->send($match->activePlayers()->with('user')->get()->pluck('user'),
            __('notify.match_ready_title'), __('notify.match_ready_body'), route('queue'), 'list-ordered');
        $this->feed->publish($match->court);

        return $match->refresh();
    }

    /** Stopped mid-way: no rating; any fee decision is a separate Admin refund. */
    public function abandon(GameMatch $match, User $actor, string $reason): void
    {
        abort_unless($actor->can('match.complete'), 403);
        DB::transaction(function () use ($match, $actor, $reason) {
            $m = GameMatch::query()->lockForUpdate()->findOrFail($match->id);
            $m->transitionTo(MatchStatus::Abandoned);
            $m->forceFill(['ended_at' => now(), 'ended_by' => $actor->id, 'live_lock' => null, 'end_reason' => $reason])->save();
            $this->closeEntries($m, QueueStatus::Done, $actor, $reason);
        });
        Audit::log('match.abandoned', $match, [], $reason);
        $this->queue->formNextMatch($actor);
        $this->feed->publish($match->court);
    }

    /** Cancel before start: players return to the queue keeping their original place. */
    public function cancel(GameMatch $match, User $actor, string $reason): void
    {
        abort_unless($actor->can('queue.edit'), 403);
        DB::transaction(function () use ($match, $actor, $reason) {
            $m = GameMatch::query()->lockForUpdate()->findOrFail($match->id);
            $m->transitionTo(MatchStatus::Cancelled);
            $m->forceFill(['ended_at' => now(), 'ended_by' => $actor->id, 'end_reason' => $reason])->save();
            QueueEntry::query()->where('match_id', $m->id)->where('status', QueueStatus::Assigned)
                ->update(['status' => QueueStatus::Waiting, 'match_id' => null]);
        });
        Audit::log('match.cancelled', $match, [], $reason);
        $this->feed->publish($match->court);
    }

    /**
     * Before start: mark a player absent / withdrawn and pull the next eligible
     * player from the queue. With nobody waiting the match is cancelled.
     */
    public function replacePlayer(GameMatch $match, int $userId, string $status, User $actor, string $reason): void
    {
        abort_unless($actor->can('queue.edit'), 403);
        if (! in_array($status, ['no_show', 'withdrawn'], true)) {
            $this->fail('match.bad_request');
        }

        $cancel = DB::transaction(function () use ($match, $userId, $status, $actor, $reason) {
            $m = GameMatch::query()->lockForUpdate()->findOrFail($match->id);
            if ($m->status !== MatchStatus::Ready || $m->isTournament()) {
                $this->fail('match.not_ready');
            }
            if ($m->activePlayers()->count() !== 4) {
                $this->fail('match.singles_no_teams'); // singles: cancel instead
            }
            $p = MatchPlayer::query()->where('match_id', $m->id)->where('user_id', $userId)->where('status', 'active')->firstOrFail();
            $p->forceFill(['status' => $status, 'team' => null])->save();
            $entry = QueueEntry::query()->where('match_id', $m->id)->where('user_id', $userId)->first();
            if ($entry) {
                $this->queue->close($entry, QueueStatus::Removed, $actor, $reason);
            }

            $next = $this->queue->ordered()->first();
            if (! $next) {
                return true;
            }
            MatchPlayer::query()->updateOrCreate(['match_id' => $m->id, 'user_id' => $next->user_id], ['status' => 'active', 'team' => null]);
            $next->forceFill(['status' => QueueStatus::Assigned, 'match_id' => $m->id])->save();
            $this->queue->assignBalancedTeams($m);
            $this->notifier->send($next->user, __('notify.match_ready_title'), __('notify.match_ready_body'), route('queue'), 'list-ordered');

            return false;
        });

        Audit::log('match.player_'.$status, $match, ['user_id' => $userId], $reason);
        if ($cancel) {
            $this->cancel($match, $actor, $reason);
        }
        $this->feed->publish($match->court);
    }

    /** Manual team override. Before/after, reason, actor and time go to the audit log. */
    public function overrideTeams(GameMatch $match, array $team1, User $actor, string $reason): void
    {
        $live = $match->status === MatchStatus::InProgress;
        abort_unless($actor->can('match.team_override'), 403);
        if (trim($reason) === '') {
            $this->fail('match.reason_required');
        }
        if (! in_array($match->status, [MatchStatus::Ready, MatchStatus::InProgress], true) || $match->isTournament()) {
            $this->fail('match.not_ready');
        }
        if ($match->activePlayers()->count() !== 4) {
            $this->fail('match.singles_no_teams');
        }
        if ($live && $match->events()->exists()) {
            $this->fail('match.teams_locked_after_points');
        }

        DB::transaction(function () use ($match, $team1, $reason) {
            $players = $match->activePlayers()->get();
            $ids = $players->pluck('user_id')->all();
            $team1 = array_values(array_unique(array_map('intval', $team1)));
            if (count($team1) !== 2 || array_diff($team1, $ids)) {
                $this->fail('match.teams_incomplete');
            }
            $before = $players->mapWithKeys(fn ($p) => [$p->user_id => $p->team])->all();
            foreach ($players as $p) {
                $p->forceFill(['team' => in_array($p->user_id, $team1, true) ? 1 : 2])->save();
            }
            $after = $match->activePlayers()->get()->mapWithKeys(fn ($p) => [$p->user_id => $p->team])->all();
            Audit::log('match.team_override', $match, ['before' => $before, 'after' => $after, 'proposal' => $match->team_proposal['team1'] ?? null], $reason);
        });
        $this->feed->publish($match->court);
    }

    private function closeEntries(GameMatch $m, QueueStatus $status, User $actor, ?string $reason): void
    {
        QueueEntry::query()->where('match_id', $m->id)->where('status', QueueStatus::Assigned)->get()
            ->each(fn ($e) => $this->queue->close($e, $status, $actor, $reason));
    }

    private function appendReversal(GameMatch $m, int $eventId, User $actor, string $reason, bool $correction): void
    {
        $orig = ScoreEvent::query()->findOrFail($eventId);
        ScoreEvent::query()->create([
            'match_id' => $m->id, 'sequence' => $this->nextSequence($m), 'type' => 'reversal',
            'game_no' => $orig->game_no, 'team' => $orig->team, 'credited_player_id' => $orig->credited_player_id,
            'reverses_event_id' => $eventId, 'is_correction' => $correction, 'reason' => $reason,
            'idempotency_key' => (string) Str::uuid(), 'created_by' => $actor->id,
        ]);
    }

    private function nextSequence(GameMatch $m): int
    {
        return (int) ScoreEvent::query()->where('match_id', $m->id)->max('sequence') + 1;
    }

    /** Refresh match_games rows and per-player point caches from the event stream. */
    private function syncCaches(GameMatch $m): ScoreState
    {
        $state = ScoreState::for($m);
        foreach ($state->games as $g) {
            MatchGame::query()->updateOrCreate(['match_id' => $m->id, 'game_no' => $g['no']],
                ['team1_score' => $g['t1'], 'team2_score' => $g['t2'], 'winner_team' => $g['winner']]);
        }
        MatchGame::query()->where('match_id', $m->id)->whereNotIn('game_no', array_keys($state->games) ?: [0])
            ->where('game_no', '>', 1)->delete();
        foreach (MatchPlayer::query()->where('match_id', $m->id)->get() as $p) {
            $p->forceFill(['points' => $state->playerPoints[$p->user_id] ?? 0])->save();
        }

        return $state;
    }
}
