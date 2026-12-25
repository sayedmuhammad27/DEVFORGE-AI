<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgentMessage extends Model
{
    protected $fillable = [
        'message_uuid',
        'project_id',
        'task_id',
        'sender_type',
        'sender_agent_id',
        'sender_user_id',
        'recipient_type',
        'recipient_agent_id',
        'recipient_user_id',
        'event_type',
        'priority',
        'payload',
        'status',
        'retry_count',
        'max_retries',
        'hop_count',
        'correlation_id',
        'error_message',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'processed_at' => 'datetime',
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

    public function senderAgent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'sender_agent_id');
    }

    public function senderUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    public function recipientAgent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'recipient_agent_id');
    }

    public function recipientUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function senderLabel(): string
    {
        return $this->sender_type === 'user'
            ? ($this->senderUser?->name ?? 'Human Director')
            : ($this->senderAgent?->name ?? 'System');
    }

    public function recipientLabel(): string
    {
        return $this->recipient_type === 'user'
            ? ($this->recipientUser?->name ?? 'Human Director')
            : ($this->recipientAgent?->name ?? 'Broadcast');
    }
}
