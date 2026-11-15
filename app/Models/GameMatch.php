<?php

namespace App\Models;

use App\Enums\MatchStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GameMatch extends Model
{
    protected $table = 'matches';

    protected $guarded = [];

    protected $casts = [
        'status' => MatchStatus::class,
        'fee_snapshot' => 'decimal:2',
        'rules_snapshot' => 'array',
        'team_proposal' => 'array',
        'serve_setup' => 'array',
        'ready_at' => 'datetime',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function team1(): BelongsTo
    {
        return $this->belongsTo(TournamentTeam::class, 'team1_id');
    }

    public function team2(): BelongsTo
    {
        return $this->belongsTo(TournamentTeam::class, 'team2_id');
    }

    public function players(): HasMany
    {
        return $this->hasMany(MatchPlayer::class, 'match_id');
    }

    public function activePlayers(): HasMany
    {
        return $this->players()->where('status', 'active');
    }

    public function games(): HasMany
    {
        return $this->hasMany(MatchGame::class, 'match_id')->orderBy('game_no');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ScoreEvent::class, 'match_id')->orderBy('sequence');
    }

    public function stats(): HasMany
    {
        return $this->hasMany(PlayerMatchStat::class, 'match_id');
    }

    public function isSingles(): bool
    {
        return $this->activePlayers->count() === 2;
    }

    public function isTournament(): bool
    {
        return $this->tournament_id !== null;
    }

    public function teamPlayers(int $team)
    {
        return $this->activePlayers->where('team', $team)->values();
    }

    public function teamName(int $team): string
    {
        if ($this->isTournament()) {
            return ($team === 1 ? $this->team1?->name : $this->team2?->name) ?? __('match.tbd');
        }

        return __('match.team_'.($team === 1 ? 'a' : 'b'));
    }

    public function transitionTo(MatchStatus $to): void
    {
        if (! $this->status->canTransitionTo($to)) {
            throw new \DomainException("Invalid match transition {$this->status->value} → {$to->value}");
        }
        $this->status = $to;
    }

    public function gamesWon(int $team): int
    {
        return $this->games->where('winner_team', $team)->count();
    }

    public function scopeRegular($q)
    {
        return $q->whereNull('tournament_id');
    }
}
