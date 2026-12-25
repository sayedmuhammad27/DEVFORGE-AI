<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentPermission extends Model
{
    protected $fillable = [
        'agent_id',
        'agent_tool_id',
        'authorization_level',
        'is_allowed',
        'constraints',
    ];

    protected function casts(): array
    {
        return [
            'is_allowed' => 'boolean',
            'constraints' => 'array',
        ];
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function tool(): BelongsTo
    {
        return $this->belongsTo(AgentTool::class, 'agent_tool_id');
    }
}
