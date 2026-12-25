<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecurityReport extends Model
{
    protected $fillable = [
        'project_id',
        'task_id',
        'agent_id',
        'artifact_id',
        'scan_type',
        'status',
        'critical_count',
        'high_count',
        'medium_count',
        'low_count',
        'findings',
        'summary',
        'remediation',
        'executed_at',
    ];

    protected function casts(): array
    {
        return [
            'findings' => 'array',
            'executed_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }
}
