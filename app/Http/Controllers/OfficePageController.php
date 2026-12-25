<?php

namespace App\Http\Controllers;

use App\Enums\AgentStatus;
use App\Models\Agent;
use App\Models\Approval;
use App\Models\Department;
use App\Models\DesignSketch;
use App\Models\OfficeMeeting;
use App\Models\Project;
use App\Models\SharedFacility;
use Illuminate\View\View;

class OfficePageController extends Controller
{
    public static function buildOfficeState(): array
    {
        $agents = Agent::query()
            ->with(['department', 'modelConfig.provider', 'activeTask', 'primaryWorkspace', 'permissions.tool'])
            ->orderBy('sort_order')
            ->get();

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

        return [
            'state' => [
                'timestamp' => now()->toIso8601String(),
                'agents' => $agents->map(fn (Agent $a): array => $a->toOfficePayload())->values(),
                'departments' => $departments->map(fn (Department $d): array => [
                    'id' => $d->id,
                    'code' => $d->code,
                    'slug' => $d->slug,
                    'name' => $d->name,
                    'zone_key' => $d->zone_key,
                    'accent_hex' => $d->accent_hex,
                ])->values(),
                'facilities' => $facilities->map(fn (SharedFacility $f): array => $f->toOfficePayload())->values(),
                'active_meeting' => $activeMeeting ? [
                    'id' => $activeMeeting->id,
                    'title' => $activeMeeting->title,
                    'topic' => $activeMeeting->topic,
                    'participant_slugs' => $activeMeeting->participant_slugs,
                    'started_at' => $activeMeeting->started_at?->toIso8601String(),
                ] : null,
                'latest_design_sketch' => $latestSketch?->toBoardPayload(),
                'status_counts' => $statusCounts,
                'pending_approvals' => Approval::query()->where('status', 'pending')->count(),
                'active_projects' => Project::query()->whereNotIn('status', ['delivered', 'archived'])->count(),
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
