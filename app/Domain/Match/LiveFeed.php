<?php

namespace App\Domain\Match;

use App\Domain\Rating\RatingService;
use App\Enums\MatchStatus;
use App\Models\Court;
use App\Models\GameMatch;
use App\Models\Notice;
use App\Models\QueueEntry;
use Throwable;

/**
 * Writes a small static JSON snapshot per court on every change.
 * Viewers poll the static file (served by LiteSpeed without PHP), so a
 * hundred spectators cost the server almost nothing.
 */
class LiveFeed
{
    public function snapshot(Court $court): array
    {
        $live = GameMatch::query()->with(['activePlayers.user', 'team1', 'team2'])
            ->where('court_id', $court->id)->where('status', MatchStatus::InProgress)->first();
        $next = GameMatch::query()->with(['activePlayers.user', 'team1', 'team2'])
            ->where('court_id', $court->id)->whereIn('status', MatchStatus::pending())
            ->orderByRaw('case when tournament_id is null then 1 else 0 end')->oldest('id')->first();

        return [
            'v' => 1,
            'updated' => now()->toIso8601String(),
            'court' => $court->name,
            'maintenance' => (bool) setting('maintenance.enabled'),
            'live' => $live ? $this->matchPayload($live) : null,
            'next' => $next ? $this->matchPayload($next, false) : null,
            'waiting' => QueueEntry::query()->waiting()->count(),
            // Extras for the TV / projector screen
            'queue' => app(QueueService::class)->ordered()->take(8)->map(fn ($e) => [
                'name' => $e->user->name, 'initials' => $e->user->initials(), 'avatar' => $e->user->avatarUrl(),
            ])->values()->all(),
            'last_result' => $this->lastResult($court),
            'leaderboard' => app(RatingService::class)->leaderboard(false)->take(5)->map(fn ($r) => [
                'rank' => $r['rank'], 'name' => $r['user']->name, 'initials' => $r['user']->initials(),
                'avatar' => $r['user']->avatarUrl(), 'rating' => round($r['rating']->rating, 2), 'matches' => $r['rating']->matches,
            ])->values()->all(),
            'notices' => Notice::query()->visible()->limit(5)->pluck('title')->all(),
            'join_url' => url('/register'),
            'brand' => brand_name(),
        ];
    }

    /** The most recent finished match (for the winner celebration on the TV). */
    private function lastResult(Court $court): ?array
    {
        $m = GameMatch::query()->with(['activePlayers.user', 'team1', 'team2', 'tournament'])
            ->where('court_id', $court->id)->where('status', MatchStatus::Completed)
            ->where('ended_at', '>=', now()->subMinutes(30))->latest('ended_at')->first();
        if (! $m) {
            return null;
        }
        $state = ScoreState::for($m);

        return [
            'id' => $m->id,
            'winner' => $m->winner_team,
            'winner_name' => $m->teamName((int) $m->winner_team),
            'players' => $m->activePlayers->where('team', $m->winner_team)->map(fn ($p) => $p->user->name)->values()->all(),
            'games' => array_values($state->games),
            'ended_at' => $m->ended_at?->toIso8601String(),
        ];
    }

    public function matchPayload(GameMatch $m, bool $withScore = true): array
    {
        $state = $withScore ? ScoreState::for($m) : null;
        $team = fn (int $t) => [
            'name' => $m->teamName($t),
            'players' => $m->activePlayers->where('team', $t)->values()->map(fn ($p) => [
                'id' => $p->user_id,
                'name' => $p->user->name,
                'initials' => $p->user->initials(),
                'avatar' => $p->user->avatarUrl(),
                'points' => $state?->playerPoints[$p->user_id] ?? 0,
            ])->all(),
        ];

        return [
            'id' => $m->id,
            'status' => $m->status->value,
            'status_label' => $m->status->label(),
            'tournament' => $m->tournament?->name,
            'stage' => $m->stage ? __('tournament.stage_'.$m->stage) : null,
            'teams' => [1 => $team(1), 2 => $team(2)],
            'unassigned' => $m->activePlayers->whereNull('team')->map(fn ($p) => $p->user->name)->values()->all(),
            'games' => $state ? array_values($state->games) : [],
            'current' => $state?->current(),
            'games_won' => $state?->gamesWon,
            'winner' => $state?->winner,
            'serve' => $state && $state->server ? [
                'server' => $state->server, 'receiver' => $state->receiver,
                'team' => $state->servingTeam, 'court' => $state->serverCourt,
                'court_label' => __('match.court_'.$state->serverCourt),
                'positions' => $state->positions,
                'swap' => $state->lastSwap,
                'side_out' => $state->rules->isSideOut(),
                'hand' => $state->serviceHand,
                'hand_label' => $state->rules->isSideOut() ? __($state->serviceOnly ? 'match.service_hand_only' : 'match.service_hand_'.$state->serviceHand) : null,
            ] : null,
            'rules' => Rules::fromArray($m->rules_snapshot)->summary(),
            'started_at' => $m->started_at?->toIso8601String(),
            'moments' => $state ? $this->moments($m, $state) : null,
            'commentary' => $state && $m->status->value === 'in_progress' ? array_map(fn ($l) => ['text' => $l['text'], 'kind' => $l['kind']], Commentary::lines($m, $state, 4)) : [],
        ];
    }

    /** Game point, match point, deuce, the latest rally and runs of consecutive points. */
    private function moments(GameMatch $m, ScoreState $state): array
    {
        $rules = Rules::fromArray($m->rules_snapshot);
        $cur = $state->current();
        $score = [1 => $cur['t1'], 2 => $cur['t2']];
        $gamePoint = $matchPoint = null;
        if (! $state->winner && ! ($cur['winner'] ?? null)) {
            foreach ([1, 2] as $t) {
                $next = $score;
                $next[$t]++;
                if ($rules->gameWinner($next[1], $next[2]) === $t) {
                    $gamePoint = $t;
                    if ($rules->gamesToWin() <= $state->gamesWon[$t] + 1) {
                        $matchPoint = $t;
                    }
                }
            }
        }

        $events = $m->events()->get();
        $reversed = $events->where('type', 'reversal')->pluck('reverses_event_id')->flip();
        $rallies = $events->where('type', 'point')->reject(fn ($e) => isset($reversed[$e->id]))
            ->where('game_no', $state->currentGame)->sortBy('sequence')->values();
        $last = $rallies->last();
        $streak = 0;
        foreach ($rallies->reverse() as $r) {
            if ($r->team !== $last?->team) {
                break;
            }
            $streak++;
        }

        return [
            'game_point' => $gamePoint,
            'match_point' => $matchPoint,
            'deuce' => $rules->deuce && $score[1] === $score[2] && $score[1] >= $rules->pointsPerGame - 1,
            'last' => $last ? ['team' => $last->team, 'player' => $last->credited_player_id, 'seq' => $last->sequence] : null,
            'streak' => $last ? ['team' => $last->team, 'count' => $streak] : null,
            'total' => $state->totalPoints(),
        ];
    }

    public static function path(Court $court): string
    {
        return rtrim(config('chapde.feed_dir') ?: public_path('feed'), '/').'/court-'.$court->id.'.json';
    }

    public function publish(?Court $court = null): void
    {
        try {
            $court ??= Court::main();
            $file = self::path($court);
            if (! is_dir(dirname($file))) {
                @mkdir(dirname($file), 0775, true);
            }
            $tmp = $file.'.'.getmypid().'.tmp';
            file_put_contents($tmp, json_encode($this->snapshot($court), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            rename($tmp, $file); // atomic swap: readers never see half a file
        } catch (Throwable $e) {
            report($e);
        }
    }
}
