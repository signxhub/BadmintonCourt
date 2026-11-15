<?php

namespace Tests\Feature;

use App\Domain\Finance\FinanceBook;
use App\Domain\Match\ClubDayService;
use App\Domain\Match\Commentary;
use App\Domain\Match\LiveFeed;
use App\Domain\Match\MatchService;
use App\Domain\Match\QueueService;
use App\Domain\Match\ScoreState;
use App\Domain\Wallet\WalletService;
use App\Enums\MatchStatus;
use App\Enums\QueueStatus;
use App\Models\FreePlayGrant;
use App\Models\GameMatch;
use App\Models\PlayerMatchStat;
use App\Models\PlayerRating;
use App\Models\QueueEntry;
use App\Models\ScoreEvent;
use App\Support\Settings;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Feature\Concerns\ClubFixtures;
use Tests\TestCase;

class MatchFlowTest extends TestCase
{
    use ClubFixtures;

    private function queue(): QueueService
    {
        return app(QueueService::class);
    }

    private function svc(): MatchService
    {
        return app(MatchService::class);
    }

    /** Plays points until team 1 reaches the target with credits alternating between its players. */
    private function play(GameMatch $m, array $sequence): void
    {
        $admin = $this->admin ??= $this->staff();
        foreach ($sequence as $playerId) {
            $this->svc()->recordPoint($m, $playerId, $admin);
        }
    }

    private $admin;

    private function readyMatch(?array &$players = null): GameMatch
    {
        $players = $this->players(4);
        foreach ($players as $p) {
            $this->queue()->join($p);
        }

        return GameMatch::query()->firstOrFail();
    }

    public function test_four_waiting_members_form_a_balanced_ready_match(): void
    {
        $m = $this->readyMatch($players);
        $this->assertSame(MatchStatus::Ready, $m->status);
        $this->assertSame('30.00', $m->fee_snapshot);
        $this->assertSame(2, $m->activePlayers()->where('team', 1)->count());
        $this->assertSame(2, $m->activePlayers()->where('team', 2)->count());
        $this->assertSame(4, QueueEntry::query()->where('status', QueueStatus::Assigned)->count());
        // No fee is taken before the match starts.
        $this->assertSame('300.00', $players[0]->fresh()->wallet->balance);
    }

    public function test_member_cannot_join_twice_but_can_join_without_balance(): void
    {
        [$a] = $this->players(1);
        $this->queue()->join($a);
        try {
            $this->queue()->join($a);
            $this->fail('duplicate join');
        } catch (ValidationException) {
        }

        // An empty wallet no longer blocks play: the fee is charged into a negative balance.
        $broke = $this->makeUser();
        $this->queue()->join($broke);
        $this->assertNotNull($this->queue()->activeEntry($broke));
    }

    public function test_free_play_grant_lets_member_join_and_play_for_free(): void
    {
        $admin = $this->staff();
        $free = $this->makeUser();
        app(WalletService::class)->grantFreePlay($free, 'birthday', $admin);
        $others = $this->players(3);
        $this->queue()->join($free);
        foreach ($others as $o) {
            $this->queue()->join($o);
        }
        $m = GameMatch::query()->firstOrFail();
        $this->svc()->start($m, $admin);

        $this->assertSame('0.00', (string) $m->players()->where('user_id', $free->id)->value('fee_amount'));
        $this->assertSame('270.00', $others[0]->fresh()->wallet->balance);
        $this->assertNotNull(FreePlayGrant::query()->first()->used_at);
    }

    public function test_start_deducts_fee_atomically_and_blocks_second_live_match(): void
    {
        $admin = $this->staff();
        $m = $this->readyMatch($players);
        $this->svc()->start($m, $admin);

        $m->refresh();
        $this->assertSame(MatchStatus::InProgress, $m->status);
        $this->assertSame($m->court_id, $m->live_lock);
        foreach ($players as $p) {
            $this->assertSame('270.00', $p->fresh()->wallet->balance);
        }

        // A second ready match cannot start while the court is busy.
        foreach ($this->players(4) as $p) {
            $this->queue()->join($p);
        }
        $second = GameMatch::query()->where('id', '!=', $m->id)->firstOrFail();
        $this->expectException(ValidationException::class);
        $this->svc()->start($second, $admin);
    }

    public function test_player_without_money_goes_negative_and_staff_settle_in_cash(): void
    {
        $admin = $this->staff();
        $m = $this->readyMatch($players);
        app(WalletService::class)->adjust($players[2], 'debit', '300', 'test', $admin, 'drain');

        $this->svc()->start($m, $admin);
        $this->assertSame(MatchStatus::InProgress, $m->fresh()->status);
        $this->assertSame('-30.00', $players[2]->fresh()->wallet->balance);
        $this->assertSame('270.00', $players[0]->fresh()->wallet->balance);

        app(WalletService::class)->cashDeposit($players[2]->fresh(), '30', $admin, null, 'settle');
        $this->assertSame('0.00', $players[2]->fresh()->wallet->balance);
    }

    public function test_zero_match_fee_never_touches_the_wallet(): void
    {
        app(Settings::class)->set('club.match_fee', '0.00');
        $admin = $this->staff();
        $m = $this->readyMatch($players);
        $this->svc()->start($m, $admin);
        foreach ($players as $p) {
            $this->assertSame('300.00', $p->fresh()->wallet->balance);
        }
    }

    public function test_daily_fee_covers_every_match_of_the_club_day(): void
    {
        $days = app(ClubDayService::class);
        app(Settings::class)->set('club.day_fee', '100.00');
        $admin = $this->staff();
        [$a] = $this->players(1);

        // No open day yet → cannot pay the daily fee.
        try {
            $days->buyPass($a);
            $this->fail('day not open');
        } catch (ValidationException) {
        }
        $day = $days->start($admin);
        $days->buyPass($a);
        $this->assertSame('200.00', $a->fresh()->wallet->balance);
        try {
            $days->buyPass($a);
            $this->fail('pass twice');
        } catch (ValidationException) {
        }

        // A day-pass holder plays free; the others pay the match fee.
        $others = $this->players(3);
        foreach ([$a, ...$others] as $p) {
            $this->queue()->join($p);
        }
        $m = GameMatch::query()->firstOrFail();
        $this->svc()->start($m, $admin);
        $this->assertSame('200.00', $a->fresh()->wallet->balance);
        $this->assertSame('270.00', $others[0]->fresh()->wallet->balance);
        $this->assertNotNull($m->players()->where('user_id', $a->id)->value('day_pass_id'));

        $summary = $days->summary($day);
        $this->assertSame(1, $summary['passes']);
        $this->assertSame(10000, $summary['day_fees']);

        // After the day ends the pass is gone and the daily fee shows in finance.
        $days->end($admin);
        $this->assertNull($days->passFor($a));
        $this->assertSame(10000, app(FinanceBook::class)->feeIncome(today(), today())['day_fees']);
    }

    public function test_daily_fee_off_when_zero_and_day_controls_need_staff(): void
    {
        $days = app(ClubDayService::class);
        [$a] = $this->players(1);
        try {
            $days->start($a);
            $this->fail('member cannot open the day');
        } catch (HttpException) {
        }
        $days->start($this->staff());
        $this->expectException(ValidationException::class);
        $days->buyPass($a); // day fee is 0 by default → option off
    }

    public function test_scoring_undo_complete_and_rating(): void
    {
        $admin = $this->staff();
        $m = $this->readyMatch();
        $this->svc()->start($m, $admin);
        $t1 = $m->activePlayers()->where('team', 1)->pluck('user_id')->all();
        $t2 = $m->activePlayers()->where('team', 2)->pluck('user_id')->all();

        // 21-10: team 1 credits split 12 / 9, team 2 split 6 / 4
        $this->play($m, array_merge(array_fill(0, 6, $t2[0]), array_fill(0, 4, $t2[1]), array_fill(0, 12, $t1[0]), array_fill(0, 8, $t1[1])));
        // Wrong tap then undo
        $this->svc()->recordPoint($m, $t2[0], $admin);
        $this->svc()->undo($m, $admin);
        $this->play($m, [$t1[1]]);

        $state = ScoreState::for($m->fresh());
        $this->assertSame(1, $state->winner);
        $this->assertSame(['no' => 1, 't1' => 21, 't2' => 10, 'winner' => 1], $state->games[1]);
        $this->assertSame(31, $state->totalPoints());
        $this->assertSame(31, array_sum($state->playerPoints));
        $this->assertSame(1, ScoreEvent::query()->where('type', 'reversal')->count()); // undo kept as a row

        // No more points once decided.
        try {
            $this->svc()->recordPoint($m, $t1[0], $admin);
            $this->fail('points after decision');
        } catch (ValidationException) {
        }

        $this->svc()->complete($m, $admin);
        $m->refresh();
        $this->assertSame(MatchStatus::Completed, $m->status);
        $this->assertNull($m->live_lock);

        $stat = PlayerMatchStat::query()->where('user_id', $t1[0])->first();
        $this->assertEqualsWithDelta(12 / 31 * 100, $stat->match_rating, 0.0001);
        $this->assertEqualsWithDelta(100.0, PlayerMatchStat::query()->sum('match_rating'), 0.0001);
        $this->assertSame(1, PlayerRating::query()->find($t1[0])->wins);
    }

    public function test_correction_on_completed_match_recalculates_ratings(): void
    {
        $admin = $this->staff();
        $m = $this->readyMatch();
        $this->svc()->start($m, $admin);
        $t1 = $m->activePlayers()->where('team', 1)->pluck('user_id')->all();
        $this->play($m, array_fill(0, 21, $t1[0]));
        $this->svc()->complete($m, $admin);

        $event = ScoreEvent::query()->where('type', 'point')->first();
        $this->svc()->correct($event, $t1[1], $admin, 'credit given to wrong player');

        $this->assertEqualsWithDelta(20 / 21 * 100, PlayerRating::query()->find($t1[0])->rating, 0.0001);
        $this->assertEqualsWithDelta(1 / 21 * 100, PlayerRating::query()->find($t1[1])->rating, 0.0001);
        $this->assertNotNull(ScoreEvent::query()->find($event->id)); // original kept
        $this->assertDatabaseHas('activity_log', ['event' => 'score.corrected']);
    }

    public function test_best_of_three_uses_all_games_in_denominator(): void
    {
        app(Settings::class)->set('scoring.best_of', 3);
        app(Settings::class)->set('scoring.points_per_game', 5);
        app(Settings::class)->set('scoring.deuce', false);
        $admin = $this->staff();
        $m = $this->readyMatch();
        $this->svc()->start($m, $admin);
        [$a] = $m->activePlayers()->where('team', 1)->pluck('user_id')->all();
        [$b] = $m->activePlayers()->where('team', 2)->pluck('user_id')->all();

        $this->play($m, array_fill(0, 5, $a));          // G1 5-0
        $this->play($m, array_fill(0, 5, $b));          // G2 0-5
        $this->play($m, [$b, $b, ...array_fill(0, 5, $a)]); // G3 5-2
        $state = ScoreState::for($m->fresh());
        $this->assertSame([1 => 2, 2 => 1], $state->gamesWon);
        $this->svc()->complete($m, $admin);
        $this->assertEqualsWithDelta(10 / 17 * 100, PlayerMatchStat::query()->where('user_id', $a)->value('match_rating'), 0.0001);
    }

    public function test_fair_rotation_prefers_players_who_played_less_today(): void
    {
        $admin = $this->staff();
        $first = $this->readyMatch($veterans);
        $this->svc()->start($first, $admin);
        $t1 = $first->activePlayers()->where('team', 1)->pluck('user_id')->all();
        $this->play($first, array_fill(0, 21, $t1[0]));

        // Veterans rejoin while the match is still live, then 4 fresh players join later.
        $this->svc()->complete($first, $admin);
        foreach ($veterans as $v) {
            $this->queue()->join($v);
        }
        $fresh = $this->players(4);
        foreach ($fresh as $f) {
            $this->queue()->join($f);
        }

        // The veterans formed a match immediately (court empty) — rotation picks the fresh four next.
        $next = GameMatch::query()->where('status', MatchStatus::Ready)->firstOrFail();
        $this->svc()->cancel($next, $admin, 'test');
        $this->queue()->formNextMatch();
        $formed = GameMatch::query()->where('status', MatchStatus::Ready)->firstOrFail();
        $this->assertEqualsCanonicalizing(collect($fresh)->pluck('id')->all(), $formed->activePlayers()->pluck('user_id')->all());
    }

    public function test_no_show_is_replaced_from_the_queue(): void
    {
        $admin = $this->staff();
        $m = $this->readyMatch($players);
        [$extra] = $this->players(1);
        $this->queue()->join($extra);

        $this->svc()->replacePlayer($m, $players[0]->id, 'no_show', $admin, 'not at court');
        $ids = $m->activePlayers()->pluck('user_id')->all();
        $this->assertContains($extra->id, $ids);
        $this->assertNotContains($players[0]->id, $ids);
        $this->assertSame(4, $m->activePlayers()->whereNotNull('team')->count());
    }

    public function test_cancel_returns_players_to_queue_and_team_override_is_audited(): void
    {
        $admin = $this->staff();
        $m = $this->readyMatch($players);
        $this->svc()->overrideTeams($m, [$players[0]->id, $players[1]->id], $admin, 'friends asked');
        $this->assertSame(1, $m->activePlayers()->where('user_id', $players[1]->id)->value('team'));
        $this->assertDatabaseHas('activity_log', ['event' => 'match.team_override']);

        $this->svc()->cancel($m, $admin, 'rain');
        $this->assertSame(4, QueueEntry::query()->where('status', QueueStatus::Waiting)->count());
    }

    public function test_abandoned_match_is_not_rated(): void
    {
        $admin = $this->staff();
        $m = $this->readyMatch();
        $this->svc()->start($m, $admin);
        $this->play($m, [$m->activePlayers()->first()->user_id]);
        $this->svc()->abandon($m, $admin, 'power cut');
        $this->assertSame(0, PlayerMatchStat::query()->count());
        $this->assertNull($m->fresh()->live_lock);
    }

    public function test_live_feed_file_is_written(): void
    {
        $admin = $this->staff();
        $m = $this->readyMatch();
        $this->svc()->start($m, $admin);
        $this->play($m, [$m->activePlayers()->first()->user_id]);
        $json = json_decode(file_get_contents(LiveFeed::path($m->court)), true);
        $this->assertSame($m->id, $json['live']['id']);
        $this->assertSame(1, $json['live']['current']['t1'] + $json['live']['current']['t2']);
    }

    public function test_manager_without_score_permission_cannot_score(): void
    {
        $admin = $this->staff();
        $m = $this->readyMatch();
        $this->svc()->start($m, $admin);
        $manager = $this->makeUser('manager');
        $this->expectException(HttpException::class);
        $this->svc()->recordPoint($m, $m->activePlayers()->first()->user_id, $manager);
    }

    public function test_manager_can_declare_the_winner_and_correction_keeps_it(): void
    {
        $admin = $this->staff();
        $m = $this->readyMatch();
        $this->svc()->start($m, $admin);
        $t1 = $m->activePlayers()->where('team', 1)->pluck('user_id')->all();
        $t2 = $m->activePlayers()->where('team', 2)->pluck('user_id')->all();
        $this->play($m, [...array_fill(0, 15, $t1[0]), ...array_fill(0, 10, $t2[0])]); // 15-10, undecided

        $manager = $this->makeUser('manager');
        $manager->givePermissionTo('match.complete');
        $this->svc()->declareWinner($m, 2, $manager, 'time up, team B led the last rally count');

        $m->refresh();
        $this->assertSame(MatchStatus::Completed, $m->status);
        $this->assertSame(2, $m->winner_team);
        $this->assertNull($m->live_lock);
        $this->assertTrue(PlayerMatchStat::query()->where('user_id', $t2[0])->value('won'));
        $this->assertEqualsWithDelta(15 / 25 * 100, PlayerMatchStat::query()->where('user_id', $t1[0])->value('match_rating'), 0.0001);
        $this->assertDatabaseHas('activity_log', ['event' => 'match.winner_declared']);

        // A later point correction does not overturn the manager's decision.
        $this->svc()->correct(ScoreEvent::query()->where('type', 'point')->first(), $t1[1], $admin, 'credit fix');
        $this->assertSame(2, $m->fresh()->winner_team);
    }

    public function test_declaring_a_winner_needs_permission_and_reason(): void
    {
        $admin = $this->staff();
        $m = $this->readyMatch();
        $this->svc()->start($m, $admin);
        try {
            $this->svc()->declareWinner($m, 1, $admin, '  ');
            $this->fail('reason required');
        } catch (ValidationException) {
        }
        $this->expectException(HttpException::class);
        $this->svc()->declareWinner($m, 1, $this->makeUser('manager'), 'x');
    }

    public function test_team_ahead_on_points_can_be_declared_without_a_reason(): void
    {
        $admin = $this->staff();
        $m = $this->readyMatch();
        $this->svc()->start($m, $admin);
        $a = $m->activePlayers()->where('team', 1)->value('user_id');
        $this->svc()->recordPoint($m, $a, $admin);
        try {
            $this->svc()->declareWinner($m, 2, $admin, '');
            $this->fail('the trailing team still needs a reason');
        } catch (ValidationException) {
        }
        $this->svc()->declareWinner($m, 1, $admin);
        $m->refresh();
        $this->assertSame(1, $m->winner_team);
        $this->assertSame('manual: '.__('match.declare_by_points'), $m->end_reason);
    }

    public function test_last_point_rule_cuts_the_side_on_it_whenever_the_other_side_scores(): void
    {
        app(Settings::class)->set('scoring.points_per_game', 15);
        app(Settings::class)->set('scoring.deuce', false);
        app(Settings::class)->set('scoring.last_point', 14);
        $admin = $this->staff();
        $m = $this->readyMatch();
        $this->svc()->start($m, $admin);
        $a = $m->activePlayers()->where('team', 1)->value('user_id');
        $c = $m->activePlayers()->where('team', 2)->value('user_id');
        $score = fn () => [ScoreState::for($m->fresh())->current()['t1'], ScoreState::for($m->fresh())->current()['t2']];

        for ($i = 0; $i < 14; $i++) {
            $this->svc()->recordPoint($m, $a, $admin);
        }
        $this->assertSame([14, 0], $score());
        $this->svc()->recordPoint($m, $c, $admin);       // 14–0, team 2 scores → team 1 drops to 13
        $this->assertSame([13, 1], $score());
        $lines = Commentary::lines($m->fresh(), ScoreState::for($m->fresh()));
        $this->assertContains('cut', array_column($lines, 'kind'));
        $this->svc()->recordPoint($m, $c, $admin);       // team 1 isn't on 14 any more → no cut
        $this->assertSame([13, 2], $score());
        $this->svc()->recordPoint($m, $a, $admin);       // back on 14
        $this->svc()->recordPoint($m, $c, $admin);       // cut again
        $this->assertSame([13, 3], $score());
        $this->svc()->undo($m, $admin);                  // undo restores 14–2
        $this->assertSame([14, 2], $score());
        $this->svc()->recordPoint($m, $a, $admin);       // 15–2 wins
        $s = ScoreState::for($m->fresh());
        $this->assertSame(1, $s->winner);
        $this->assertSame(18, $s->totalPoints());        // every rally counted for player shares
        $this->assertSame($s->totalPoints(), array_sum($s->playerPoints));

        $feed = json_decode(file_get_contents(LiveFeed::path($m->court)), true);
        $this->assertNotEmpty($feed['live']['commentary'] ?? []);
    }

    public function test_shutout_15_0_ends_the_game_but_15_1_plays_on(): void
    {
        app(Settings::class)->set('scoring.shutout_points', 15);
        $admin = $this->staff();
        $m = $this->readyMatch();
        $this->svc()->start($m, $admin);
        [$a] = $m->activePlayers()->where('team', 1)->pluck('user_id')->all();
        [$b] = $m->activePlayers()->where('team', 2)->pluck('user_id')->all();
        $this->play($m, array_fill(0, 15, $a));
        $this->assertSame(1, ScoreState::for($m->fresh())->winner);

        $m2 = $this->readyMatchAgain();
        $this->svc()->start($m2, $admin);
        [$c] = $m2->activePlayers()->where('team', 1)->pluck('user_id')->all();
        [$d] = $m2->activePlayers()->where('team', 2)->pluck('user_id')->all();
        $this->play($m2, [$d, ...array_fill(0, 15, $c)]);
        $this->assertNull(ScoreState::for($m2->fresh())->winner); // 15–1 continues
    }

    private function readyMatchAgain(): GameMatch
    {
        $this->svc()->complete(GameMatch::query()->where('status', MatchStatus::InProgress)->firstOrFail(), $this->admin);
        foreach ($this->players(4) as $p) {
            $this->queue()->join($p);
        }

        return GameMatch::query()->where('status', MatchStatus::Ready)->latest('id')->firstOrFail();
    }

    public function test_serve_follows_bwf_doubles_rotation(): void
    {
        $admin = $this->staff();
        $m = $this->readyMatch();
        $this->svc()->start($m, $admin);
        [$a, $b] = $m->activePlayers()->where('team', 1)->pluck('user_id')->all();
        [$c, $d] = $m->activePlayers()->where('team', 2)->pluck('user_id')->all();

        $this->assertTrue(ScoreState::for($m->fresh())->serveNeedsSetup);
        $this->svc()->setServe($m, $a, $c, $admin); // A serves to C, both from the right

        $check = function (int $server, string $court, int $receiver) use ($m) {
            $s = ScoreState::for($m->fresh());
            $this->assertSame([$server, $court, $receiver], [$s->server, $s->serverCourt, $s->receiver]);
        };
        $check($a, 'right', $c);
        $this->svc()->recordPoint($m, $a, $admin);  // 1–0 serving side wins: A switches, serves from left
        $check($a, 'left', $d);
        $this->svc()->recordPoint($m, $c, $admin);  // 1–1 serve passes: team 2 odd → left court player D
        $check($d, 'left', $a);
        $this->svc()->recordPoint($m, $d, $admin);  // 1–2 D wins own serve: switches to right
        $check($d, 'right', $b);
        $this->svc()->recordPoint($m, $b, $admin);  // 2–2 serve back to team 1, even → right court = B
        $check($b, 'right', $d);

        // Undo replays the rotation too.
        $this->svc()->undo($m, $admin);
        $check($d, 'right', $b);

        $feed = json_decode(file_get_contents(LiveFeed::path($m->court)), true);
        $this->assertSame($d, $feed['live']['serve']['server']);
        // Positions: team 1 swapped once (A left, B right), team 2 swapped once (D right, C left).
        $this->assertSame(['right' => $b, 'left' => $a], $feed['live']['serve']['positions'][1]);
        $this->assertSame(['right' => $d, 'left' => $c], $feed['live']['serve']['positions'][2]);
        $this->assertTrue($feed['live']['serve']['swap']);
    }

    public function test_side_out_service_over_rotation(): void
    {
        app(Settings::class)->set('scoring.serve_mode', 'side_out');
        $admin = $this->staff();
        $m = $this->readyMatch();
        $this->svc()->start($m, $admin);
        [$a, $b] = $m->activePlayers()->where('team', 1)->pluck('user_id')->all();
        [$c, $d] = $m->activePlayers()->where('team', 2)->pluck('user_id')->all();

        // No scoring before the first server is chosen.
        try {
            $this->svc()->recordPoint($m, $a, $admin);
            $this->fail('serve first');
        } catch (ValidationException) {
        }
        $this->svc()->setServe($m, $a, $c, $admin);

        $check = function (int $server, string $court, int $receiver, int $team, bool $only = false, int $hand = 1) use ($m) {
            $s = ScoreState::for($m->fresh());
            $this->assertSame([$server, $court, $receiver, $team], [$s->server, $s->serverCourt, $s->receiver, $s->servingTeam]);
            $this->assertSame($only, $s->serviceOnly);
            if (! $only) {
                $this->assertSame($hand, $s->serviceHand);
            }
        };
        $check($a, 'right', $c, 1, true);
        try {
            $this->svc()->recordPoint($m, $b, $admin);   // only the player serving now scores
            $this->fail('partner cannot score');
        } catch (ValidationException) {
        }
        $this->svc()->recordPoint($m, $a, $admin);       // 1–0: A moves to the left court and serves again
        $check($a, 'left', $d, 1, true);
        try {
            $this->svc()->recordPoint($m, $c, $admin);   // the receiving side cannot score
            $this->fail('only the serving side scores');
        } catch (ValidationException) {
        }
        $this->svc()->serviceOver($m, $admin);           // first side has one service → over to team 2, right court
        $check($c, 'right', $b, 2);
        $this->svc()->recordPoint($m, $c, $admin);       // 1–1: C moves left
        $check($c, 'left', $a, 2);
        $this->svc()->serviceOver($m, $admin);           // partner's (second) service
        $check($d, 'right', $b, 2, false, 2);
        $this->svc()->serviceOver($m, $admin);           // back to team 1, right court player (B)
        $check($b, 'right', $d, 1);
        $this->svc()->serviceOver($m, $admin);
        $check($a, 'left', $c, 1, false, 2);

        $this->svc()->undo($m, $admin);                  // undo takes back the service over
        $check($b, 'right', $d, 1);
        $this->assertSame(['no' => 1, 't1' => 1, 't2' => 1, 'winner' => null], ScoreState::for($m->fresh())->current());

        $feed = json_decode(file_get_contents(LiveFeed::path($m->court)), true);
        $this->assertTrue($feed['live']['serve']['side_out']);
        $this->assertSame(__('match.service_hand_1'), $feed['live']['serve']['hand_label']);
    }

    public function test_side_out_first_side_can_get_two_services_when_enabled(): void
    {
        app(Settings::class)->set('scoring.serve_mode', 'side_out');
        app(Settings::class)->set('scoring.first_hand_single', false);
        $admin = $this->staff();
        $m = $this->readyMatch();
        $this->svc()->start($m, $admin);
        [$a, $b] = $m->activePlayers()->where('team', 1)->pluck('user_id')->all();
        [$c] = $m->activePlayers()->where('team', 2)->pluck('user_id')->all();
        $this->svc()->setServe($m, $a, $c, $admin);
        $this->svc()->serviceOver($m, $admin);
        $s = ScoreState::for($m->fresh());
        $this->assertSame([$b, 1, 2], [$s->server, $s->servingTeam, $s->serviceHand]);
    }

    public function test_live_match_can_switch_to_side_out_and_new_matches_pick_up_rule_changes(): void
    {
        $admin = $this->staff();
        $m = $this->readyMatch();                                        // formed under rally scoring
        app(Settings::class)->set('scoring.serve_mode', 'side_out');    // admin changes the rule before it starts
        $this->svc()->start($m, $admin);
        $this->assertTrue(ScoreState::for($m->fresh())->rules->isSideOut());

        $this->svc()->setServeMode($m, 'rally', $admin);
        $this->assertFalse(ScoreState::for($m->fresh())->rules->isSideOut());
    }

    public function test_service_over_is_only_for_side_out_scoring(): void
    {
        $admin = $this->staff();
        $m = $this->readyMatch();
        $this->svc()->start($m, $admin);
        [$a] = $m->activePlayers()->where('team', 1)->pluck('user_id')->all();
        [$c] = $m->activePlayers()->where('team', 2)->pluck('user_id')->all();
        $this->svc()->setServe($m, $a, $c, $admin);
        $this->expectException(ValidationException::class);
        $this->svc()->serviceOver($m, $admin);
    }

    public function test_serve_needs_players_from_both_teams(): void
    {
        $admin = $this->staff();
        $m = $this->readyMatch();
        $this->svc()->start($m, $admin);
        [$a, $b] = $m->activePlayers()->where('team', 1)->pluck('user_id')->all();
        $this->expectException(ValidationException::class);
        $this->svc()->setServe($m, $a, $b, $admin);
    }

    public function test_staff_creates_and_starts_a_singles_match(): void
    {
        $admin = $this->staff();
        [$a, $b] = $this->players(2);
        $m = $this->svc()->createManual([$a->id, $b->id], [], $admin, true);

        $this->assertSame(MatchStatus::InProgress, $m->status);
        $this->assertTrue($m->fresh()->isSingles());
        $this->assertSame('270.00', $a->fresh()->wallet->balance); // fee taken at start

        // Singles serve: server alternates courts with their own score and the serve follows the rally winner.
        $this->svc()->setServe($m, $a->id, $b->id, $admin);
        $s = ScoreState::for($m->fresh());
        $this->assertSame([$a->id, 'right', $b->id], [$s->server, $s->serverCourt, $s->receiver]);
        $this->svc()->recordPoint($m, $a->id, $admin);
        $s = ScoreState::for($m->fresh());
        $this->assertSame([$a->id, 'left', $b->id], [$s->server, $s->serverCourt, $s->receiver]);
        $this->svc()->recordPoint($m, $b->id, $admin);
        $s = ScoreState::for($m->fresh());
        $this->assertSame([$b->id, 'left', $a->id], [$s->server, $s->serverCourt, $s->receiver]);

        $this->play($m, array_fill(0, 20, $a->id));
        $this->svc()->complete($m, $admin);
        $this->assertEqualsWithDelta(21 / 22 * 100, PlayerMatchStat::query()->where('user_id', $a->id)->value('match_rating'), 0.0001);
    }

    public function test_staff_creates_doubles_with_chosen_teams_and_takes_players_out_of_the_queue(): void
    {
        $admin = $this->staff();
        [$a, $b, $c, $d] = $this->players(4);
        $this->queue()->join($a); // waiting in the queue
        $m = $this->svc()->createManual([$a->id, $b->id, $c->id, $d->id], [$a->id, $c->id], $admin, false);

        $this->assertSame(MatchStatus::Ready, $m->status);
        $this->assertSame(1, $m->players()->where('user_id', $c->id)->value('team'));
        $this->assertSame(QueueStatus::Assigned, QueueEntry::query()->where('user_id', $a->id)->first()->status);

        // Nobody can be put in a second match or join the queue meanwhile.
        try {
            $this->svc()->createManual([$a->id, $this->players(1)[0]->id], [], $admin);
            $this->fail('busy player');
        } catch (ValidationException) {
        }
        $this->expectException(ValidationException::class);
        $this->queue()->join($b);
    }

    public function test_manual_match_needs_two_or_four_players_and_permission(): void
    {
        $admin = $this->staff();
        try {
            $this->svc()->createManual(collect($this->players(3))->pluck('id')->all(), [], $admin);
            $this->fail('3 players');
        } catch (ValidationException) {
        }
        $this->expectException(HttpException::class);
        $this->svc()->createManual(collect($this->players(2))->pluck('id')->all(), [], $this->makeUser('manager'));
    }
}
