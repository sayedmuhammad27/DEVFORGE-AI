<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TestReport extends Model
{
    protected $fillable = [
        'project_id',
        'task_id',
        'agent_id',
        'artifact_id',
        'suite_name',
        'command_run',
        'status',
        'passed_count',
        'failed_count',
        'skipped_count',
        'duration_ms',
        'critical_failures',
        'output_excerpt',
        'executed_at',
    ];

    protected function casts(): array
    {
        return [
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
