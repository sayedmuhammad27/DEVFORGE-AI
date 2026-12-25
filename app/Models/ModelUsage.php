<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ModelUsage extends Model
{
    protected $table = 'model_usage';

    protected $fillable = [
        'model_config_id',
        'agent_id',
        'project_id',
        'task_id',
        'agent_run_id',
        'prompt_tokens',
        'completion_tokens',
        'total_tokens',
        'estimated_cost_usd',
        'latency_ms',
        'status',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'estimated_cost_usd' => 'decimal:6',
        ];
    }

    public function modelConfig(): BelongsTo
    {
        return $this->belongsTo(ModelConfig::class);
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
