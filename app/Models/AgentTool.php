<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AgentTool extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'category',
        'description',
        'authorization_level',
        'requires_sandbox',
        'is_enabled',
        'config_schema',
    ];

    protected function casts(): array
    {
        return [
            'requires_sandbox' => 'boolean',
            'is_enabled' => 'boolean',
            'config_schema' => 'array',
        ];
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(AgentPermission::class);
    }
}
