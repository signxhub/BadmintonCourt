<?php

namespace App\Domain\Match;

use App\Models\GameMatch;
use Illuminate\Support\Collection;

/**
 * Score of a match derived purely from its append-only event stream.
 * Effective points = point events that have not been reversed.
 */
final class ScoreState
{
    /** @var array<int, array{no:int, t1:int, t2:int, winner:?int}> */
    public array $games = [];

    /** @var array<int, int> userId => credited points */
    public array $playerPoints = [];

    public array $gamesWon = [1 => 0, 2 => 0];

    public ?int $winner = null;

    public int $currentGame = 1;

    public ?int $lastPointId = null;

    public function __construct(public Rules $rules) {}

    public static function for(GameMatch $match, ?Collection $events = null): self
    {
        $events ??= $match->events()->get();
        $state = new self(Rules::fromArray($match->rules_snapshot));

        $reversed = $events->where('type', 'reversal')->pluck('reverses_event_id')->filter()->flip();
        $points = $events->where('type', 'point')->reject(fn ($e) => isset($reversed[$e->id]))->sortBy('sequence');

        foreach ($points as $p) {
            $g = (int) $p->game_no;
            $state->games[$g] ??= ['no' => $g, 't1' => 0, 't2' => 0, 'winner' => null];
            $state->games[$g][$p->team === 1 ? 't1' : 't2']++;
            $state->playerPoints[$p->credited_player_id] = ($state->playerPoints[$p->credited_player_id] ?? 0) + 1;
            $state->lastPointId = $p->id;
        }
        ksort($state->games);

        $lastNo = $state->games ? max(array_keys($state->games)) : 1;
        foreach ($state->games as $no => &$game) {
            $w = $state->rules->gameWinner($game['t1'], $game['t2']);
            // A corrected earlier game that no longer meets the rule is decided by the higher score.
            if ($w === null && $no < $lastNo && $game['t1'] !== $game['t2']) {
                $w = $game['t1'] > $game['t2'] ? 1 : 2;
            }
            $game['winner'] = $w;
            if ($w) {
                $state->gamesWon[$w]++;
            }
        }
        unset($game);

        foreach ([1, 2] as $t) {
            if ($state->gamesWon[$t] >= $state->rules->gamesToWin()) {
                $state->winner = $t;
            }
        }

        $state->currentGame = $lastNo;
        if (isset($state->games[$lastNo]) && $state->games[$lastNo]['winner'] && ! $state->winner) {
            $state->currentGame = $lastNo + 1;
        }

        return $state;
    }

    public function totalPoints(): int
    {
        return array_sum(array_map(fn ($g) => $g['t1'] + $g['t2'], $this->games));
    }

    public function current(): array
    {
        return $this->games[$this->currentGame] ?? ['no' => $this->currentGame, 't1' => 0, 't2' => 0, 'winner' => null];
    }

    public function isDecided(): bool
    {
        return $this->winner !== null;
    }
}
