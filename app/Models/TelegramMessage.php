<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TelegramMessage extends Model
{
    protected $fillable = [
        'telegram_update_id',
        'chat_id',
        'from_user_id',
        'direction',
        'tagged_slugs',
        'raw_text',
        'reply_text',
        'project_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tagged_slugs' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
