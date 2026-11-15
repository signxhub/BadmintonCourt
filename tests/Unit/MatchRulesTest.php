<?php

namespace Tests\Unit;

use App\Domain\Match\Rules;
use App\Domain\Match\TeamBalancer;
use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MatchRulesTest extends TestCase
{
    public function test_game_winner_with_deuce(): void
    {
        $r = new Rules(21, 1, true, 2, 30);
        $this->assertNull($r->gameWinner(20, 20));
        $this->assertNull($r->gameWinner(21, 20));
        $this->assertSame(1, $r->gameWinner(22, 20));
        $this->assertSame(2, $r->gameWinner(19, 21));
        $this->assertSame(1, $r->gameWinner(30, 29)); // cap
    }

    public function test_game_winner_without_deuce(): void
    {
        $r = new Rules(21, 3, false, 2, 30);
        $this->assertSame(1, $r->gameWinner(21, 20));
        $this->assertSame(2, $r->gamesToWin());
    }

    public function test_shutout_rule_wins_at_15_0_only(): void
    {
        $r = new Rules(21, 1, true, 2, 30, 15);
        $this->assertSame(1, $r->gameWinner(15, 0));
        $this->assertSame(2, $r->gameWinner(0, 15));
        $this->assertNull($r->gameWinner(15, 1));   // plays on
        $this->assertNull($r->gameWinner(14, 0));
        $this->assertSame(1, $r->gameWinner(21, 1)); // then the normal rule
        $this->assertNull((new Rules(21, 1, true, 2, 30, 0))->gameWinner(15, 0)); // off
        $this->assertSame(0, Rules::fromArray(['points_per_game' => 21])->shutout); // old matches unaffected
    }

    public function test_balancer_matches_srs_example(): void
    {
        // Ratings 33, 20, 41, 50 → Team A (33, 41) avg 37 vs Team B (20, 50) avg 35, D = 2
        $res = (new TeamBalancer)->balance([1 => 33, 2 => 20, 3 => 41, 4 => 50]);
        $this->assertEqualsCanonicalizing([1, 3], $res['team1']);
        $this->assertEqualsCanonicalizing([2, 4], $res['team2']);
        $this->assertEquals(2.0, $res['diff']);
    }

    public function test_balancer_avoids_repeat_partners_on_tie(): void
    {
        $res = (new TeamBalancer)->balance([1 => 25, 2 => 25, 3 => 25, 4 => 25], ['1-2' => 3, '1-3' => 1]);
        $this->assertEqualsCanonicalizing([1, 4], $res['team1']);
    }

    public function test_money_paisa_round_trip(): void
    {
        $this->assertSame(3050, Money::toPaisa('30.5'));
        $this->assertSame('30.50', Money::fromPaisa(3050));
        $this->assertSame(-1200, Money::toPaisa('-12'));
        $this->assertSame(3030, Money::sumToPaisa(30.299999999));
    }
}
