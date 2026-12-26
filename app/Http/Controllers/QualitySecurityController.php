<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\AgentMemory;
use App\Models\AgentSkill;
use App\Models\AgentTool;
use App\Models\AgentUsage;
use App\Models\Artifact;
use App\Models\CompanySetting;
use App\Models\DesignSketch;
use App\Models\ModelUsage;
use App\Models\Project;
use App\Models\SecurityReport;
use App\Models\TestReport;
use App\Services\DesignSystemService;
use App\Services\FigcraftService;
use App\Services\OfficeActivityService;
use App\Services\QualityGateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;
use Throwable;

class QualitySecurityController extends Controller
{
    public function designBoard(Request $request, DesignSystemService $designSystems): View
    {
        $installed = $designSystems->isInstalled();
        $designRoot = base_path('design-system');
        $masterFiles = [];

        if (File::isDirectory($designRoot)) {
            foreach (File::allFiles($designRoot) as $file) {
                if (str_ends_with($file->getFilename(), '.md')) {
                    $masterFiles[] = [
                        'path' => str_replace('\\', '/', str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getPathname())),
                        'size' => $file->getSize(),
                        'modified_at' => date('Y-m-d H:i', $file->getMTime()),
                        'preview' => mb_substr(File::get($file->getPathname()), 0, 1200),
                    ];
                }
            }
        }

        $searchOutput = session('design_search_output');
        $searchQuery = session('design_search_query');
        $projects = Project::query()->orderBy('name')->get();
        $designer = Agent::query()->where('slug', 'ui-ux-designer')->with('skills')->first();
        $sketches = DesignSketch::query()->with(['project', 'agent', 'feedback'])->latest()->get();
        $figcraftStatus = app(FigcraftService::class)->status();
        $figcraftMcpUrl = $figcraftStatus['mcp_url'];
        $figcraftBinary = $figcraftStatus['cli_ready'];

        return view('design-board.index', compact('installed', 'masterFiles', 'searchOutput', 'searchQuery', 'projects', 'designer', 'sketches', 'figcraftMcpUrl', 'figcraftBinary', 'figcraftStatus'));
    }

    public function sketchPng(DesignSketch $sketch)
    {
        $pngRel = (string) data_get($sketch->canvas_data, 'figcraft_png', '');
        if ($pngRel === '' || str_contains($pngRel, '..')) {
            abort(404);
        }
        $fullPath = base_path($pngRel);
        $allowedRoot = realpath(base_path('agent-workspaces/ui-ux-designer/figcraft'));
        $real = realpath($fullPath);
        if (! $allowedRoot || ! $real || ! str_starts_with($real, $allowedRoot.DIRECTORY_SEPARATOR) || ! is_file($real)) {
            abort(404);
        }

        return response()->file($real, ['Content-Type' => 'image/png']);
    }

    public function createDesignSketch(Request $request, OfficeActivityService $activity): RedirectResponse
    {
        $data = $request->validate([
            'project_id' => ['nullable', 'exists:projects,id'],
            'title' => ['nullable', 'string', 'max:180'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'figcraft_ref' => ['nullable', 'string', 'max:255'],
        ]);

        $project = ! empty($data['project_id']) ? Project::query()->find($data['project_id']) : null;
        $sketch = $activity->createDesignSketch(
            $project,
            $data['title'] ?? null,
            $data['summary'] ?? null,
            $data['figcraft_ref'] ?? null,
            $request->user(),
            $request->boolean('use_ai', false),
        );

        return back()->with('status', "UI/UX Designer drew sketch v{$sketch->version} ({$sketch->source_mode}): {$sketch->title}.");
    }

    public function submitDesignFeedback(Request $request, DesignSketch $sketch, OfficeActivityService $activity): RedirectResponse
    {
        $data = $request->validate([
            'comment' => ['required', 'string', 'min:3', 'max:2000'],
            'action_requested' => ['required', 'in:revise,approve,note'],
        ]);

        $activity->submitDesignFeedback($sketch, $request->user(), $data['comment'], $data['action_requested']);

        return back()->with('status', "Feedback saved on '{$sketch->title}' ({$data['action_requested']}).");
    }

    public function searchDesignSkill(Request $request, DesignSystemService $designSystems): RedirectResponse
    {
        $data = $request->validate([
            'query' => ['required', 'string', 'min:2', 'max:120'],
            'domain' => ['nullable', 'in:style,color,chart,landing,product,ux,typography,icons,gsap,react,web,google-fonts'],
            'stack' => ['nullable', 'in:laravel,threejs,html-tailwind,react,vue,svelte,nextjs'],
        ]);

        try {
            $output = $designSystems->search($data['query'], $data['domain'] ?: null, $data['stack'] ?: null, 5);

            return back()
                ->with('design_search_output', $output)
                ->with('design_search_query', $data['query']);
        } catch (Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function knowledge(): View
    {
        $memories = AgentMemory::query()->with(['project', 'agent'])->latest()->limit(50)->get();
        $artifacts = Artifact::query()->with(['project', 'agent', 'task'])->latest()->limit(50)->get();

        return view('knowledge.index', compact('memories', 'artifacts'));
    }

    public function skills(): View
    {
        $skills = AgentSkill::query()->with('agents')->orderByDesc('is_mandatory')->orderBy('name')->get();
        $tools = AgentTool::query()->with('permissions.agent')->orderBy('authorization_level')->orderBy('name')->get();

        return view('skills.index', compact('skills', 'tools'));
    }

    public function testing(): View
    {
        $reports = TestReport::query()->with(['project', 'agent', 'task'])->latest('executed_at')->get();
        $projects = Project::query()->orderBy('name')->get();

        return view('testing.index', compact('reports', 'projects'));
    }

    public function storeTestReport(Request $request, QualityGateService $quality): RedirectResponse
    {
        $data = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'suite_name' => ['required', 'string', 'max:120'],
            'command_run' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:passed,failed,error,skipped'],
            'passed_count' => ['required', 'integer', 'min:0'],
            'failed_count' => ['required', 'integer', 'min:0'],
            'skipped_count' => ['required', 'integer', 'min:0'],
            'critical_failures' => ['required', 'integer', 'min:0'],
            'duration_ms' => ['nullable', 'integer', 'min:0'],
            'output_excerpt' => ['nullable', 'string', 'max:4000'],
        ]);

        $project = Project::query()->findOrFail($data['project_id']);
        $quality->recordTestReport(
            project: $project,
            suiteName: $data['suite_name'],
            status: $data['status'],
            passed: (int) $data['passed_count'],
            failed: (int) $data['failed_count'],
            skipped: (int) $data['skipped_count'],
            criticalFailures: (int) $data['critical_failures'],
            commandRun: $data['command_run'] ?? null,
            outputExcerpt: $data['output_excerpt'] ?? null,
            durationMs: isset($data['duration_ms']) ? (int) $data['duration_ms'] : null,
        );

        return back()->with('status', "Test report recorded for {$project->code}.");
    }

    public function security(): View
    {
        $reports = SecurityReport::query()->with(['project', 'agent', 'task'])->latest('executed_at')->get();
        $projects = Project::query()->orderBy('name')->get();
        $blockedProjects = $projects->filter(fn (Project $p): bool => $p->hasCriticalReleaseBlocker());

        return view('security.index', compact('reports', 'projects', 'blockedProjects'));
    }

    public function storeSecurityReport(Request $request, QualityGateService $quality): RedirectResponse
    {
        $data = $request->validate([
            'project_id' => ['required', 'exists:projects,id'],
            'scan_type' => ['required', 'string', 'max:80'],
            'critical_count' => ['required', 'integer', 'min:0'],
            'high_count' => ['required', 'integer', 'min:0'],
            'medium_count' => ['required', 'integer', 'min:0'],
            'low_count' => ['required', 'integer', 'min:0'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'remediation' => ['nullable', 'string', 'max:3000'],
        ]);

        $project = Project::query()->findOrFail($data['project_id']);
        $quality->recordSecurityReport(
            project: $project,
            scanType: $data['scan_type'],
            critical: (int) $data['critical_count'],
            high: (int) $data['high_count'],
            medium: (int) $data['medium_count'],
            low: (int) $data['low_count'],
            findings: [],
            summary: $data['summary'] ?? null,
            remediation: $data['remediation'] ?? null,
        );

        return back()->with('status', "Security report recorded for {$project->code}.");
    }

    public function analytics(): View
    {
        $totalTokens = (int) ModelUsage::query()->sum('total_tokens');
        $totalCost = (float) ModelUsage::query()->sum('estimated_cost_usd');
        $totalCalls = ModelUsage::query()->count();
        $failedCalls = ModelUsage::query()->where('status', 'failed')->count();

        $byAgent = AgentUsage::query()
            ->with('agent')
            ->selectRaw('agent_id, SUM(runs_count) as runs_sum, SUM(success_count) as success_sum, SUM(failed_count) as failed_sum, SUM(tokens_total) as tokens_sum, SUM(estimated_cost_usd) as cost_sum')
            ->groupBy('agent_id')
            ->get();

        $recentUsages = ModelUsage::query()
            ->with(['modelConfig.provider', 'agent', 'project'])
            ->latest()
            ->limit(30)
            ->get();

        return view('analytics.index', compact('totalTokens', 'totalCost', 'totalCalls', 'failedCalls', 'byAgent', 'recentUsages'));
    }
}
