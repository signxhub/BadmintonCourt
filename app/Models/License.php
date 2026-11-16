<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class License extends Model
{
    protected $guarded = [];

    protected $hidden = ['secret'];

    protected $casts = ['expires_at' => 'date', 'last_seen_at' => 'datetime', 'monthly_fee' => 'decimal:2', 'plan_price' => 'decimal:2', 'period_from' => 'date'];

    public function payments(): HasMany
    {
        return $this->hasMany(LicensePayment::class)->latest('id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && $this->expires_at->endOfDay()->isFuture();
    }

    public function daysLeft(): int
    {
        return (int) today()->diffInDays($this->expires_at, false);
    }
}
