<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentUsage extends Model
{
    protected $table = 'agent_usage';

    protected $fillable = [
        'agent_id',
        'project_id',
        'usage_date',
        'runs_count',
        'success_count',
        'failed_count',
        'tokens_total',
        'estimated_cost_usd',
    ];

    protected function casts(): array
    {
        return [
            'usage_date' => 'date',
            'estimated_cost_usd' => 'decimal:6',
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
