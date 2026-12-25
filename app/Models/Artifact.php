<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Artifact extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'project_id',
        'task_id',
        'agent_id',
        'type',
        'title',
        'file_path',
        'mime_type',
        'checksum_sha256',
        'version',
        'size_bytes',
        'summary',
        'status',
    ];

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
