<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmConversation extends Model
{
    protected $fillable = [
        'channel',
        'external_chat_id',
        'user_id',
        'project_id',
        'customer_name',
        'language',
        'status',
        'collected_requirements',
        'draft_brief',
        'last_question_key',
        'last_message_at',
    ];

    protected function casts(): array
    {
        return [
            'collected_requirements' => 'array',
            'last_message_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CrmMessage::class, 'conversation_id')->orderBy('id');
    }
}
