<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DesignSketch extends Model
{
    protected $fillable = [
        'project_id',
        'agent_id',
        'title',
        'summary',
        'canvas_data',
        'source_mode',
        'figcraft_ref',
        'version',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'canvas_data' => 'array',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(Agent::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(DesignFeedback::class)->latest();
    }

    public function toBoardPayload(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'status' => $this->status,
            'version' => $this->version,
            'project_code' => $this->project?->code,
            'figcraft_ref' => $this->figcraft_ref,
            'canvas_data' => $this->canvas_data,
        ];
    }
}
