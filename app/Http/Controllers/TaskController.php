<?php

namespace App\Http\Controllers;

use App\Enums\ProjectPhase;
use App\Models\Agent;
use App\Models\Project;
use App\Models\Task;
use App\Services\OfficeActivityService;
use App\Services\OrchestratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $query = Task::query()->with(['project', 'assignedAgent', 'dependencies'])->latest();

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }
        if ($projectId = $request->integer('project_id')) {
            $query->where('project_id', $projectId);
        }

        $tasks = $query->get();
        $projects = Project::query()->orderBy('name')->get();
        $agents = Agent::query()->orderBy('sort_order')->get();
        $phases = ProjectPhase::cases();

        return view('tasks.index', compact('tasks', 'projects', 'agents', 'phases'));
    }

    public function store(Request $request, OrchestratorService $orchestrator): RedirectResponse
    {
        $data = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:4000'],
            'phase' => ['required', 'integer', 'between:1,13'],
            'priority' => ['required', 'in:low,normal,high,critical'],
            'assigned_agent_id' => ['nullable', 'exists:agents,id'],
            'acceptance_criteria' => ['nullable', 'string', 'max:3000'],
        ]);

        $project = Project::query()->findOrFail($data['project_id']);
        $agent = ! empty($data['assigned_agent_id']) ? Agent::query()->find($data['assigned_agent_id']) : null;

        $task = $orchestrator->createTask(
            project: $project,
            title: $data['title'],
            description: $data['description'] ?? null,
            phase: (int) $data['phase'],
            assignedAgent: $agent,
            createdByUser: $request->user(),
            priority: $data['priority'],
            acceptanceCriteria: $data['acceptance_criteria'] ?? null,
        );

        return back()->with('status', "Task {$task->code} created.");
    }

    public function updateStatus(Request $request, Task $task, OrchestratorService $orchestrator, OfficeActivityService $activity): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,queued,in_progress,review,blocked,completed,failed,cancelled'],
        ]);

        $task->forceFill([
            'status' => $data['status'],
            'started_at' => $data['status'] === 'in_progress' && ! $task->started_at ? now() : $task->started_at,
            'completed_at' => $data['status'] === 'completed' ? now() : null,
        ])->save();

        $agent = $task->assignedAgent;
        if ($agent && $data['status'] === 'completed' && in_array($agent->slug, ['backend-developer', 'database-engineer'], true)) {
            $activity->sendToServerRoom($agent, "Saving {$task->code} data to Server Room", $task->project, 60);
        } elseif ($agent && $data['status'] === 'in_progress' && $agent->slug === 'ui-ux-designer') {
            $activity->sendToDesignBoard($agent, "Working on Design Board for {$task->code}", $task->project, 90);
        }

        $orchestrator->logEvent(
            $task->project,
            $task->phase,
            'task.status_changed',
            $data['status'] === 'failed' || $data['status'] === 'blocked' ? 'warning' : 'info',
            "Task {$task->code} moved to {$data['status']}",
            $agent,
            $request->user(),
            $task
        );

        return back()->with('status', "Task {$task->code} updated to {$data['status']}.");
    }
}
