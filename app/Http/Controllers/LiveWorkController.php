<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\AgentMessage;
use App\Models\Artifact;
use App\Models\DesignSketch;
use App\Models\Project;
use App\Models\Workspace;
use App\Services\GitHubService;
use App\Services\ProjectCodeService;
use App\Services\WorkspaceManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LiveWorkController extends Controller
{
    public function employeeLive(Agent $agent, ProjectCodeService $code): JsonResponse
    {
        $agent->load(['activeTask.project', 'modelConfig.provider']);

        $latestRun = $agent->runs()->with('project')->latest('id')->first();
        $estimator = app(\App\Services\ProgressEstimator::class);
        $eta = $estimator->forAgent($agent, null, $latestRun && $latestRun->status === 'running' ? $latestRun : null);
        $activeProject = $agent->activeTask?->project
            ?? $latestRun?->project
            ?? Project::query()->latest('updated_at')->first();

        $latestSketch = null;
        if ($agent->slug === 'ui-ux-designer') {
            $sketch = DesignSketch::query()->with('project')->latest('id')->first();
            if ($sketch) {
                $latestSketch = [
                    'id' => $sketch->id,
                    'title' => $sketch->title,
                    'version' => $sketch->version,
                    'status' => $sketch->status,
                    'source_mode' => $sketch->source_mode,
                    'summary' => $sketch->summary,
                    'png_url' => data_get($sketch->canvas_data, 'figcraft_png') ? route('design-board.sketches.png', $sketch) : null,
                    'canvas_data' => $sketch->canvas_data,
                    'board_url' => route('design-board.index'),
                ];
            }
        }

        $projectFiles = [];
        $hasPreview = false;
        if ($activeProject) {
            $projectFiles = $code->listFiles($activeProject);
            $hasPreview = $code->entryHtmlPath($activeProject) !== null;
        }

        $messages = AgentMessage::query()
            ->with(['senderAgent', 'recipientAgent', 'senderUser'])
            ->where(fn ($q) => $q->where('sender_agent_id', $agent->id)->orWhere('recipient_agent_id', $agent->id))
            ->latest('id')
            ->limit(10)
            ->get()
            ->map(fn (AgentMessage $m): array => [
                'id' => $m->id,
                'direction' => $m->sender_agent_id === $agent->id ? 'out' : 'in',
                'peer' => $m->sender_agent_id === $agent->id
                    ? ($m->recipientAgent?->name ?? 'System')
                    : ($m->senderAgent?->name ?? $m->senderUser?->name ?? 'Director'),
                'event_type' => $m->event_type,
                'summary' => mb_substr((string) ($m->payload['summary'] ?? $m->payload['text'] ?? $m->payload['comment'] ?? json_encode($m->payload)), 0, 180),
                'at' => $m->created_at?->diffForHumans(),
            ])
            ->values();

        return response()->json([
            'agent' => [
                'slug' => $agent->slug,
                'name' => $agent->name,
                'status' => $agent->status->value,
                'status_label' => $agent->status->label(),
                'activity_location' => $agent->effectiveActivityLocation(),
                'activity_note' => $agent->activity_note,
                'model' => $agent->modelConfig?->model_name,
                'provider' => $agent->modelConfig?->provider?->name,
                'eta_remaining_seconds' => $eta['eta_remaining_seconds'],
                'estimated_total_seconds' => $eta['estimated_total_seconds'],
                'elapsed_seconds' => $eta['elapsed_seconds'],
                'progress_pct' => $eta['progress_pct'],
                'is_over_avg' => $eta['is_over_avg'],
                'eta_label' => \App\Services\ProgressEstimator::formatDuration($eta['eta_remaining_seconds']),
                'active_task' => $agent->activeTask ? [
                    'code' => $agent->activeTask->code,
                    'title' => $agent->activeTask->title,
                    'project_id' => $agent->activeTask->project_id,
                    'project_code' => $agent->activeTask->project?->code,
                ] : null,
            ],
            'latest_run' => $latestRun ? [
                'id' => $latestRun->id,
                'status' => $latestRun->status,
                'is_streaming' => $latestRun->status === 'running',
                'tokens_used' => $latestRun->tokens_used,
                'duration_ms' => $latestRun->duration_ms,
                'started_at' => $latestRun->started_at?->toIso8601String(),
                'finished_at' => $latestRun->finished_at?->toIso8601String(),
                'output' => mb_scrub((string) ($latestRun->output_summary ?: ''), 'UTF-8'),
                'error' => $latestRun->error_message ? mb_scrub((string) $latestRun->error_message, 'UTF-8') : null,
                'project_code' => $latestRun->project?->code,
            ] : null,
            'active_project' => $activeProject ? [
                'id' => $activeProject->id,
                'code' => $activeProject->code,
                'name' => $activeProject->name,
                'url' => route('projects.show', $activeProject),
                'preview_url' => $hasPreview ? route('projects.preview', $activeProject) : null,
            ] : null,
            'project_files' => $projectFiles,
            'latest_sketch' => $latestSketch,
            'messages' => $messages,
            'server_time' => now()->toIso8601String(),
        ], 200, [], JSON_INVALID_UTF8_SUBSTITUTE);
    }

    public function projectFiles(Project $project, ProjectCodeService $code, GitHubService $github): JsonResponse
    {
        return response()->json([
            'project_code' => $project->code,
            'files' => $code->listFiles($project),
            'has_preview' => $code->entryHtmlPath($project) !== null,
            'preview_url' => $code->entryHtmlPath($project) !== null ? route('projects.preview', $project) : null,
            'repository' => $project->repositories()->latest()->first(),
            'github_configured' => $github->config()['configured'],
        ]);
    }

    public function projectFileContent(Request $request, Project $project, ProjectCodeService $code): JsonResponse
    {
        $path = (string) $request->query('path', '');
        try {
            $content = $code->readFile($project, $path);

            return response()->json([
                'ok' => true,
                'path' => $path,
                'content' => $content,
                'extension' => strtolower(pathinfo($path, PATHINFO_EXTENSION)),
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 404);
        }
    }

    public function projectPreview(Project $project, ProjectCodeService $code): View
    {
        $html = $code->buildSandboxedPreviewHtml($project);
        $repo = $project->repositories()->latest()->first();

        return view('projects.preview', compact('project', 'html', 'repo'));
    }

    public function downloadZip(Project $project, ProjectCodeService $code): BinaryFileResponse
    {
        $zipPath = $code->buildZip($project);

        return response()->download($zipPath, strtolower($project->code).'-app.zip')->deleteFileAfterSend(true);
    }

    public function pushToGitHub(Request $request, Project $project, GitHubService $github): RedirectResponse
    {
        $result = $github->syncAndPush($project, $request->user());

        return $result['ok']
            ? back()->with('status', $result['message'])
            : back()->with('error', $result['message']);
    }

    public function artifactContent(Artifact $artifact): JsonResponse
    {
        $rel = (string) $artifact->file_path;
        if ($rel === '' || str_contains($rel, '..')) {
            return response()->json(['ok' => false, 'error' => 'Invalid artifact path.'], 404);
        }

        $root = realpath(app(WorkspaceManager::class)->rootPath());
        $full = base_path($rel);
        $real = realpath($full);
        if (! $root || ! $real || ! str_starts_with($real, $root.DIRECTORY_SEPARATOR) || ! is_file($real)) {
            return response()->json(['ok' => false, 'error' => 'Artifact file not found on disk.'], 404);
        }

        return response()->json([
            'ok' => true,
            'id' => $artifact->id,
            'title' => $artifact->title,
            'type' => $artifact->type,
            'file_path' => $artifact->file_path,
            'content' => mb_substr((string) file_get_contents($real), 0, 262144),
        ]);
    }

    public function workspaceFileContent(Request $request, Workspace $workspace, WorkspaceManager $manager): JsonResponse
    {
        $path = (string) $request->query('path', '');
        try {
            $content = $manager->readFile($workspace, $path);

            return response()->json([
                'ok' => true,
                'path' => $path,
                'content' => mb_substr($content, 0, 262144),
            ]);
        } catch (RuntimeException $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()], 404);
        }
    }
}
