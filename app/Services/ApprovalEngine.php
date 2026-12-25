<?php

namespace App\Services;

use App\Enums\AuthorizationLevel;
use App\Models\Agent;
use App\Models\Approval;
use App\Models\ApprovalLog;
use App\Models\CompanySetting;
use App\Models\Project;
use App\Models\ProjectEnvironment;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ApprovalEngine
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function requestApproval(
        string $actionType,
        AuthorizationLevel $level,
        string $title,
        ?string $description = null,
        ?Project $project = null,
        ?Task $task = null,
        ?Agent $requestedBy = null,
        ?ProjectEnvironment $environment = null,
        array $payload = [],
    ): Approval {
        if ($level === AuthorizationLevel::AUTONOMOUS) {
            throw new RuntimeException('Level 1 autonomous actions do not require an approval record.');
        }

        $ttlHours = (int) CompanySetting::getValue('approval_ttl_hours', 48);

        return DB::transaction(function () use ($actionType, $level, $title, $description, $project, $task, $requestedBy, $environment, $payload, $ttlHours): Approval {
            $approval = Approval::query()->create([
                'project_id' => $project?->id,
                'task_id' => $task?->id,
                'requested_by_agent_id' => $requestedBy?->id,
                'environment_id' => $environment?->id,
                'action_type' => $actionType,
                'authorization_level' => $level->value,
                'title' => $title,
                'description' => $description,
                'payload' => $payload,
                'status' => 'pending',
                'expires_at' => now()->addHours(max(1, $ttlHours)),
            ]);

            ApprovalLog::query()->create([
                'approval_id' => $approval->id,
                'actor_type' => $requestedBy ? 'agent' : 'system',
                'actor_agent_id' => $requestedBy?->id,
                'event' => 'requested',
                'details' => [
                    'action_type' => $actionType,
                    'authorization_level' => $level->value,
                    'environment' => $environment?->name,
                ],
                'created_at' => now(),
            ]);

            if ($requestedBy) {
                $this->audit->recordAgentAction(
                    $requestedBy,
                    'approval.requested',
                    'approval',
                    $approval->id,
                    $level === AuthorizationLevel::HUMAN_CONTROLLED ? 'high' : 'warning',
                    ['title' => $title, 'level' => $level->value, 'action_type' => $actionType],
                    $project?->id
                );
            }

            return $approval;
        });
    }

    public function decide(Approval $approval, User $decider, string $decision, string $note): Approval
    {
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw new RuntimeException('Decision must be approved or rejected.');
        }

        if ($approval->status !== 'pending') {
            throw new RuntimeException("Approval #{$approval->id} is already {$approval->status}.");
        }

        if ($approval->isExpired()) {
            $approval->forceFill(['status' => 'expired'])->save();
            throw new RuntimeException("Approval #{$approval->id} has expired and cannot be decided.");
        }

        if (! $decider->canApproveLevel($approval->authorization_level)) {
            throw new RuntimeException("User role '{$decider->role}' is not authorized to decide Level {$approval->authorization_level} approvals.");
        }

        return DB::transaction(function () use ($approval, $decider, $decision, $note): Approval {
            $approval->forceFill([
                'status' => $decision,
                'decided_by_user_id' => $decider->id,
                'decided_at' => now(),
                'decision_note' => trim($note),
            ])->save();

            ApprovalLog::query()->create([
                'approval_id' => $approval->id,
                'actor_type' => 'user',
                'actor_user_id' => $decider->id,
                'event' => $decision,
                'details' => ['note' => trim($note), 'level' => $approval->authorization_level],
                'ip_address' => app()->bound('request') ? request()->ip() : null,
                'created_at' => now(),
            ]);

            $this->audit->recordUserAction(
                $decider,
                'approval.'.$decision,
                'approval',
                $approval->id,
                $approval->authorization_level === 3 ? 'high' : 'info',
                ['title' => $approval->title, 'decision' => $decision, 'note' => trim($note)],
                $approval->project_id
            );

            return $approval->refresh();
        });
    }

    public function hasValidApprovalForDeployment(Project $project, ProjectEnvironment $environment): ?Approval
    {
        $requiredLevel = $environment->name === 'production'
            ? AuthorizationLevel::HUMAN_CONTROLLED->value
            : AuthorizationLevel::APPROVAL_REQUIRED->value;

        return Approval::query()
            ->where('project_id', $project->id)
            ->where('environment_id', $environment->id)
            ->where('action_type', $environment->name === 'production' ? 'deploy_production' : 'deploy_staging')
            ->where('authorization_level', '>=', $requiredLevel)
            ->where('status', 'approved')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest('decided_at')
            ->first();
    }
}
