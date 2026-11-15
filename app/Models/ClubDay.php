<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A playing day, opened and closed by staff; it can run past midnight. */
class ClubDay extends Model
{
    protected $guarded = [];

    protected $casts = ['started_at' => 'datetime', 'ended_at' => 'datetime'];

    public function passes(): HasMany
    {
        return $this->hasMany(DayPass::class);
    }

    public function starter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by');
    }

    public function isOpen(): bool
    {
        return $this->ended_at === null;
    }

    public static function current(): ?self
    {
        return static::query()->whereNull('ended_at')->latest('id')->first();
    }
}
