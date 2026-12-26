<?php

namespace App\Http\Controllers;

use App\Enums\AgentStatus;
use App\Models\Agent;
use App\Models\AgentMessage;
use App\Models\Approval;
use App\Models\Department;
use App\Models\DesignSketch;
use App\Models\OfficeMeeting;
use App\Models\Project;
use App\Models\SharedFacility;
use App\Models\Task;
use Illuminate\View\View;

class OfficePageController extends Controller
{
    public static function buildOfficeState(): array
    {
        $agents = Agent::query()
            ->with(['department', 'modelConfig.provider', 'activeTask', 'primaryWorkspace', 'permissions.tool'])
            ->orderBy('sort_order')
            ->get();

        $todayCounts = Task::query()
            ->selectRaw('assigned_agent_id, COUNT(*) as cnt')
            ->where('status', 'completed')
            ->whereDate('completed_at', now()->toDateString())
            ->groupBy('assigned_agent_id')
            ->pluck('cnt', 'assigned_agent_id');

        $departments = Department::query()->orderBy('sort_order')->get();
        $facilities = SharedFacility::query()->orderBy('sort_order')->get();

        $statusCounts = [];
        foreach (AgentStatus::cases() as $status) {
            $statusCounts[$status->value] = $agents->filter(
                fn (Agent $a): bool => ($a->status instanceof AgentStatus ? $a->status->value : (string) $a->status) === $status->value
            )->count();
        }

        $activeMeeting = OfficeMeeting::query()->where('status', 'active')->latest('started_at')->first();
        $latestSketch = DesignSketch::query()->with('project')->latest()->first();

        $projects = Project::query()
            ->whereNotIn('status', ['archived'])
            ->with(['pendingQuestionAgent'])
            ->withCount([
                'tasks',
                'tasks as completed_tasks_count' => fn ($q) => $q->where('status', 'completed'),
            ])
            ->latest('updated_at')
            ->limit(10)
            ->get();

        $pendingApprovals = Approval::query()
            ->with(['project'])
            ->where('status', 'pending')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest()
            ->get();

        $awaitingProjects = $projects->where('awaiting_director_input', true)->values();

        $recentHandoffs = AgentMessage::query()
            ->with(['senderAgent', 'recipientAgent', 'project'])
            ->whereNotNull('sender_agent_id')
            ->whereNotNull('recipient_agent_id')
            ->latest('id')
            ->limit(8)
            ->get()
            ->map(fn (AgentMessage $m): array => [
                'id' => $m->id,
                'from_slug' => $m->senderAgent?->slug,
                'to_slug' => $m->recipientAgent?->slug,
                'event_type' => $m->event_type,
                'project_code' => $m->project?->code,
                'created_at' => $m->created_at?->toIso8601String(),
            ])
            ->filter(fn (array $h): bool => $h['from_slug'] && $h['to_slug'] && $h['from_slug'] !== $h['to_slug'])
            ->values();

        $userName = auth()->check() ? (trim(strtok((string) auth()->user()->name, ' ') ?: auth()->user()->name)) : 'Director';

        return [
            'state' => [
                'timestamp' => now()->toIso8601String(),
                'director_first_name' => $userName,
                'agents' => $agents->map(function (Agent $a) use ($todayCounts): array {
                    $payload = $a->toOfficePayload();
                    $payload['today_completed'] = (int) ($todayCounts[$a->id] ?? 0);

                    return $payload;
                })->values(),
                'departments' => $departments->map(fn (Department $d): array => [
                    'id' => $d->id,
                    'code' => $d->code,
                    'slug' => $d->slug,
                    'name' => $d->name,
                    'zone_key' => $d->zone_key,
                    'accent_hex' => $d->accent_hex,
                ])->values(),
                'facilities' => $facilities->map(fn (SharedFacility $f): array => $f->toOfficePayload())->values(),
                'projects' => $projects->map(fn (Project $p): array => [
                    'id' => $p->id,
                    'code' => $p->code,
                    'name' => mb_substr(trim(strtok($p->name, "\n") ?: $p->name), 0, 48),
                    'phase' => $p->phase,
                    'phase_label' => $p->phaseLabel(),
                    'status' => $p->status,
                    'auto_mode' => (bool) $p->auto_mode,
                    'awaiting_director_input' => (bool) $p->awaiting_director_input,
                    'pending_question' => $p->pending_question ? mb_substr($p->pending_question, 0, 140) : null,
                    'pending_agent_name' => $p->pendingQuestionAgent?->name,
                    'completed_tasks' => (int) $p->completed_tasks_count,
                    'total_tasks' => (int) $p->tasks_count,
                    'url' => route('projects.show', $p),
                ])->values(),
                'recent_handoffs' => $recentHandoffs,
                'notices' => [
                    'approvals_count' => $pendingApprovals->count(),
                    'awaiting_count' => $awaitingProjects->count(),
                    'total' => $pendingApprovals->count() + $awaitingProjects->count(),
                    'latest_approval' => $pendingApprovals->first() ? [
                        'id' => $pendingApprovals->first()->id,
                        'title' => $pendingApprovals->first()->title,
                        'level' => $pendingApprovals->first()->authorization_level,
                    ] : null,
                    'latest_question' => $awaitingProjects->first() ? [
                        'code' => $awaitingProjects->first()->code,
                        'question' => mb_substr((string) $awaitingProjects->first()->pending_question, 0, 120),
                        'url' => route('projects.show', $awaitingProjects->first()),
                    ] : null,
                ],
                'active_meeting' => $activeMeeting ? [
                    'id' => $activeMeeting->id,
                    'title' => $activeMeeting->title,
                    'topic' => $activeMeeting->topic,
                    'participant_slugs' => $activeMeeting->participant_slugs,
                    'started_at' => $activeMeeting->started_at?->toIso8601String(),
                ] : null,
                'latest_design_sketch' => $latestSketch?->toBoardPayload(),
                'status_counts' => $statusCounts,
                'pending_approvals' => $pendingApprovals->count(),
                'active_projects' => $projects->whereNotIn('status', ['delivered', 'archived'])->count(),
            ],
            'agents' => $agents,
            'departments' => $departments,
            'facilities' => $facilities,
            'statusCounts' => $statusCounts,
            'activeMeeting' => $activeMeeting,
        ];
    }

    public function index(): View
    {
        $bundle = self::buildOfficeState();

        return view('office.index', [
            'initialOfficeState' => $bundle['state'],
            'departments' => $bundle['departments'],
            'agents' => $bundle['agents'],
            'facilities' => $bundle['facilities'],
            'statusCounts' => $bundle['statusCounts'],
            'activeMeeting' => $bundle['activeMeeting'],
        ]);
    }
}
