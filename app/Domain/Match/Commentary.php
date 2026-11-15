<?php

namespace App\Domain\Match;

use App\Models\GameMatch;

/**
 * Plain-language commentary of the latest rallies, for the scorer's console and
 * the TV: "এখন সালমান-এর সার্ভিস", "সালমান-এর সার্ভিস কাটা পড়েছে",
 * "রাফি (দল ক) ১ পয়েন্ট অর্জন করেছে".
 */
final class Commentary
{
    /** @return array<int, array{icon:string, text:string, kind:string}> oldest first */
    public static function lines(GameMatch $live, ScoreState $state, int $limit = 6): array
    {
        $events = $live->events()->orderBy('sequence')->get();
        $names = $live->activePlayers->mapWithKeys(fn ($p) => [$p->user_id => $p->user->name]);
        $name = fn (?int $id) => $names[$id] ?? '';
        $recent = $events->slice(-$limit)->values();
        $before = $recent->isEmpty() ? null : ScoreState::for($live, $events->where('sequence', '<', $recent->first()->sequence));
        $prev = $before?->server;
        $cutCount = fn (ScoreState $s) => array_sum(array_map('array_sum', $s->cuts));
        $prevCuts = $before ? $cutCount($before) : 0;
        $lines = [];
        foreach ($recent as $e) {
            $after = ScoreState::for($live, $events->where('sequence', '<=', $e->sequence));
            $cur = $after->current();
            $lines[] = match ($e->type) {
                'point' => ['icon' => 'circle-plus', 'kind' => 'point', 'text' => __('match.say_point', [
                    'name' => $name($e->credited_player_id), 'team' => $live->teamName((int) $e->team),
                    'score' => bn_digits($cur['t1']).'–'.bn_digits($cur['t2']),
                ])],
                'serve_over' => ['icon' => 'hand', 'kind' => 'over', 'text' => __('match.say_service_over', ['name' => $name($e->credited_player_id)])],
                default => ['icon' => 'undo-2', 'kind' => 'undo', 'text' => __('match.say_undo')],
            };
            if ($cutCount($after) > $prevCuts) {
                $lostTeam = (int) ($e->team === 1 ? 2 : 1);
                $lines[] = ['icon' => 'scissors', 'kind' => 'cut', 'text' => __('match.say_cut', [
                    'team' => $live->teamName($lostTeam), 'score' => bn_digits($cur['t1']).'–'.bn_digits($cur['t2']),
                ])];
            }
            $prevCuts = $cutCount($after);
            if ($after->server && $after->server !== $prev) {
                $lines[] = ['icon' => 'arrow-right', 'kind' => 'serve', 'text' => __('match.say_now_serving', ['name' => $name($after->server)])];
            }
            $prev = $after->server;
        }
        if ($state->server && (! $lines || end($lines)['kind'] !== 'serve')) {
            $lines[] = ['icon' => 'arrow-right', 'kind' => 'serve', 'text' => __('match.say_now_serving', ['name' => $name($state->server)])];
        }

        return array_slice($lines, -$limit);
    }
}
