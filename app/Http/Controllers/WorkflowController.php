<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Models\Project;
use App\Services\AutonomousWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WorkflowController extends Controller
{
    public function tick(Request $request, AutonomousWorkflowService $workflow): JsonResponse
    {
        $configuredSecret = CompanySetting::getSecret('workflow_tick_secret');
        $incomingSecret = (string) $request->header('X-Workflow-Secret', '');

        if (! $configuredSecret || ! hash_equals($configuredSecret, $incomingSecret)) {
            return response()->json(['ok' => false, 'error' => 'Invalid workflow secret.'], 403);
        }

        $project = Project::query()
            ->where('auto_mode', true)
            ->where('awaiting_director_input', false)
            ->whereNotIn('status', ['delivered', 'archived'])
            ->latest('updated_at')
            ->first();

        if (! $project) {
            return response()->json(['ok' => true, 'status' => 'idle', 'message' => 'No runnable auto-mode project.']);
        }

        if (! $project->ceo_authorized_at && $project->tasks()->where('phase', '>', 1)->doesntExist()) {
            $result = $workflow->startAutonomousProject($project, null, 'id');
        } else {
            $result = $workflow->advanceProject($project, null, 1, 'id', false);
        }

        return response()->json($result + ['project_code' => $project->code]);
    }

    public function advance(Request $request, Project $project, AutonomousWorkflowService $workflow): JsonResponse|RedirectResponse
    {
        $retryFailed = ! $request->expectsJson();
        if (! $project->ceo_authorized_at && $project->tasks()->where('phase', '>', 1)->doesntExist()) {
            $result = $workflow->startAutonomousProject($project, null, 'id');
        } else {
            $result = $workflow->advanceProject($project, null, 1, 'id', $retryFailed);
        }

        if ($request->expectsJson()) {
            return response()->json($result + ['project_code' => $project->code, 'phase' => $project->phase, 'auto_mode' => $project->fresh()->auto_mode, 'awaiting_director_input' => $project->fresh()->awaiting_director_input]);
        }

        return back()->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    public function toggleAutoMode(Request $request, Project $project): RedirectResponse
    {
        $next = ! (bool) $project->auto_mode;
        $project->forceFill(['auto_mode' => $next])->save();

        return back()->with('status', $next ? "Auto mode resumed for {$project->code}." : "Auto mode paused for {$project->code}.");
    }
}
