<?php

namespace App\Domain\Tournament;

use App\Domain\Finance\FinanceBook;
use App\Domain\Match\LiveFeed;
use App\Domain\Match\Rules;
use App\Domain\Notify\Notifier;
use App\Domain\Wallet\InsufficientBalance;
use App\Domain\Wallet\WalletLedger;
use App\Enums\MatchStatus;
use App\Enums\TournamentStatus;
use App\Enums\WalletTxType;
use App\Models\Court;
use App\Models\FinanceCategory;
use App\Models\FinancialAccount;
use App\Models\GameMatch;
use App\Models\MatchPlayer;
use App\Models\Tournament;
use App\Models\TournamentTeam;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TournamentService
{
    public function __construct(private WalletLedger $ledger, private FinanceBook $book, private Notifier $notifier, private LiveFeed $feed) {}

    private function fail(string $key, array $r = []): never
    {
        throw ValidationException::withMessages(['tournament' => __($key, $r)]);
    }

    public function create(array $data, User $actor): Tournament
    {
        abort_unless($actor->can('tournament.manage'), 403);
        $t = Tournament::query()->create($data + [
            'status' => TournamentStatus::Draft,
            'rules_snapshot' => Rules::fromSettings()->toArray(),
            'created_by' => $actor->id,
        ]);
        Audit::log('tournament.created', $t);

        return $t;
    }

    public function setStatus(Tournament $t, TournamentStatus $status, User $actor): void
    {
        abort_unless($actor->can('tournament.manage'), 403);
        $t->forceFill(['status' => $status])->save();
        Audit::log('tournament.status', $t, ['status' => $status->value]);
        if ($status === TournamentStatus::Registration) {
            $this->notifier->send(User::query()->where('status', 'active')->get(), __('notify.tournament_open_title'), $t->name, route('tournaments.show', $t), 'trophy');
        }
    }

    private function busyUserIds(Tournament $t): array
    {
        return $t->teams()->whereIn('status', ['pending', 'confirmed'])->get()->flatMap->memberIds()->all();
    }

    private function chargeEntry(Tournament $t, User $user, ?User $actor = null): void
    {
        if ($t->fee_mode !== 'wallet' || (float) $t->entry_fee <= 0) {
            return;
        }
        try {
            $this->ledger->debit($user, WalletTxType::TournamentFee, $t->entry_fee, "tournament:{$t->id}:user:{$user->id}", [
                'method' => 'wallet', 'source' => $t, 'actor_id' => $actor?->id ?? $user->id,
                'note' => $t->name,
            ]);
        } catch (InsufficientBalance) {
            $this->fail('tournament.low_balance', ['name' => $user->name, 'fee' => taka($t->entry_fee)]);
        }
    }

    /** Captain registers a pair; the partner must confirm. */
    public function register(Tournament $t, User $captain, User $partner, string $name): TournamentTeam
    {
        if (! $t->registrationOpen()) {
            $this->fail('tournament.registration_closed');
        }
        if ($captain->is($partner) || ! $partner->isActive()) {
            $this->fail('tournament.bad_partner');
        }
        $team = DB::transaction(function () use ($t, $captain, $partner, $name) {
            Tournament::query()->lockForUpdate()->find($t->id);
            if (array_intersect([$captain->id, $partner->id], $this->busyUserIds($t))) {
                $this->fail('tournament.already_registered');
            }
            if ($t->max_teams && $t->teams()->whereIn('status', ['pending', 'confirmed'])->count() >= $t->max_teams) {
                $this->fail('tournament.full');
            }
            $this->chargeEntry($t, $captain);

            return TournamentTeam::query()->create([
                'tournament_id' => $t->id, 'name' => trim($name) ?: $captain->name.' & '.$partner->name,
                'captain_id' => $captain->id, 'partner_id' => $partner->id, 'status' => 'pending',
            ]);
        });
        Audit::log('tournament.registered', $team);
        $this->notifier->send($partner, __('notify.partner_request_title'), __('notify.partner_request_body', ['name' => $captain->name, 'tournament' => $t->name]), route('tournaments.show', $t), 'users-round');

        return $team;
    }

    public function confirmPartner(TournamentTeam $team, User $partner): void
    {
        if ($team->partner_id !== $partner->id || $team->status !== 'pending') {
            abort(403);
        }
        DB::transaction(function () use ($team, $partner) {
            $this->chargeEntry($team->tournament, $partner);
            $team->forceFill(['status' => 'confirmed', 'confirmed_at' => now()])->save();
        });
        Audit::log('tournament.partner_confirmed', $team);
        $this->notifier->send($team->captain, __('notify.team_confirmed_title'), $team->name, route('tournaments.show', $team->tournament), 'users-round');
    }

    public function declinePartner(TournamentTeam $team, User $partner): void
    {
        if ($team->partner_id !== $partner->id || $team->status !== 'pending') {
            abort(403);
        }
        $team->forceFill(['status' => 'rejected'])->save();
        Audit::log('tournament.partner_declined', $team);
    }

    /** Staff adds a confirmed pair directly (e.g. paid in cash at the desk). */
    public function addTeam(Tournament $t, User $a, User $b, string $name, User $actor, bool $paidCash = false, ?int $accountId = null): TournamentTeam
    {
        abort_unless($actor->can('tournament.manage'), 403);
        if ($a->is($b)) {
            $this->fail('tournament.bad_partner');
        }

        return DB::transaction(function () use ($t, $a, $b, $name, $actor, $paidCash, $accountId) {
            if (array_intersect([$a->id, $b->id], $this->busyUserIds($t))) {
                $this->fail('tournament.already_registered');
            }
            if ($paidCash && (float) $t->entry_fee > 0) {
                $this->book->record([
                    'kind' => 'income', 'direction' => 'in', 'amount' => bcmul_safe($t->entry_fee, 2),
                    'financial_account_id' => $accountId ?? FinancialAccount::forMethod('cash')->id,
                    'category_id' => FinanceCategory::query()->where('slug', 'tournament_fee')->value('id'),
                    'party' => $a->name.' & '.$b->name, 'note' => $t->name, 'source' => $t,
                ]);
            } else {
                $this->chargeEntry($t, $a, $actor);
                $this->chargeEntry($t, $b, $actor);
            }
            $team = TournamentTeam::query()->create([
                'tournament_id' => $t->id, 'name' => trim($name) ?: $a->name.' & '.$b->name,
                'captain_id' => $a->id, 'partner_id' => $b->id, 'status' => 'confirmed', 'confirmed_at' => now(),
            ]);
            Audit::log('tournament.team_added', $team);

            return $team;
        });
    }

    public function withdrawTeam(TournamentTeam $team, User $actor, string $reason): void
    {
        abort_unless($actor->can('tournament.manage') || $actor->id === $team->captain_id, 403);
        if ($team->tournament->status === TournamentStatus::Ongoing) {
            $this->fail('tournament.already_started');
        }
        $team->forceFill(['status' => 'withdrawn'])->save();
        Audit::log('tournament.team_withdrawn', $team, [], $reason);
    }

    /** Builds the whole fixture list for the chosen format. */
    public function generateFixtures(Tournament $t, User $actor): void
    {
        abort_unless($actor->can('tournament.manage'), 403);
        if ($t->matches()->exists()) {
            $this->fail('tournament.fixtures_exist');
        }
        $teams = $t->teams()->where('status', 'confirmed')->orderBy('seed')->orderBy('id')->get();
        if ($teams->count() < 2) {
            $this->fail('tournament.need_two_teams');
        }

        DB::transaction(function () use ($t, $teams) {
            match ($t->format) {
                'league' => $this->roundRobin($t, $teams, 'league', null),
                'knockout' => $this->knockout($t, $teams),
                'group_knockout' => $this->groups($t, $teams),
            };
            $t->forceFill(['status' => TournamentStatus::Ongoing])->save();
        });
        Audit::log('tournament.fixtures_generated', $t);
        $this->feed->publish();
    }

    private function groups(Tournament $t, Collection $teams): void
    {
        $n = max(1, min($t->groups_count, intdiv($teams->count(), 2)));
        $labels = array_slice(range('A', 'H'), 0, $n);
        // Snake seeding keeps groups balanced.
        foreach ($teams->values() as $i => $team) {
            $round = intdiv($i, $n);
            $idx = $round % 2 === 0 ? $i % $n : $n - 1 - ($i % $n);
            $team->forceFill(['group_label' => $labels[$idx]])->save();
        }
        foreach ($labels as $label) {
            $this->roundRobin($t, $teams->where('group_label', $label)->values(), 'group', $label);
        }
    }

    /** Circle-method round robin: every pair meets once. */
    private function roundRobin(Tournament $t, Collection $teams, string $stage, ?string $group): void
    {
        $ids = $teams->pluck('id')->all();
        if (count($ids) % 2) {
            $ids[] = null; // bye
        }
        $n = count($ids);
        for ($round = 0; $round < $n - 1; $round++) {
            for ($i = 0; $i < $n / 2; $i++) {
                $a = $ids[$i];
                $b = $ids[$n - 1 - $i];
                if ($a && $b) {
                    $this->makeMatch($t, $stage, $round + 1, null, $a, $b, $group);
                }
            }
            $last = array_pop($ids);
            array_splice($ids, 1, 0, [$last]);
        }
    }

    private function knockout(Tournament $t, Collection $teams): void
    {
        $ids = $teams->pluck('id')->all();
        $size = 1;
        while ($size < count($ids)) {
            $size *= 2;
        }
        $ids = array_pad($ids, $size, null);
        // Standard seeding order so top seeds get the byes and meet late.
        $order = [0];
        for ($s = 1; $s < $size; $s *= 2) {
            $next = [];
            foreach ($order as $o) {
                $next[] = $o;
                $next[] = 2 * $s - 1 - $o;
            }
            $order = $next;
        }
        $slots = array_map(fn ($i) => $ids[$i], $order);

        $rounds = (int) log($size, 2);
        $prev = [];
        for ($r = 1; $r <= $rounds; $r++) {
            $count = $size >> $r;
            $stage = self::stageFor($count);
            $current = [];
            for ($i = 0; $i < $count; $i++) {
                $current[] = $this->makeMatch($t, $stage, $r, $i + 1,
                    $r === 1 ? $slots[$i * 2] : null, $r === 1 ? $slots[$i * 2 + 1] : null, null);
            }
            foreach ($prev as $i => $m) {
                $m->forceFill(['next_match_id' => $current[intdiv($i, 2)]->id, 'next_slot' => $i % 2 + 1])->save();
            }
            $prev = $current;
        }

        // Byes: a first-round match with one team advances immediately.
        foreach ($t->matches()->where('round_no', 1)->where('stage', self::stageFor($size / 2))->get() as $m) {
            if (($m->team1_id xor $m->team2_id)) {
                $m->forceFill(['status' => MatchStatus::Cancelled, 'winner_team' => $m->team1_id ? 1 : 2, 'end_reason' => 'bye'])->save();
                $this->advance($m);
            } elseif (! $m->team1_id && ! $m->team2_id) {
                $m->forceFill(['status' => MatchStatus::Cancelled, 'end_reason' => 'bye'])->save();
            }
        }
    }

    public static function stageFor(int $matchesInRound): string
    {
        return match ($matchesInRound) {
            1 => 'final', 2 => 'sf', 4 => 'qf', 8 => 'r16', default => 'r32',
        };
    }

    private function makeMatch(Tournament $t, string $stage, int $round, ?int $pos, ?int $team1, ?int $team2, ?string $group): GameMatch
    {
        $m = GameMatch::query()->create([
            'court_id' => Court::main()->id, 'tournament_id' => $t->id, 'stage' => $stage, 'round_no' => $round,
            'bracket_pos' => $pos, 'group_label' => $group, 'team1_id' => $team1, 'team2_id' => $team2,
            'status' => MatchStatus::Open, 'fee_snapshot' => 0, 'rules_snapshot' => $t->rules_snapshot,
        ]);
        $this->fillPlayers($m);

        return $m;
    }

    /** When both teams are known, seat the four players and mark the match ready. */
    private function fillPlayers(GameMatch $m): void
    {
        if (! $m->team1_id || ! $m->team2_id || $m->status !== MatchStatus::Open) {
            return;
        }
        foreach ([1 => $m->team1, 2 => $m->team2] as $side => $team) {
            foreach ($team->memberIds() as $uid) {
                MatchPlayer::query()->updateOrCreate(['match_id' => $m->id, 'user_id' => $uid], ['team' => $side, 'status' => 'active']);
            }
        }
        $m->forceFill(['status' => MatchStatus::Ready, 'ready_at' => now()])->save();
    }

    public function walkover(GameMatch $m, int $winnerSide, User $actor, string $reason): void
    {
        abort_unless($actor->can('tournament.manage'), 403);
        if (! $m->isTournament() || ! in_array($m->status, [MatchStatus::Ready, MatchStatus::Open], true)) {
            $this->fail('tournament.walkover_invalid');
        }
        $m->forceFill(['status' => MatchStatus::Cancelled, 'winner_team' => $winnerSide, 'end_reason' => 'walkover: '.$reason, 'ended_at' => now(), 'ended_by' => $actor->id])->save();
        Audit::log('tournament.walkover', $m, ['winner' => $winnerSide], $reason);
        $this->onMatchCompleted($m);
    }

    public function onMatchCompleted(GameMatch $m): void
    {
        $t = $m->tournament;
        if ($m->next_match_id) {
            $this->advance($m);
        } elseif ($m->stage === 'final' && $m->winner_team) {
            $this->finish($t, $m->winner_team === 1 ? $m->team1_id : $m->team2_id, $m->winner_team === 1 ? $m->team2_id : $m->team1_id);
        }

        $remaining = fn (string $stage) => $t->matches()->where('stage', $stage)->whereIn('status', MatchStatus::pending())->exists()
            || $t->matches()->where('stage', $stage)->where('status', MatchStatus::InProgress)->exists();

        if ($t->format === 'league' && ! $remaining('league')) {
            $table = $this->standings($t);
            if ($table->count() >= 2) {
                $this->finish($t, $table[0]['team']->id, $table[1]['team']->id);
            }
        }

        if ($t->format === 'group_knockout' && $m->stage === 'group' && ! $remaining('group')
            && ! $t->matches()->whereNotIn('stage', ['group'])->exists()) {
            $qualified = collect();
            foreach ($t->teams()->whereNotNull('group_label')->pluck('group_label')->unique()->sort() as $g) {
                $qualified = $qualified->merge($this->standings($t, $g)->take($t->advance_per_group)->pluck('team'));
            }
            // Cross-seed group winners first, runners-up after.
            $sorted = $qualified->values()->sortBy(fn ($team, $i) => $i % $t->advance_per_group)->values();
            $this->knockout($t, $sorted);
        }
    }

    private function advance(GameMatch $m): void
    {
        if (! $m->next_match_id || ! $m->winner_team) {
            return;
        }
        $winner = $m->winner_team === 1 ? $m->team1_id : $m->team2_id;
        $next = GameMatch::query()->find($m->next_match_id);
        $next->forceFill([$m->next_slot === 1 ? 'team1_id' : 'team2_id' => $winner])->save();
        $this->fillPlayers($next->fresh());
    }

    private function finish(Tournament $t, ?int $champion, ?int $runnerUp): void
    {
        $t->forceFill(['status' => TournamentStatus::Completed, 'champion_team_id' => $champion, 'runner_up_team_id' => $runnerUp])->save();
        Audit::log('tournament.completed', $t, ['champion' => $champion]);
        $team = TournamentTeam::query()->find($champion);
        if ($team) {
            $this->notifier->send(User::query()->where('status', 'active')->get(), __('notify.champion_title', ['tournament' => $t->name]), $team->name, route('tournaments.show', $t), 'trophy');
        }
    }

    /** @return Collection<int, array{team:TournamentTeam, p:int, w:int, l:int, gf:int, ga:int, pf:int, pa:int, pts:int}> */
    public function standings(Tournament $t, ?string $group = null): Collection
    {
        $teams = $t->teams()->where('status', 'confirmed')->when($group, fn ($q) => $q->where('group_label', $group))->get();
        $rows = $teams->mapWithKeys(fn ($team) => [$team->id => ['team' => $team, 'p' => 0, 'w' => 0, 'l' => 0, 'gf' => 0, 'ga' => 0, 'pf' => 0, 'pa' => 0, 'pts' => 0]])->all();

        $matches = $t->matches()->with('games')->whereIn('stage', $group ? ['group'] : ['league', 'group'])
            ->when($group, fn ($q) => $q->where('group_label', $group))
            ->where(fn ($q) => $q->where('status', MatchStatus::Completed)->orWhere(fn ($w) => $w->where('status', MatchStatus::Cancelled)->whereNotNull('winner_team')))
            ->get();

        foreach ($matches as $m) {
            foreach ([1 => $m->team1_id, 2 => $m->team2_id] as $side => $id) {
                if (! isset($rows[$id])) {
                    continue;
                }
                $other = 3 - $side;
                $rows[$id]['p']++;
                $won = $m->winner_team === $side;
                $rows[$id][$won ? 'w' : 'l']++;
                $rows[$id]['pts'] += $won ? 2 : 0;
                $rows[$id]['gf'] += $m->games->where('winner_team', $side)->count();
                $rows[$id]['ga'] += $m->games->where('winner_team', $other)->count();
                $rows[$id]['pf'] += (int) $m->games->sum($side === 1 ? 'team1_score' : 'team2_score');
                $rows[$id]['pa'] += (int) $m->games->sum($side === 1 ? 'team2_score' : 'team1_score');
            }
        }

        return collect($rows)->sortBy([
            fn ($a, $b) => $b['pts'] <=> $a['pts'],
            fn ($a, $b) => ($b['gf'] - $b['ga']) <=> ($a['gf'] - $a['ga']),
            fn ($a, $b) => ($b['pf'] - $b['pa']) <=> ($a['pf'] - $a['pa']),
        ])->values();
    }
}
