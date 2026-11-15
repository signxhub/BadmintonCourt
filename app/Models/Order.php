<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A club owner's order from the product site; handled in the developer panel. */
class Order extends Model
{
    protected $guarded = [];

    /** pending = payment sent, not yet checked · paid = payment verified · converted = club made. */
    public const STATUSES = ['pending', 'paid', 'converted', 'rejected', 'new', 'contacted'];

    protected $casts = ['amount' => 'decimal:2', 'verified_at' => 'datetime'];

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }
}
