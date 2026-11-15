<?php

namespace App\Domain\Rating;

use App\Domain\Match\ScoreState;
use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\PlayerMatchStat;
use App\Models\PlayerRating;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Individual Contribution Rating.
 *   MR = individual points / total match points × 100   (all games, both teams)
 *   PR = simple mean of all eligible (completed) MRs — regular and tournament alike.
 */
class RatingService
{
    public function recordMatch(GameMatch $match): void
    {
        if ($match->status !== MatchStatus::Completed) {
            return;
        }

        $state = ScoreState::for($match);
        $total = $state->totalPoints();
        if ($total === 0) {
            return;
        }

        $winner = $match->winner_team ?? $state->winner;

        DB::transaction(function () use ($match, $state, $total, $winner) {
            $players = $match->activePlayers()->get();
            foreach ($players as $p) {
                $pts = $state->playerPoints[$p->user_id] ?? 0;
                PlayerMatchStat::query()->updateOrCreate(
                    ['match_id' => $match->id, 'user_id' => $p->user_id],
                    [
                        'team' => $p->team,
                        'points' => $pts,
                        'total_points' => $total,
                        'match_rating' => $pts / $total * 100,
                        'won' => $p->team === $winner,
                        'is_tournament' => $match->isTournament(),
                        'played_at' => $match->ended_at ?? now(),
                    ],
                );
            }
            foreach ($players as $p) {
                $this->recompute($p->user_id);
            }
        });
    }

    /** Rebuilds a player's cached rating entirely from their match stats. */
    public function recompute(int $userId): PlayerRating
    {
        $stats = PlayerMatchStat::query()
            ->where('user_id', $userId)
            ->whereHas('match', fn ($q) => $q->where('status', MatchStatus::Completed))
            ->orderBy('played_at')->orderBy('id')
            ->get(['match_rating', 'won', 'points']);

        $streak = $best = 0;
        foreach ($stats as $s) {
            $streak = $s->won ? $streak + 1 : 0;
            $best = max($best, $streak);
        }

        return PlayerRating::query()->updateOrCreate(['user_id' => $userId], [
            'matches' => $stats->count(),
            'wins' => $stats->where('won', true)->count(),
            'losses' => $stats->where('won', false)->count(),
            'total_points' => (int) $stats->sum('points'),
            'rating' => $stats->count() ? $stats->avg('match_rating') : 0,
            'highest_mr' => (float) ($stats->max('match_rating') ?? 0),
            'best_streak' => $best,
        ]);
    }

    /** Neutral baseline for players without a rating (club median, else 25 = average doubles share). */
    public function seedRating(): float
    {
        $min = (int) setting('club.qualified_min_matches');
        $values = PlayerRating::query()->where('matches', '>=', $min)->orderBy('rating')->pluck('rating')->all();
        if (! $values) {
            return 25.0;
        }
        $n = count($values);
        $mid = intdiv($n, 2);

        return $n % 2 ? (float) $values[$mid] : ((float) $values[$mid - 1] + (float) $values[$mid]) / 2;
    }

    /** @param array<int> $userIds @return array<int, float> */
    public function ratingsFor(array $userIds): array
    {
        $known = PlayerRating::query()->whereIn('user_id', $userIds)->where('matches', '>', 0)->pluck('rating', 'user_id')->all();
        $seed = null;
        $out = [];
        foreach ($userIds as $id) {
            $out[$id] = isset($known[$id]) ? (float) $known[$id] : ($seed ??= $this->seedRating());
        }

        return $out;
    }

    /**
     * @return Collection<int, array{rank:int, user:User, rating:PlayerRating}>
     */
    public function leaderboard(bool $qualifiedOnly)
    {
        $min = (int) setting('club.qualified_min_matches');
        $rows = PlayerRating::query()->with('user')
            ->where('matches', $qualifiedOnly ? '>=' : '>', $qualifiedOnly ? $min : 0)
            ->whereHas('user', fn ($q) => $q->where('status', 'active'))
            ->orderByDesc('rating')->orderByDesc('matches')->get();

        // Shared rank for equal ratings (compared at display precision).
        $rank = 0;
        $prev = null;

        return $rows->values()->map(function ($r, $i) use (&$rank, &$prev) {
            $key = number_format($r->rating, 2);
            if ($key !== $prev) {
                $rank = $i + 1;
                $prev = $key;
            }

            return ['rank' => $rank, 'user' => $r->user, 'rating' => $r];
        });
    }
}
