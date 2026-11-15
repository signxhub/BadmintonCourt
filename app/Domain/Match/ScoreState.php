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

    /** Serving (BWF doubles rules), known once the first server of the current game is set. */
    public ?int $server = null;

    public ?int $receiver = null;

    public ?int $servingTeam = null;

    public ?string $serverCourt = null; // right|left

    public bool $serveNeedsSetup = false;

    /** Where each player stands right now: [team => ['right' => uid, 'left' => uid]]. */
    public array $positions = [];

    /** True when the last rally was won by the serving side (its players swapped courts). */
    public bool $lastSwap = false;

    /** Side-out scoring: 1 = first service of this side, 2 = second (partner's). */
    public int $serviceHand = 1;

    /** Side-out: this side has a single service only (first side of the game). */
    public bool $serviceOnly = false;

    /** Rallies won (effective point events) – the basis for player shares and change detection. */
    public int $rallies = 0;

    /** Last-point rule cuts: [game_no => [team => count]]. */
    public array $cuts = [];

    /** Latest effective point or service-over event (what undo takes back). */
    public ?int $lastEventId = null;

    public function __construct(public Rules $rules) {}

    public static function for(GameMatch $match, ?Collection $events = null): self
    {
        $events ??= $match->events()->get();
        $state = new self(Rules::fromArray($match->rules_snapshot));

        $reversed = $events->where('type', 'reversal')->pluck('reverses_event_id')->filter()->flip();
        $effective = $events->whereIn('type', ['point', 'serve_over'])->reject(fn ($e) => isset($reversed[$e->id]))->sortBy('sequence');
        $points = $effective->where('type', 'point');
        $state->lastEventId = $effective->last()?->id;

        foreach ($points as $p) {
            $g = (int) $p->game_no;
            $state->games[$g] ??= ['no' => $g, 't1' => 0, 't2' => 0, 'winner' => null];
            $state->games[$g][$p->team === 1 ? 't1' : 't2']++;
            // Last-point rule: catching up to N–N knocks the side that got to N first back to N-1.
            $cut = $state->rules->lastPointCut($state->games[$g]['t1'], $state->games[$g]['t2'], (int) $p->team);
            if ($cut) {
                $state->games[$g][$cut === 1 ? 't1' : 't2']--;
                $state->cuts[$g][$cut] = ($state->cuts[$g][$cut] ?? 0) + 1;
            }
            $state->playerPoints[$p->credited_player_id] = ($state->playerPoints[$p->credited_player_id] ?? 0) + 1;
            $state->lastPointId = $p->id;
            $state->rallies++;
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

        $state->trackServe($match, $effective->where('game_no', $state->currentGame));

        return $state;
    }

    /**
     * Replays the current game's rallies from the first server/receiver:
     * - the serving side wins the rally → +1, the server switches courts and serves again;
     * - the receiving side wins (rally scoring) → +1 and the serve passes to them; nobody moves;
     * - a "service over" (side-out scoring) → no point; the partner serves next, then the
     *   other side from their right court (the first side of a game may get one service only);
     * - the server stands in the right court on an even score, left on odd;
     * - the receiver is the opponent standing diagonally (same court side).
     */
    private function trackServe(GameMatch $match, Collection $gameEvents): void
    {
        if ($this->winner) {
            return;
        }
        $setup = ($match->serve_setup ?? [])[(string) $this->currentGame] ?? null;
        if (! $setup) {
            $this->serveNeedsSetup = true;

            return;
        }

        $teams = $match->activePlayers()->pluck('team', 'user_id')->all();
        $server = (int) $setup['server'];
        $receiver = (int) $setup['receiver'];
        if (! isset($teams[$server], $teams[$receiver]) || $teams[$server] === $teams[$receiver]) {
            $this->serveNeedsSetup = true;

            return;
        }
        // Singles: the player has no partner and covers both courts.
        $partner = fn (int $uid) => (int) (collect($teams)->filter(fn ($t, $id) => $t === $teams[$uid] && (int) $id !== $uid)->keys()->first() ?? $uid);

        // pos[team] = ['right' => uid, 'left' => uid]
        $pos = [
            $teams[$server] => ['right' => $server, 'left' => $partner($server)],
            $teams[$receiver] => ['right' => $receiver, 'left' => $partner($receiver)],
        ];
        $score = [1 => 0, 2 => 0];
        $serving = $teams[$server];
        $sideOut = $this->rules->isSideOut();
        $doubles = $partner($server) !== $server;
        // Side-out: who is serving right now.
        $current = $server;
        $hand = $sideOut && $doubles && $this->rules->firstHandSingle ? 2 : 1;
        $only = $hand === 2;

        foreach ($gameEvents->sortBy('sequence') as $e) {
            $won = (int) $e->team;
            if ($e->type === 'serve_over') {
                // The serving side lost the rally: no point, the service moves on.
                $this->lastSwap = false;
                if ($sideOut && $doubles && $hand === 1) {
                    $hand = 2;
                    $current = $partner($current);
                } else {
                    $serving = 3 - $serving;
                    $hand = 1;
                    $only = false;
                    $current = $pos[$serving]['right']; // the new side starts from its right court
                }

                continue;
            }
            $score[$won]++;
            if ($cut = $this->rules->lastPointCut($score[1], $score[2], $won)) {
                $score[$cut]--;
            }
            $this->lastSwap = $won === $serving;
            if ($won === $serving) {
                $pos[$won] = ['right' => $pos[$won]['left'], 'left' => $pos[$won]['right']];
            } else {
                $serving = $won;
                $hand = 1;
                $only = false;
                $current = $pos[$serving]['right'];
            }
        }
        ksort($pos);
        $this->positions = $pos;
        $this->servingTeam = $serving;
        $this->serviceHand = $hand;
        $this->serviceOnly = $only || ($sideOut && ! $doubles);

        if ($sideOut) {
            // The server keeps serving until the service is lost, moving court each point.
            $this->server = $current;
            $court = ! $doubles ? ($score[$serving] % 2 === 0 ? 'right' : 'left') : ($pos[$serving]['right'] === $this->server ? 'right' : 'left');
        } else {
            $court = $score[$serving] % 2 === 0 ? 'right' : 'left';
            $this->server = $pos[$serving][$court];
        }
        $this->serverCourt = $court;
        $this->receiver = $pos[3 - $serving][$court];
    }

    /** Points won in rallies (before any last-point cut), so it always grows by one per point. */
    public function totalPoints(): int
    {
        return $this->rallies;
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
