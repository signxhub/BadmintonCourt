<?php

namespace App\Domain\Match;

use App\Enums\MatchStatus;
use App\Models\Court;
use App\Models\GameMatch;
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
            ] : null,
            'rules' => Rules::fromArray($m->rules_snapshot)->summary(),
            'started_at' => $m->started_at?->toIso8601String(),
        ];
    }

    public function publish(?Court $court = null): void
    {
        try {
            $court ??= Court::main();
            $dir = public_path('feed');
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $file = $dir.'/court-'.$court->id.'.json';
            $tmp = $file.'.'.getmypid().'.tmp';
            file_put_contents($tmp, json_encode($this->snapshot($court), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            rename($tmp, $file); // atomic swap: readers never see half a file
        } catch (Throwable $e) {
            report($e);
        }
    }
}
