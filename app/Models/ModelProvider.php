<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ModelProvider extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'slug',
        'name',
        'driver',
        'base_url',
        'encrypted_api_key',
        'is_local',
        'rate_limit_rpm',
        'status',
        'last_checked_at',
        'notes',
    ];

    // Never serialize stored provider credentials to arrays, JSON, or Livewire payloads.
    protected $hidden = [
        'encrypted_api_key',
    ];

    protected function casts(): array
    {
        return [
            'encrypted_api_key' => 'encrypted',
            'is_local' => 'boolean',
            'last_checked_at' => 'datetime',
        ];
    }

    public function modelConfigs(): HasMany
    {
        return $this->hasMany(ModelConfig::class, 'provider_id');
    }

    public function hasApiKey(): bool
    {
        return filled($this->getRawOriginal('encrypted_api_key'));
    }

    public function credentialStatusLabel(): string
    {
        if ($this->is_local && ! $this->hasApiKey()) {
            return 'Local endpoint (no key required)';
        }

        return $this->hasApiKey() ? 'Configured (encrypted)' : 'Not configured';
    }
}
