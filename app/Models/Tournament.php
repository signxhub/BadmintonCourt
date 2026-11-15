<?php

namespace App\Models;

use App\Enums\TournamentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tournament extends Model
{
    protected $guarded = [];

    protected $casts = [
        'status' => TournamentStatus::class,
        'registration_starts_at' => 'datetime',
        'registration_ends_at' => 'datetime',
        'entry_fee' => 'decimal:2',
        'rules_snapshot' => 'array',
    ];

    public function teams(): HasMany
    {
        return $this->hasMany(TournamentTeam::class);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(GameMatch::class);
    }

    public function champion(): BelongsTo
    {
        return $this->belongsTo(TournamentTeam::class, 'champion_team_id');
    }

    public function runnerUp(): BelongsTo
    {
        return $this->belongsTo(TournamentTeam::class, 'runner_up_team_id');
    }

    public function registrationOpen(): bool
    {
        return $this->status === TournamentStatus::Registration
            && (! $this->registration_starts_at || $this->registration_starts_at->isPast())
            && (! $this->registration_ends_at || $this->registration_ends_at->isFuture());
    }
}
