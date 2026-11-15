<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Loan extends Model
{
    protected $guarded = [];

    protected $casts = ['principal' => 'decimal:2', 'opened_on' => 'date'];

    public function entries(): HasMany
    {
        return $this->hasMany(FinanceEntry::class);
    }
}
