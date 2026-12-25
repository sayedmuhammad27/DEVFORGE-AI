<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Department extends Model
{
    protected $fillable = [
        'code',
        'slug',
        'name',
        'description',
        'zone_key',
        'accent_hex',
        'sort_order',
    ];

    public function agents(): HasMany
    {
        return $this->hasMany(Agent::class)->orderBy('sort_order');
    }
}
