<?php

namespace Tests\Feature;

use App\Domain\Finance\FinanceBook;
use App\Domain\Match\MatchService;
use App\Domain\Tournament\TournamentService;
use App\Enums\MatchStatus;
use App\Enums\TournamentStatus;
use App\Models\GameMatch;
use App\Models\PlayerRating;
use App\Models\Tournament;
use Tests\Feature\Concerns\ClubFixtures;
use Tests\TestCase;

class TournamentTest extends TestCase
{
    use ClubFixtures;

    private function make(string $format, int $teams, array $extra = []): Tournament
    {
        $admin = $this->admin ??= $this->staff();
        $svc = app(TournamentService::class);
        $t = $svc->create(['name' => 'Cup', 'format' => $format, 'entry_fee' => 0, 'fee_mode' => 'free'] + $extra, $admin);
        for ($i = 0; $i < $teams; $i++) {
            [$a, $b] = $this->players(2, '0');
            $svc->addTeam($t, $a, $b, "Team $i", $admin);
        }

        return $t;
    }

    private $admin;

    /** Plays a ready tournament match to a 21-x win for the given side. */
    private function win(GameMatch $m, int $side): void
    {
        $svc = app(MatchService::class);
        $svc->start($m, $this->admin);
        $scorer = $m->activePlayers()->where('team', $side)->value('user_id');
        for ($i = 0; $i < 21; $i++) {
            $svc->recordPoint($m, $scorer, $this->admin);
        }
        $svc->complete($m, $this->admin);
    }

    public function test_knockout_with_byes_runs_to_a_champion(): void
    {
        $t = $this->make('knockout', 3);
        app(TournamentService::class)->generateFixtures($t, $this->admin);
        $t->refresh();
        $this->assertSame(TournamentStatus::Ongoing, $t->status);

        // 3 teams → bracket of 4: one bye, one semi, then final.
        $ready = $t->matches()->where('status', MatchStatus::Ready)->get();
        $this->assertCount(1, $ready);
        $this->win($ready->first(), 1);

        $final = $t->matches()->where('stage', 'final')->firstOrFail();
        $this->assertSame(MatchStatus::Ready, $final->status);
        $this->win($final, 2);

        $t->refresh();
        $this->assertSame(TournamentStatus::Completed, $t->status);
        $this->assertSame($final->team2_id, $t->champion_team_id);
        // Tournament matches count in the overall rating.
        $this->assertGreaterThan(0, PlayerRating::query()->where('matches', '>', 0)->count());
    }

    public function test_league_round_robin_and_standings(): void
    {
        $t = $this->make('league', 4);
        app(TournamentService::class)->generateFixtures($t, $this->admin);
        $this->assertSame(6, $t->matches()->count()); // 4C2

        foreach ($t->matches()->orderBy('id')->get() as $m) {
            $this->win($m->fresh(), 1);
        }
        $table = app(TournamentService::class)->standings($t);
        $this->assertSame(12, $table->sum('pts'));
        $this->assertSame(TournamentStatus::Completed, $t->fresh()->status);
        $this->assertSame($table[0]['team']->id, $t->fresh()->champion_team_id);
    }

    public function test_group_stage_feeds_knockout(): void
    {
        $t = $this->make('group_knockout', 4, ['groups_count' => 2, 'advance_per_group' => 1]);
        app(TournamentService::class)->generateFixtures($t, $this->admin);
        $this->assertSame(2, $t->matches()->where('stage', 'group')->count());
        foreach ($t->matches()->where('stage', 'group')->get() as $m) {
            $this->win($m, 1);
        }
        $final = $t->matches()->where('stage', 'final')->firstOrFail();
        $this->assertSame(MatchStatus::Ready, $final->status);
    }

    public function test_registration_charges_wallet_and_needs_partner_confirmation(): void
    {
        $admin = $this->staff();
        $svc = app(TournamentService::class);
        $t = $svc->create(['name' => 'Open', 'format' => 'knockout', 'entry_fee' => 100, 'fee_mode' => 'wallet'], $admin);
        $svc->setStatus($t, TournamentStatus::Registration, $admin);
        [$cap, $partner] = $this->players(2, '150');

        $team = $svc->register($t->fresh(), $cap, $partner, 'Smashers');
        $this->assertSame('pending', $team->status);
        $this->assertSame('50.00', $cap->fresh()->wallet->balance);

        $svc->confirmPartner($team, $partner);
        $this->assertSame('confirmed', $team->fresh()->status);
        $this->assertSame('50.00', $partner->fresh()->wallet->balance);
        $this->assertSame(20000, app(FinanceBook::class)->feeIncome(today(), today())['tournament_fees']);
    }
}
