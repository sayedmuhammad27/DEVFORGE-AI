<?php

namespace App\Http\Controllers;

use App\Enums\ProjectPhase;
use App\Models\Agent;
use App\Models\Project;
use App\Services\DesignSystemService;
use App\Services\ModelGateway;
use App\Services\OfficeActivityService;
use App\Services\OrchestratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class ProjectController extends Controller
{
    public function index(): View
    {
        $projects = Project::query()
            ->with(['creator'])
            ->withCount(['tasks', 'artifacts', 'approvals' => fn ($q) => $q->where('status', 'pending')])
            ->latest()
            ->get();

        return view('projects.index', compact('projects'));
    }

    public function store(Request $request, OrchestratorService $orchestrator): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'brief' => ['required', 'string', 'min:20', 'max:5000'],
            'priority' => ['required', 'in:low,normal,high,critical'],
            'stack' => ['required', 'string', 'max:80'],
        ]);

        $project = $orchestrator->createProjectFromBrief(
            $request->user(),
            $data['name'],
            $data['brief'],
            $data['priority'],
            $data['stack'],
        );

        $project->forceFill(['auto_mode' => $request->boolean('auto_mode', true)])->save();

        return redirect()->route('projects.show', $project)
            ->with('status', "Project {$project->code} submitted to CEO Agent.".($project->auto_mode ? ' Auto mode enabled.' : ''));
    }

    public function show(Project $project): View
    {
        $project->load([
            'creator',
            'pendingQuestionAgent',
            'environments.deploymentLogs',
            'repositories',
            'tasks.assignedAgent',
            'tasks.dependencies',
            'artifacts.agent',
            'designSketches',
            'approvals.requestedByAgent',
            'approvals.decidedByUser',
            'events.agent',
            'events.user',
            'testReports',
            'securityReports',
        ]);

        $phases = ProjectPhase::cases();
        $agents = Agent::query()->orderBy('sort_order')->get();
        $codeSvc = app(\App\Services\ProjectCodeService::class);
        $projectFiles = $codeSvc->listFiles($project);
        $hasPreview = $codeSvc->entryHtmlPath($project) !== null;
        $githubCfg = app(\App\Services\GitHubService::class)->config();
        $latestSketch = $project->designSketches->first();

        return view('projects.show', compact('project', 'phases', 'agents', 'projectFiles', 'hasPreview', 'githubCfg', 'latestSketch'));
    }

    public function evaluateCeo(Project $project, ModelGateway $gateway, OrchestratorService $orchestrator): RedirectResponse
    {
        $ceo = Agent::query()->where('slug', 'ceo')->firstOrFail();
        $task = $project->tasks()->where('assigned_agent_id', $ceo->id)->latest()->first();

        $prompt = "Evaluate this project brief for {$project->code} ({$project->name}). Provide strategic assessment, key risks, recommended phasing, and authorization decision.\n\nBrief:\n{$project->brief}";

        try {
            $result = $gateway->invoke($ceo, $prompt, $project, $task, ['stack' => $project->stack, 'priority' => $project->priority]);
        } catch (Throwable $e) {
            return back()->with('error', 'CEO evaluation failed: '.$e->getMessage());
        }

        if (! $result['ok']) {
            return back()->with('error', 'CEO model call did not succeed: '.$result['error']);
        }

        $orchestrator->submitArtifact(
            $project,
            $ceo,
            'executive_report',
            "CEO Evaluation: {$project->code}",
            (string) $result['content'],
            $task,
            'ceo-evaluation.md'
        );

        $project->forceFill([
            'ceo_authorized_at' => now(),
            'executive_summary' => mb_substr((string) $result['content'], 0, 1200),
        ])->save();

        if ($task) {
            $task->forceFill(['status' => 'completed', 'completed_at' => now()])->save();
        }

        return back()->with('status', "CEO Agent completed evaluation using {$result['model']}.");
    }

    public function generatePlan(Request $request, Project $project, OrchestratorService $orchestrator): RedirectResponse
    {
        $pm = Agent::query()->where('slug', 'project-manager')->firstOrFail();
        $created = $orchestrator->generateWorkflowPlanTasks($project, $pm, $request->user());

        return back()->with('status', 'Project Manager created '.count($created).' sequenced workflow tasks.');
    }

    public function generateDesignSystem(Request $request, Project $project, DesignSystemService $designSystems): RedirectResponse
    {
        $data = $request->validate([
            'design_query' => ['required', 'string', 'min:3', 'max:180'],
        ]);

        try {
            $path = $designSystems->generateProjectMaster($project, $data['design_query']);

            return back()->with('status', "Design system generated via UI UX Pro Max and persisted to {$path}.");
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function generatePmReport(Project $project, OfficeActivityService $activity, OrchestratorService $orchestrator): RedirectResponse
    {
        $pm = Agent::query()->where('slug', 'project-manager')->firstOrFail();
        $report = $activity->generateProjectReport($project);
        $orchestrator->submitArtifact(
            $project,
            $pm,
            'progress_report',
            "PM Status Report: {$project->code}",
            $report,
            null,
            'pm-report.md',
        );

        return back()->with('status', 'Project Manager status report generated from live database records.');
    }
}
