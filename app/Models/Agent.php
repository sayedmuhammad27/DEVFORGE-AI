<?php

namespace App\Models;

use App\Enums\AgentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Agent extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'slug',
        'name',
        'role_title',
        'department_id',
        'model_config_id',
        'fallback_model_config_id',
        'active_task_id',
        'workspace_id',
        'status',
        'is_online',
        'office_zone',
        'room_label',
        'activity_location',
        'activity_note',
        'activity_until',
        'meeting_id',
        'position_x',
        'position_y',
        'position_z',
        'desk_rotation',
        'avatar_color',
        'responsibilities',
        'deliverables',
        'system_prompt',
        'max_iterations',
        'last_heartbeat_at',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'status' => AgentStatus::class,
            'is_online' => 'boolean',
            'position_x' => 'float',
            'position_y' => 'float',
            'position_z' => 'float',
            'desk_rotation' => 'float',
            'activity_until' => 'datetime',
            'last_heartbeat_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function modelConfig(): BelongsTo
    {
        return $this->belongsTo(ModelConfig::class, 'model_config_id');
    }

    public function fallbackModelConfig(): BelongsTo
    {
        return $this->belongsTo(ModelConfig::class, 'fallback_model_config_id');
    }

    public function activeTask(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'active_task_id');
    }

    public function primaryWorkspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class, 'workspace_id');
    }

    public function workspaces(): HasMany
    {
        return $this->hasMany(Workspace::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(AgentSkill::class, 'agent_skill_assignments')
            ->withPivot('is_required')
            ->withTimestamps();
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(AgentPermission::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'assigned_agent_id');
    }

    public function runs(): HasMany
    {
        return $this->hasMany(AgentRun::class)->latest();
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(AgentMessage::class, 'sender_agent_id')->latest();
    }

    public function receivedMessages(): HasMany
    {
        return $this->hasMany(AgentMessage::class, 'recipient_agent_id')->latest();
    }

    public function memories(): HasMany
    {
        return $this->hasMany(AgentMemory::class)->latest();
    }

    public function usages(): HasMany
    {
        return $this->hasMany(AgentUsage::class);
    }

    public function canUseTool(string $toolSlug, int $requestedLevel = 1): bool
    {
        $permission = $this->permissions()
            ->whereHas('tool', fn ($q) => $q->where('slug', $toolSlug)->where('is_enabled', true))
            ->first();

        if (! $permission || ! $permission->is_allowed) {
            return false;
        }

        return $requestedLevel <= $permission->authorization_level;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $letters = array_map(fn (string $p): string => strtoupper(substr($p, 0, 1)), array_slice($parts, 0, 2));

        return implode('', $letters) ?: $this->code;
    }

    public function effectiveActivityLocation(): string
    {
        $loc = $this->activity_location ?: 'desk';
        if ($loc !== 'desk' && $loc !== 'meeting_room' && $this->activity_until && $this->activity_until->isPast()) {
            return 'desk';
        }

        return $loc;
    }

    public function toOfficePayload(): array
    {
        $location = $this->effectiveActivityLocation();

        return [
            'id' => $this->id,
            'code' => $this->code,
            'slug' => $this->slug,
            'name' => $this->name,
            'role_title' => $this->role_title,
            'department' => $this->department?->name,
            'department_slug' => $this->department?->slug,
            'department_zone' => $this->office_zone,
            'room_label' => $this->room_label,
            'activity_location' => $location,
            'activity_note' => $location === 'desk' && $this->activity_location !== 'desk' ? null : $this->activity_note,
            'meeting_id' => $this->meeting_id,
            'status' => $this->status instanceof AgentStatus ? $this->status->value : (string) $this->status,
            'status_label' => $this->status instanceof AgentStatus ? $this->status->label() : (string) $this->status,
            'is_online' => $this->is_online,
            'position' => [
                'x' => (float) $this->position_x,
                'y' => (float) $this->position_y,
                'z' => (float) $this->position_z,
            ],
            'desk_rotation' => (float) $this->desk_rotation,
            'avatar_color' => $this->avatar_color,
            'model_name' => $this->modelConfig?->model_name,
            'provider_name' => $this->modelConfig?->provider?->name,
            'active_task' => $this->activeTask ? [
                'id' => $this->activeTask->id,
                'code' => $this->activeTask->code,
                'title' => $this->activeTask->title,
                'status' => $this->activeTask->status,
            ] : null,
            'workspace_path' => $this->primaryWorkspace?->disk_path,
            'tools' => $this->permissions
                ->where('is_allowed', true)
                ->map(fn (AgentPermission $p): array => [
                    'name' => $p->tool?->name ?? '',
                    'level' => $p->authorization_level,
                ])
                ->values()
                ->all(),
            'profile_url' => route('employees.show', $this->slug),
            'last_heartbeat_at' => $this->last_heartbeat_at?->toIso8601String(),
        ];
    }
}
