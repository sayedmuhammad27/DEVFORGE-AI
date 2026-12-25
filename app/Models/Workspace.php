<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Workspace extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'agent_id',
        'project_id',
        'slug',
        'disk_path',
        'docker_image',
        'cpu_limit',
        'memory_limit_mb',
        'disk_limit_mb',
        'timeout_seconds',
        'network_policy',
        'status',
        'disk_used_mb',
        'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'cpu_limit' => 'float',
            'disk_used_mb' => 'float',
            'last_activity_at' => 'datetime',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
