<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class FinanceEntry extends Model
{
    protected $guarded = [];

    protected $casts = ['amount' => 'decimal:2', 'entry_date' => 'date'];

    public function account(): BelongsTo
    {
        return $this->belongsTo(FinancialAccount::class, 'financial_account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FinanceCategory::class);
    }

    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class);
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reversal(): HasOne
    {
        return $this->hasOne(self::class, 'reverses_id');
    }

    public function source(): MorphTo
    {
        return $this->morphTo();
    }

    /** Inclusive date range; whereDate keeps it correct whatever the column stores. */
    public function scopeOnDates($q, string $from, string $to)
    {
        return $q->whereDate('entry_date', '>=', $from)->whereDate('entry_date', '<=', $to);
    }

    protected static function booted(): void
    {
        static::deleting(fn () => false);
    }
}
