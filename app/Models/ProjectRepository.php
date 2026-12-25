<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectRepository extends Model
{
    protected $fillable = [
        'project_id',
        'provider',
        'repo_name',
        'remote_url',
        'default_branch',
        'protected_branches',
        'local_path',
        'last_commit_sha',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'protected_branches' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
