<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectEnvironment extends Model
{
    protected $fillable = [
        'project_id',
        'name',
        'url',
        'driver',
        'config_json',
        'cpu_limit',
        'memory_limit_mb',
        'disk_limit_mb',
        'status',
        'last_deployed_at',
    ];

    protected function casts(): array
    {
        return [
            'config_json' => 'array',
            'cpu_limit' => 'float',
            'last_deployed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function deploymentLogs(): HasMany
    {
        return $this->hasMany(DeploymentLog::class, 'environment_id')->latest();
    }
}
