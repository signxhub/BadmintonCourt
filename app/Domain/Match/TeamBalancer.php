<?php

namespace App\Domain\Match;

/**
 * Picks the 2-vs-2 split with the smallest difference in team average rating.
 * D = |avg(Team A) − avg(Team B)|. Ties prefer not repeating recent partner pairs.
 */
final class TeamBalancer
{
    /**
     * @param  array<int, float>  $ratings  userId => rating (4 players)
     * @param  array<string, int>  $recentPairs  "minId-maxId" => times partnered recently
     * @return array{team1: array<int>, team2: array<int>, diff: float, options: array}
     */
    public function balance(array $ratings, array $recentPairs = []): array
    {
        $ids = array_keys($ratings);
        if (count($ids) !== 4) {
            throw new \InvalidArgumentException('Need exactly 4 players');
        }
        [$a, $b, $c, $d] = $ids;
        $splits = [[[$a, $b], [$c, $d]], [[$a, $c], [$b, $d]], [[$a, $d], [$b, $c]]];

        $options = [];
        foreach ($splits as [$t1, $t2]) {
            $avg1 = ($ratings[$t1[0]] + $ratings[$t1[1]]) / 2;
            $avg2 = ($ratings[$t2[0]] + $ratings[$t2[1]]) / 2;
            $repeat = ($recentPairs[self::pairKey(...$t1)] ?? 0) + ($recentPairs[self::pairKey(...$t2)] ?? 0);
            $options[] = ['team1' => $t1, 'team2' => $t2, 'avg1' => round($avg1, 4), 'avg2' => round($avg2, 4), 'diff' => round(abs($avg1 - $avg2), 4), 'repeat' => $repeat];
        }

        usort($options, fn ($x, $y) => [$x['diff'], $x['repeat']] <=> [$y['diff'], $y['repeat']]);
        $best = $options[0];

        return ['team1' => $best['team1'], 'team2' => $best['team2'], 'diff' => $best['diff'], 'options' => $options];
    }

    public static function pairKey(int $x, int $y): string
    {
        return min($x, $y).'-'.max($x, $y);
    }
}
