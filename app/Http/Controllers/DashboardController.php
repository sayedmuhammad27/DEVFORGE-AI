<?php

namespace App\Http\Controllers;

use App\Enums\AgentStatus;
use App\Models\Agent;
use App\Models\AgentRun;
use App\Models\AgentUsage;
use App\Models\Approval;
use App\Models\ModelUsage;
use App\Models\Project;
use App\Models\ProjectEvent;
use App\Models\Task;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $agents = Agent::query()->with(['department', 'activeTask'])->orderBy('sort_order')->get();
        $totalEmployees = $agents->count();
        $onlineEmployees = $agents->where('is_online', true)->count();

        $activeProjects = Project::query()
            ->with(['creator', 'approvals' => fn ($q) => $q->where('status', 'pending')])
            ->whereNotIn('status', ['delivered', 'archived'])
            ->latest()
            ->get();

        $completedTasks = Task::query()->where('status', 'completed')->count();
        $failedTasks = Task::query()->where('status', 'failed')->count();
        $pendingApprovals = Approval::query()->with(['project', 'requestedByAgent'])->where('status', 'pending')->latest()->get();

        $tokensTotal = (int) ModelUsage::query()->sum('total_tokens');
        $estimatedCost = (float) ModelUsage::query()->sum('estimated_cost_usd');
        $totalRuns = AgentRun::query()->count();

        $recentEvents = ProjectEvent::query()
            ->with(['project', 'agent', 'user'])
            ->latest()
            ->limit(12)
            ->get();

        $statusBreakdown = [];
        foreach (AgentStatus::cases() as $status) {
            $statusBreakdown[$status->value] = [
                'label' => $status->label(),
                'variant' => $status->badgeVariant(),
                'count' => $agents->filter(fn (Agent $a): bool => $a->status === $status)->count(),
            ];
        }

        $dailyUsage = AgentUsage::query()
            ->with('agent')
            ->latest('usage_date')
            ->limit(10)
            ->get();

        return view('dashboard.index', compact(
            'agents',
            'totalEmployees',
            'onlineEmployees',
            'activeProjects',
            'completedTasks',
            'failedTasks',
            'pendingApprovals',
            'tokensTotal',
            'estimatedCost',
            'totalRuns',
            'recentEvents',
            'statusBreakdown',
            'dailyUsage',
        ));
    }
}
