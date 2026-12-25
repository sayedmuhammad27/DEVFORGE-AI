<?php

namespace App\Models;

use App\Enums\ProjectPhase;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'slug',
        'brief',
        'stack',
        'phase',
        'status',
        'priority',
        'auto_mode',
        'telegram_chat_id',
        'awaiting_director_input',
        'pending_question',
        'pending_question_agent_id',
        'created_by',
        'ceo_authorized_at',
        'design_system_path',
        'target_url',
        'executive_summary',
    ];

    protected function casts(): array
    {
        return [
            'auto_mode' => 'boolean',
            'awaiting_director_input' => 'boolean',
            'ceo_authorized_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function pendingQuestionAgent(): BelongsTo
    {
        return $this->belongsTo(Agent::class, 'pending_question_agent_id');
    }

    public function repositories(): HasMany
    {
        return $this->hasMany(ProjectRepository::class);
    }

    public function environments(): HasMany
    {
        return $this->hasMany(ProjectEnvironment::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function artifacts(): HasMany
    {
        return $this->hasMany(Artifact::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(Approval::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(ProjectEvent::class)->latest();
    }

    public function testReports(): HasMany
    {
        return $this->hasMany(TestReport::class)->latest('executed_at');
    }

    public function securityReports(): HasMany
    {
        return $this->hasMany(SecurityReport::class)->latest('executed_at');
    }

    public function deploymentLogs(): HasMany
    {
        return $this->hasMany(DeploymentLog::class)->latest();
    }

    public function designSketches(): HasMany
    {
        return $this->hasMany(DesignSketch::class)->latest();
    }

    public function meetings(): HasMany
    {
        return $this->hasMany(OfficeMeeting::class)->latest();
    }

    public function phaseLabel(): string
    {
        return ProjectPhase::tryFrom($this->phase)?->label() ?? 'Phase '.$this->phase;
    }

    public function hasCriticalReleaseBlocker(): bool
    {
        $securityBlocked = $this->securityReports()
            ->where(fn ($q) => $q->where('critical_count', '>', 0)->orWhere('status', 'critical_blocked'))
            ->exists();

        $qaBlocked = $this->testReports()
            ->where('critical_failures', '>', 0)
            ->exists();

        return $securityBlocked || $qaBlocked;
    }
}
