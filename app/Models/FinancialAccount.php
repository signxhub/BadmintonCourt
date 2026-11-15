<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinancialAccount extends Model
{
    protected $guarded = [];

    protected $casts = ['opening_balance' => 'decimal:2', 'is_active' => 'boolean'];

    public function entries(): HasMany
    {
        return $this->hasMany(FinanceEntry::class);
    }

    public static function forMethod(string $method): self
    {
        return static::query()->where('method', $method)->firstOrFail();
    }
}
