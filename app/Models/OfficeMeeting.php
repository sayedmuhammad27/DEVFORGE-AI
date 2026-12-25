<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OfficeMeeting extends Model
{
    protected $fillable = [
        'project_id',
        'title',
        'topic',
        'participant_slugs',
        'status',
        'started_by_user_id',
        'started_at',
        'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'participant_slugs' => 'array',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function startedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'started_by_user_id');
    }
}
