<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class AgentSkill extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'category',
        'description',
        'source_path',
        'version',
        'is_verified',
        'is_mandatory',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'is_mandatory' => 'boolean',
            'metadata' => 'array',
        ];
    }

    public function agents(): BelongsToMany
    {
        return $this->belongsToMany(Agent::class, 'agent_skill_assignments')
            ->withPivot('is_required')
            ->withTimestamps();
    }
}
