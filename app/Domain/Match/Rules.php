<?php

namespace App\Domain\Match;

/** Scoring rules. Snapshotted onto every match so later setting changes never affect it. */
final class Rules
{
    public function __construct(
        public int $pointsPerGame = 21,
        public int $bestOf = 1,
        public bool $deuce = true,
        public int $margin = 2,
        public int $maxPoints = 30,
        // Shutout rule: reaching this many points while the opponent still has 0 wins
        // the game outright (e.g. 15–0). 0 = off. 15–1 or closer plays on normally.
        public int $shutout = 0,
    ) {}

    public static function fromSettings(): self
    {
        return new self(
            (int) setting('scoring.points_per_game'),
            (int) setting('scoring.best_of'),
            (bool) setting('scoring.deuce'),
            (int) setting('scoring.margin'),
            (int) setting('scoring.max_points'),
            (int) setting('scoring.shutout_points'),
        );
    }

    public static function fromArray(?array $a): self
    {
        $a ??= [];

        return new self(
            (int) ($a['points_per_game'] ?? 21), (int) ($a['best_of'] ?? 1), (bool) ($a['deuce'] ?? true),
            (int) ($a['margin'] ?? 2), (int) ($a['max_points'] ?? 30),
            (int) ($a['shutout'] ?? 0), // matches created before this rule existed keep it off
        );
    }

    public function toArray(): array
    {
        return [
            'points_per_game' => $this->pointsPerGame, 'best_of' => $this->bestOf, 'deuce' => $this->deuce,
            'margin' => $this->margin, 'max_points' => $this->maxPoints, 'shutout' => $this->shutout,
        ];
    }

    public function gamesToWin(): int
    {
        return intdiv($this->bestOf, 2) + 1;
    }

    /** Returns 1 or 2 when that team has won the game with these scores, else null. */
    public function gameWinner(int $a, int $b): ?int
    {
        foreach ([[1, $a, $b], [2, $b, $a]] as [$team, $mine, $theirs]) {
            if ($this->shutout > 0 && $theirs === 0 && $mine >= $this->shutout) {
                return $team;
            }
            if (! $this->deuce) {
                if ($mine >= $this->pointsPerGame) {
                    return $team;
                }

                continue;
            }
            if (($mine >= $this->pointsPerGame && $mine - $theirs >= $this->margin) || ($this->maxPoints > 0 && $mine >= $this->maxPoints)) {
                return $team;
            }
        }

        return null;
    }

    public function summary(): string
    {
        $text = __('match.rules_summary', [
            'points' => bn_digits($this->pointsPerGame),
            'best' => bn_digits($this->bestOf),
            'deuce' => $this->deuce ? __('match.deuce_on', ['margin' => bn_digits($this->margin), 'max' => bn_digits($this->maxPoints)]) : __('match.deuce_off'),
        ]);

        return $this->shutout > 0 ? $text.' · '.__('match.shutout_rule', ['n' => bn_digits($this->shutout)]) : $text;
    }
}
