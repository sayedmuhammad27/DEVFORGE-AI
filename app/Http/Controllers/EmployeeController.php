<?php

namespace App\Http\Controllers;

use App\Enums\AgentStatus;
use App\Models\Agent;
use App\Models\Department;
use App\Models\ModelConfig;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(): View
    {
        $departments = Department::query()
            ->with(['agents.modelConfig.provider', 'agents.activeTask', 'agents.primaryWorkspace', 'agents.skills'])
            ->orderBy('sort_order')
            ->get();

        return view('employees.index', compact('departments'));
    }

    public function show(Agent $agent): View
    {
        $agent->load([
            'department',
            'modelConfig.provider',
            'fallbackModelConfig.provider',
            'activeTask.project',
            'primaryWorkspace',
            'skills',
            'permissions.tool',
            'runs' => fn ($q) => $q->latest()->limit(15),
            'sentMessages' => fn ($q) => $q->with('recipientAgent')->latest()->limit(10),
            'receivedMessages' => fn ($q) => $q->with(['senderAgent', 'senderUser'])->latest()->limit(10),
            'usages' => fn ($q) => $q->latest('usage_date')->limit(14),
        ]);

        $models = ModelConfig::query()->with('provider')->orderBy('name')->get();
        $statuses = AgentStatus::cases();

        return view('employees.show', compact('agent', 'models', 'statuses'));
    }

    public function updateStatus(Request $request, Agent $agent, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(AgentStatus::values())],
        ]);

        $status = AgentStatus::from($data['status']);
        $previous = $agent->status instanceof AgentStatus ? $agent->status->value : (string) $agent->status;

        $agent->forceFill([
            'status' => $status,
            'is_online' => $status->isOnline(),
            'last_heartbeat_at' => $status->isOnline() ? now() : $agent->last_heartbeat_at,
        ])->save();

        $audit->recordUserAction(
            $request->user(),
            'agent.status_updated',
            'agent',
            $agent->id,
            'info',
            ['from' => $previous, 'to' => $status->value]
        );

        return back()->with('status', "{$agent->name} status updated to {$status->label()}.");
    }

    public function assignModel(Request $request, Agent $agent, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'model_config_id' => ['required', 'exists:model_configs,id'],
            'fallback_model_config_id' => ['nullable', 'exists:model_configs,id'],
        ]);

        $agent->forceFill([
            'model_config_id' => $data['model_config_id'],
            'fallback_model_config_id' => $data['fallback_model_config_id'] ?: null,
        ])->save();

        $audit->recordUserAction(
            $request->user(),
            'agent.model_assigned',
            'agent',
            $agent->id,
            'warning',
            $data
        );

        return back()->with('status', "Updated model assignment for {$agent->name}.");
    }
}
