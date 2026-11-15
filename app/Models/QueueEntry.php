<?php

namespace App\Models;

use App\Enums\QueueStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QueueEntry extends Model
{
    protected $guarded = [];

    protected $casts = ['status' => QueueStatus::class, 'queued_at' => 'datetime', 'closed_at' => 'datetime', 'session_date' => 'date'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(GameMatch::class, 'match_id');
    }

    public function scopeActive($q)
    {
        return $q->whereIn('status', [QueueStatus::Waiting, QueueStatus::Assigned]);
    }

    public function scopeWaiting($q)
    {
        return $q->where('status', QueueStatus::Waiting);
    }
}
