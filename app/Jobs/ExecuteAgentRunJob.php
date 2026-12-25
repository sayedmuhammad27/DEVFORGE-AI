<?php

namespace App\Jobs;

use App\Models\Agent;
use App\Models\Project;
use App\Models\Task;
use App\Services\ModelGateway;
use App\Services\OfficeActivityService;
use App\Services\OrchestratorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ExecuteAgentRunJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(
        public readonly int $agentId,
        public readonly string $prompt,
        public readonly ?int $projectId = null,
        public readonly ?int $taskId = null,
        public readonly array $context = [],
    ) {}

    public function handle(ModelGateway $gateway, OrchestratorService $orchestrator, OfficeActivityService $activity): void
    {
        $agent = Agent::query()->find($this->agentId);
        if (! $agent) {
            return;
        }

        $project = $this->projectId ? Project::query()->find($this->projectId) : null;
        $task = $this->taskId ? Task::query()->find($this->taskId) : null;

        $result = $gateway->invoke($agent, $this->prompt, $project, $task, $context = $this->context);

        if ($result['ok'] && $project && filled($result['content'])) {
            $orchestrator->submitArtifact(
                project: $project,
                agent: $agent,
                type: $agent->slug === 'ceo' ? 'executive_report' : 'other',
                title: $agent->name.' output for '.($task?->code ?? $project->code),
                contents: (string) $result['content'],
                task: $task,
                filename: $agent->slug.'-run-'.$result['run']->id.'.md',
            );

            if ($task) {
                $task->forceFill(['status' => 'review'])->save();
            }

            if (in_array($agent->slug, ['backend-developer', 'database-engineer'], true)) {
                $activity->sendToServerRoom($agent, 'Saving output for '.($task?->code ?? $project->code), $project, 60);
            } elseif ($agent->slug === 'ui-ux-designer') {
                $activity->sendToDesignBoard($agent, 'Updating Design Board for '.($task?->code ?? $project->code), $project, 90);
            }
        } elseif (! $result['ok'] && $project) {
            $orchestrator->logEvent(
                $project,
                $task?->phase ?? $project->phase,
                'agent.run_failed',
                'error',
                "{$agent->name} run failed: ".mb_substr((string) $result['error'], 0, 140),
                $agent,
                null,
                $task,
            );
        }
    }
}
