<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentRun extends Model
{
    protected $fillable = [
        'agent_id',
        'project_id',
        'task_id',
        'model_config_id',
        'status',
        'input_summary',
        'output_summary',
        'error_message',
        'iterations',
        'duration_ms',
        'tokens_used',
        'estimated_cost_usd',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'estimated_cost_usd' => 'decimal:6',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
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

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function modelConfig(): BelongsTo
    {
        return $this->belongsTo(ModelConfig::class);
    }
}
