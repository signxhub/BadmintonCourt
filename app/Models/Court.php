<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Court extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean'];

    public static function main(): self
    {
        return static::query()->where('is_active', true)->orderBy('id')->firstOrFail();
    }
}
