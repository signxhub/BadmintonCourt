<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    protected $guarded = [];

    protected $casts = ['unit_cost' => 'decimal:2', 'purchased_on' => 'date'];

    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class)->latest('id');
    }

    public function isLow(): bool
    {
        return $this->low_stock_at > 0 && $this->quantity <= $this->low_stock_at;
    }
}
