<?php

namespace App\Services;

use App\Enums\AgentStatus;
use App\Enums\ProjectPhase;
use App\Models\Agent;
use App\Models\AgentMemory;
use App\Models\AgentMessage;
use App\Models\Artifact;
use App\Models\CompanySetting;
use App\Models\Project;
use App\Models\ProjectEvent;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class OrchestratorService
{
    public function __construct(
        private readonly AuditService $audit,
        private readonly WorkspaceManager $workspaces,
    ) {}

    public function createProjectFromBrief(User $director, string $name, string $brief, string $priority = 'normal', string $stack = 'laravel-livewire-tailwind'): Project
    {
        return DB::transaction(function () use ($director, $name, $brief, $priority, $stack): Project {
            $next = Project::withTrashed()->count() + 1;
            $code = 'DF-PRJ-'.str_pad((string) $next, 3, '0', STR_PAD_LEFT);
            $slug = Str::slug($name).'-'.strtolower(Str::random(4));

            $project = Project::query()->create([
                'code' => $code,
                'name' => trim($name),
                'slug' => $slug,
                'brief' => trim($brief),
                'stack' => $stack,
                'phase' => ProjectPhase::INTAKE->value,
                'status' => 'intake',
                'priority' => $priority,
                'created_by' => $director->id,
                'design_system_path' => 'design-system/'.$slug.'/MASTER.md',
            ]);

            foreach (['local', 'staging', 'production'] as $envName) {
                $project->environments()->create([
                    'name' => $envName,
                    'driver' => 'docker',
                    'status' => 'unprovisioned',
                    'cpu_limit' => $envName === 'production' ? 2.00 : 1.00,
                    'memory_limit_mb' => $envName === 'production' ? 2048 : 1024,
                    'disk_limit_mb' => 4096,
                ]);
            }

            $ceo = Agent::query()->where('slug', 'ceo')->first();
            $pm = Agent::query()->where('slug', 'project-manager')->first();

            AgentMemory::query()->create([
                'project_id' => $project->id,
                'scope' => 'project',
                'memory_key' => 'project_brief',
                'content' => trim($brief),
                'source_type' => 'user',
                'source_id' => $director->id,
            ]);

            $this->logEvent($project, ProjectPhase::INTAKE->value, 'project.created', 'info', "Project {$code} submitted to CEO Agent by {$director->name}", null, $director);

            if ($ceo) {
                $this->sendMessage(
                    senderType: 'user',
                    senderUser: $director,
                    senderAgent: null,
                    recipientType: 'agent',
                    recipientAgent: $ceo,
                    eventType: 'project_intake',
                    payload: [
                        'project_code' => $code,
                        'project_name' => $project->name,
                        'brief' => $project->brief,
                        'priority' => $priority,
                        'stack' => $stack,
                    ],
                    project: $project,
                    priority: $priority,
                );

                $task = $this->createTask(
                    project: $project,
                    title: 'CEO evaluation and project authorization',
                    description: 'Evaluate project brief, assess risks, and authorize transition to Project Planning.',
                    phase: ProjectPhase::INTAKE->value,
                    assignedAgent: $ceo,
                    createdByUser: $director,
                    priority: $priority,
                );

                $ceo->forceFill([
                    'status' => AgentStatus::THINKING,
                    'is_online' => true,
                    'active_task_id' => $task->id,
                    'last_heartbeat_at' => now(),
                ])->save();

                $this->workspaces->ensureProjectWorkspace($ceo, $project);
            }

            if ($pm) {
                $this->sendMessage(
                    senderType: 'user',
                    senderUser: $director,
                    senderAgent: null,
                    recipientType: 'agent',
                    recipientAgent: $pm,
                    eventType: 'project_standby',
                    payload: ['project_code' => $code, 'note' => 'Await CEO authorization before task breakdown.'],
                    project: $project,
                    priority: 'normal',
                );
            }

            $this->audit->recordUserAction($director, 'project.created', 'project', $project->id, 'info', ['code' => $code, 'name' => $project->name], $project->id);

            return $project;
        });
    }

    public function sendMessage(
        string $senderType,
        ?User $senderUser,
        ?Agent $senderAgent,
        string $recipientType,
        ?Agent $recipientAgent,
        string $eventType,
        array $payload,
        ?Project $project = null,
        ?Task $task = null,
        string $priority = 'normal',
        ?string $correlationId = null,
        int $hopCount = 0,
        ?User $recipientUser = null,
    ): AgentMessage {
        $maxHops = (int) CompanySetting::getValue('max_agent_hops', 8);

        if ($hopCount > $maxHops) {
            throw new RuntimeException("Message hop limit ({$maxHops}) exceeded. Escalated to Human Director to prevent infinite loops.");
        }

        $message = AgentMessage::query()->create([
            'message_uuid' => (string) Str::uuid(),
            'project_id' => $project?->id,
            'task_id' => $task?->id,
            'sender_type' => $senderType,
            'sender_agent_id' => $senderAgent?->id,
            'sender_user_id' => $senderUser?->id,
            'recipient_type' => $recipientType,
            'recipient_agent_id' => $recipientAgent?->id,
            'recipient_user_id' => $recipientUser?->id,
            'event_type' => $eventType,
            'priority' => $priority,
            'payload' => $payload,
            'status' => 'dispatched',
            'hop_count' => $hopCount,
            'correlation_id' => $correlationId ?: (string) Str::uuid(),
        ]);

        if ($senderAgent) {
            $senderAgent->forceFill(['status' => AgentStatus::COMMUNICATING, 'is_online' => true, 'last_heartbeat_at' => now()])->save();
        }

        return $message;
    }

    public function createTask(
        Project $project,
        string $title,
        ?string $description,
        int $phase,
        ?Agent $assignedAgent = null,
        ?Agent $createdByAgent = null,
        ?User $createdByUser = null,
        string $priority = 'normal',
        ?string $acceptanceCriteria = null,
    ): Task {
        $seq = Task::withTrashed()->where('project_id', $project->id)->count() + 1;
        $code = $project->code.'-T'.str_pad((string) $seq, 2, '0', STR_PAD_LEFT);

        $task = Task::query()->create([
            'project_id' => $project->id,
            'code' => $code,
            'title' => trim($title),
            'description' => $description,
            'phase' => $phase,
            'priority' => $priority,
            'status' => $assignedAgent ? 'queued' : 'pending',
            'assigned_agent_id' => $assignedAgent?->id,
            'created_by_agent_id' => $createdByAgent?->id,
            'created_by_user_id' => $createdByUser?->id,
            'branch_name' => $assignedAgent ? 'agent/'.$assignedAgent->slug.'/'.strtolower($code) : null,
            'acceptance_criteria' => $acceptanceCriteria,
        ]);

        $this->logEvent($project, $phase, 'task.created', 'info', "Task {$code} created: {$task->title}", $assignedAgent, $createdByUser, $task);

        return $task;
    }

    public function generateWorkflowPlanTasks(Project $project, Agent $pm, ?User $actor = null): array
    {
        $blueprint = [
            ['slug' => 'business-analyst', 'phase' => ProjectPhase::REQUIREMENTS->value, 'title' => 'Author BRD, SRS, user stories, and acceptance criteria'],
            ['slug' => 'system-architect', 'phase' => ProjectPhase::ARCHITECTURE->value, 'title' => 'Define system architecture, ERD draft, and API contracts'],
            ['slug' => 'ui-ux-designer', 'phase' => ProjectPhase::DESIGN->value, 'title' => 'Generate UI UX Pro Max design system and page specifications'],
            ['slug' => 'database-engineer', 'phase' => ProjectPhase::DEVELOPMENT->value, 'title' => 'Build normalized migrations, indexes, and backup strategy'],
            ['slug' => 'backend-developer', 'phase' => ProjectPhase::DEVELOPMENT->value, 'title' => 'Implement Laravel domain services, policies, and endpoints'],
            ['slug' => 'frontend-developer', 'phase' => ProjectPhase::DEVELOPMENT->value, 'title' => 'Implement Blade, Livewire, Tailwind UI, and responsive layouts'],
            ['slug' => 'qa-engineer', 'phase' => ProjectPhase::QA->value, 'title' => 'Execute automated unit, feature, and acceptance test suites'],
            ['slug' => 'security-engineer', 'phase' => ProjectPhase::SECURITY->value, 'title' => 'Run OWASP, auth, secrets, and dependency security audit'],
            ['slug' => 'code-reviewer', 'phase' => ProjectPhase::CODE_REVIEW->value, 'title' => 'Review code standards, maintainability, and architecture compliance'],
            ['slug' => 'devops-engineer', 'phase' => ProjectPhase::STAGING->value, 'title' => 'Prepare Docker staging environment and release plan'],
        ];

        return DB::transaction(function () use ($project, $pm, $actor, $blueprint): array {
            $created = [];
            $previous = null;

            foreach ($blueprint as $item) {
                $agent = Agent::query()->where('slug', $item['slug'])->first();
                $task = $this->createTask(
                    project: $project,
                    title: $item['title'],
                    description: "Planned by {$pm->name} for {$project->code} ({$project->name}).",
                    phase: $item['phase'],
                    assignedAgent: $agent,
                    createdByAgent: $pm,
                    createdByUser: $actor,
                    priority: $project->priority,
                );

                if ($previous) {
                    $task->dependencies()->syncWithoutDetaching([$previous->id => ['dependency_type' => 'blocks']]);
                }

                $created[] = $task;
                $previous = $task;
            }

            $project->forceFill([
                'phase' => ProjectPhase::PLANNING->value,
                'status' => 'planning',
                'ceo_authorized_at' => $project->ceo_authorized_at ?? now(),
            ])->save();

            $this->logEvent($project, ProjectPhase::PLANNING->value, 'project.planned', 'info', 'Standard 10-stage department task plan generated with dependencies.', $pm, $actor);

            return $created;
        });
    }

    public function submitArtifact(Project $project, Agent $agent, string $type, string $title, string $contents, ?Task $task = null, string $filename = 'artifact.md'): Artifact
    {
        $workspace = $this->workspaces->ensureProjectWorkspace($agent, $project);
        $relName = 'artifacts/'.Str::slug($type).'-'.basename($filename);
        $fullPath = $this->workspaces->writeFile($workspace, $relName, $contents);

        $artifact = Artifact::query()->create([
            'project_id' => $project->id,
            'task_id' => $task?->id,
            'agent_id' => $agent->id,
            'type' => $type,
            'title' => $title,
            'file_path' => $workspace->disk_path.'/'.$relName,
            'mime_type' => str_ends_with($filename, '.json') ? 'application/json' : 'text/markdown',
            'checksum_sha256' => hash_file('sha256', $fullPath) ?: null,
            'version' => Artifact::query()->where('project_id', $project->id)->where('type', $type)->count() + 1,
            'size_bytes' => filesize($fullPath) ?: strlen($contents),
            'summary' => mb_substr(strip_tags($contents), 0, 280),
            'status' => 'submitted',
        ]);

        $this->logEvent($project, $task?->phase ?? $project->phase, 'artifact.submitted', 'info', "{$agent->name} submitted {$title}", $agent, null, $task);

        return $artifact;
    }

    public function markDeadLetter(AgentMessage $message, string $reason): AgentMessage
    {
        $message->forceFill([
            'status' => $message->retry_count + 1 >= $message->max_retries ? 'dead_letter' : 'failed',
            'retry_count' => $message->retry_count + 1,
            'error_message' => mb_substr($reason, 0, 500),
        ])->save();

        return $message;
    }

    public function logEvent(
        ?Project $project,
        ?int $phase,
        string $eventType,
        string $severity,
        string $title,
        ?Agent $agent = null,
        ?User $user = null,
        ?Task $task = null,
        array $metadata = [],
    ): ProjectEvent {
        return ProjectEvent::query()->create([
            'project_id' => $project?->id,
            'agent_id' => $agent?->id,
            'user_id' => $user?->id,
            'task_id' => $task?->id,
            'phase' => $phase,
            'event_type' => $eventType,
            'severity' => $severity,
            'title' => mb_substr($title, 0, 220),
            'metadata' => $metadata,
        ]);
    }
}
