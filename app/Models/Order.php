<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A club owner's order from the product site; handled in the developer panel. */
class Order extends Model
{
    protected $guarded = [];

    public const STATUSES = ['new', 'contacted', 'converted', 'rejected'];

    public function license(): BelongsTo
    {
        return $this->belongsTo(License::class);
    }
}
