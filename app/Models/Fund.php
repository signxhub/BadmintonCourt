<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fund extends Model
{
    protected $guarded = [];

    protected $casts = ['target' => 'decimal:2', 'is_active' => 'boolean'];

    public function entries(): HasMany
    {
        return $this->hasMany(FinanceEntry::class);
    }
}
