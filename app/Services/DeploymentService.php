<?php

namespace App\Services;

use App\Enums\AuthorizationLevel;
use App\Enums\ProjectPhase;
use App\Models\Agent;
use App\Models\CompanySetting;
use App\Models\DeploymentLog;
use App\Models\Project;
use App\Models\ProjectEnvironment;
use App\Models\User;
use RuntimeException;

class DeploymentService
{
    public function __construct(
        private readonly ApprovalEngine $approvals,
        private readonly AuditService $audit,
        private readonly OrchestratorService $orchestrator,
    ) {}

    public function deploy(Project $project, ProjectEnvironment $environment, User $initiator, string $gitRef = 'main'): DeploymentLog
    {
        $blockOnCritical = (bool) CompanySetting::getValue('block_release_on_critical', true);
        if ($blockOnCritical && $project->hasCriticalReleaseBlocker()) {
            throw new RuntimeException('Release blocked: unresolved critical QA or security findings exist for this project.');
        }

        $approval = $this->approvals->hasValidApprovalForDeployment($project, $environment);
        if (! $approval && $environment->name === 'production') {
            throw new RuntimeException('Production deployment requires an explicit, unexpired Level 3 Human Director approval.');
        }

        if (! $approval && $environment->name === 'staging') {
            throw new RuntimeException('Staging deployment requires an explicit, unexpired Level 2 approval.');
        }

        $devops = Agent::query()->where('slug', 'devops-engineer')->first();

        $log = DeploymentLog::query()->create([
            'project_id' => $project->id,
            'environment_id' => $environment->id,
            'approval_id' => $approval?->id,
            'triggered_by_agent_id' => $devops?->id,
            'authorized_by_user_id' => $initiator->id,
            'git_ref' => $gitRef,
            'action' => 'deploy',
            'status' => 'approved',
            'log_output' => "Deployment authorized under approval #{$approval?->id} for {$environment->name} ({$gitRef}). Execution runner awaits Docker host connection.",
            'started_at' => now(),
        ]);

        $this->orchestrator->logEvent(
            $project,
            $environment->name === 'production' ? ProjectPhase::PRODUCTION->value : ProjectPhase::STAGING->value,
            'deployment.authorized',
            $environment->name === 'production' ? 'high' : 'info',
            "Deployment to {$environment->name} authorized under approval #{$approval?->id}",
            $devops,
            $initiator,
        );

        $this->audit->recordUserAction(
            $initiator,
            'deployment.authorized',
            'deployment_log',
            $log->id,
            $environment->name === 'production' ? 'high' : 'info',
            ['environment' => $environment->name, 'approval_id' => $approval?->id, 'git_ref' => $gitRef],
            $project->id
        );

        return $log;
    }

    public function requestEnvironmentApproval(Project $project, ProjectEnvironment $environment, ?Agent $devops = null): \App\Models\Approval
    {
        $level = $environment->name === 'production'
            ? AuthorizationLevel::HUMAN_CONTROLLED
            : AuthorizationLevel::APPROVAL_REQUIRED;

        return $this->approvals->requestApproval(
            actionType: $environment->name === 'production' ? 'deploy_production' : 'deploy_staging',
            level: $level,
            title: "Deploy {$project->code} to {$environment->name}",
            description: "Authorize DevOps Engineer to deploy {$project->name} into the {$environment->name} environment.",
            project: $project,
            requestedBy: $devops ?? Agent::query()->where('slug', 'devops-engineer')->first(),
            environment: $environment,
            payload: ['environment' => $environment->name, 'project_code' => $project->code],
        );
    }
}
