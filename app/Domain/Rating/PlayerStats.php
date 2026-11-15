<?php

namespace App\Domain\Rating;

use App\Enums\MatchStatus;
use App\Models\PlayerMatchStat;
use App\Models\PlayerRating;
use App\Models\User;
use Illuminate\Support\Collection;

/** Derived statistics for profile pages and achievements. */
class PlayerStats
{
    public function for(User $user): array
    {
        $stats = PlayerMatchStat::query()->with('match.activePlayers.user')
            ->where('user_id', $user->id)
            ->whereHas('match', fn ($q) => $q->where('status', MatchStatus::Completed))
            ->latest('played_at')->get();

        $partners = [];
        $opponents = [];
        foreach ($stats as $s) {
            foreach ($s->match->activePlayers as $p) {
                if ($p->user_id === $user->id) {
                    continue;
                }
                $bucket = $p->team === $s->team ? 'partners' : 'opponents';
                $ref = &${$bucket};
                $ref[$p->user_id] ??= ['user' => $p->user, 'played' => 0, 'won' => 0];
                $ref[$p->user_id]['played']++;
                $ref[$p->user_id]['won'] += $s->won ? 1 : 0;
                unset($ref);
            }
        }
        $sort = fn ($a) => collect($a)->sortByDesc(fn ($r) => [$r['played'], $r['won']])->values()->take(5);

        return [
            'rating' => PlayerRating::query()->find($user->id),
            'recent' => $stats->take(10),
            'form' => $stats->take(5)->map(fn ($s) => $s->won)->reverse()->values(),
            'partners' => $sort($partners),
            'opponents' => $sort($opponents),
            'trend' => $stats->take(20)->reverse()->values()->map(fn ($s) => round($s->match_rating, 2)),
        ];
    }

    /** Club-wide achievements: holder user ids per badge. */
    public function achievements(): array
    {
        $ratings = PlayerRating::query()->where('matches', '>', 0)->get();
        $min = (int) setting('club.qualified_min_matches');
        $qualified = $ratings->where('matches', '>=', $min);

        return array_filter([
            'most_matches' => $ratings->sortByDesc('matches')->first()?->user_id,
            'highest_rating' => $qualified->sortByDesc('rating')->first()?->user_id,
            'best_streak' => $ratings->where('best_streak', '>', 1)->sortByDesc('best_streak')->first()?->user_id,
            'most_improved' => $this->mostImproved($qualified->pluck('user_id')),
        ]);
    }

    /** Biggest gain: average MR of the last 5 matches vs the overall rating. */
    private function mostImproved(Collection $userIds): ?int
    {
        $best = null;
        $gain = 0.5;
        foreach ($userIds as $id) {
            $recent = PlayerMatchStat::query()->where('user_id', $id)->latest('played_at')->limit(5)->pluck('match_rating');
            $overall = (float) PlayerRating::query()->find($id)?->rating;
            if ($recent->count() >= 3 && ($d = $recent->avg() - $overall) > $gain) {
                [$best, $gain] = [$id, $d];
            }
        }

        return $best;
    }
}
