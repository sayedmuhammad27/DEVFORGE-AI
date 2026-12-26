<?php

namespace App\Http\Controllers;

use App\Models\Approval;
use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\DeploymentLog;
use App\Models\Project;
use App\Models\ProjectEnvironment;
use App\Services\ApprovalEngine;
use App\Services\AuditService;
use App\Services\DeploymentService;
use App\Services\TelegramService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class OperationsController extends Controller
{
    public function approvals(): View
    {
        $pending = Approval::query()
            ->with(['project', 'task', 'requestedByAgent', 'environment', 'logs'])
            ->where('status', 'pending')
            ->latest()
            ->get();

        $history = Approval::query()
            ->with(['project', 'requestedByAgent', 'decidedByUser', 'environment'])
            ->where('status', '!=', 'pending')
            ->latest('decided_at')
            ->limit(40)
            ->get();

        return view('approvals.index', compact('pending', 'history'));
    }

    public function decideApproval(Request $request, Approval $approval, ApprovalEngine $engine): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'decision_note' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        try {
            $engine->decide($approval, $request->user(), $data['decision'], $data['decision_note']);

            return back()->with('status', "Approval #{$approval->id} marked {$data['decision']}.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function deployments(): View
    {
        $environments = ProjectEnvironment::query()->with(['project', 'deploymentLogs'])->orderBy('project_id')->get();
        $logs = DeploymentLog::query()->with(['project', 'environment', 'approval', 'authorizedByUser', 'triggeredByAgent'])->latest()->limit(40)->get();
        $projects = Project::query()->with('environments')->latest()->get();

        return view('deployments.index', compact('environments', 'logs', 'projects'));
    }

    public function requestDeploymentApproval(Project $project, ProjectEnvironment $environment, DeploymentService $deployments): RedirectResponse
    {
        $approval = $deployments->requestEnvironmentApproval($project, $environment);

        return back()->with('status', "Approval request #{$approval->id} (Level {$approval->authorization_level}) created in Security Gate.");
    }

    public function authorizeDeployment(Request $request, Project $project, ProjectEnvironment $environment, DeploymentService $deployments): RedirectResponse
    {
        $data = $request->validate([
            'git_ref' => ['required', 'string', 'max:120'],
        ]);

        try {
            $log = $deployments->deploy($project, $environment, $request->user(), $data['git_ref']);

            return back()->with('status', "Deployment #{$log->id} authorized for {$environment->name}.");
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function auditLogs(Request $request): View
    {
        $query = AuditLog::query()->with(['user', 'agent', 'project'])->latest('created_at');

        if ($severity = $request->string('severity')->toString()) {
            $query->where('severity', $severity);
        }
        if ($actor = $request->string('actor_type')->toString()) {
            $query->where('actor_type', $actor);
        }

        $logs = $query->paginate(40)->withQueryString();

        return view('audit-logs.index', compact('logs'));
    }

    public function settings(): View
    {
        $settings = CompanySetting::query()->orderBy('group')->orderBy('setting_key')->get();
        $telegramTokenSet = CompanySetting::hasSecret('telegram_bot_token');
        $telegramSecretSet = CompanySetting::hasSecret('telegram_webhook_secret');
        $workflowSecretSet = CompanySetting::hasSecret('workflow_tick_secret');
        $githubTokenSet = CompanySetting::hasSecret('github_token');

        return view('settings.index', compact('settings', 'telegramTokenSet', 'telegramSecretSet', 'workflowSecretSet', 'githubTokenSet'));
    }

    public function updateSettings(Request $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:120'],
            'max_agent_hops' => ['required', 'integer', 'between:1,30'],
            'max_daily_budget_usd' => ['required', 'numeric', 'min:1'],
            'approval_ttl_hours' => ['required', 'integer', 'between:1,168'],
            'docker_network_policy' => ['required', 'in:none,restricted,allowlist'],
            'telegram_allowed_user_ids' => ['nullable', 'string', 'max:500'],
            'telegram_bot_token' => ['nullable', 'string', 'max:255'],
            'telegram_webhook_secret' => ['nullable', 'string', 'max:255'],
            'workflow_tick_secret' => ['nullable', 'string', 'max:255'],
            'github_owner' => ['nullable', 'string', 'max:100'],
            'github_visibility' => ['nullable', 'in:private,public'],
            'github_token' => ['nullable', 'string', 'max:255'],
            'figcraft_mcp_url' => ['nullable', 'url', 'max:255'],
            'figcraft_cli_path' => ['nullable', 'string', 'max:255'],
        ]);

        CompanySetting::setValue('company_name', $data['company_name'], 'general', 'string');
        CompanySetting::setValue('max_agent_hops', $data['max_agent_hops'], 'orchestration', 'integer');
        CompanySetting::setValue('max_daily_budget_usd', $data['max_daily_budget_usd'], 'billing', 'float');
        CompanySetting::setValue('approval_ttl_hours', $data['approval_ttl_hours'], 'security', 'integer');
        CompanySetting::setValue('docker_network_policy', $data['docker_network_policy'], 'infrastructure', 'string');
        CompanySetting::setValue('require_approval_for_prod', $request->boolean('require_approval_for_prod'), 'security', 'boolean');
        CompanySetting::setValue('block_release_on_critical', $request->boolean('block_release_on_critical'), 'quality', 'boolean');
        CompanySetting::setValue('telegram_allowed_user_ids', trim((string) ($data['telegram_allowed_user_ids'] ?? '')), 'integrations', 'string');
        CompanySetting::setValue('telegram_auto_dispatch_llm', $request->boolean('telegram_auto_dispatch_llm'), 'integrations', 'boolean');
        CompanySetting::setValue('enable_agent_web_browser', $request->boolean('enable_agent_web_browser'), 'orchestration', 'boolean');
        CompanySetting::setValue('github_owner', trim((string) ($data['github_owner'] ?? '')), 'integrations', 'string');
        CompanySetting::setValue('github_visibility', ($data['github_visibility'] ?? 'private') === 'public' ? 'public' : 'private', 'integrations', 'string');
        CompanySetting::setValue('github_auto_push', $request->boolean('github_auto_push'), 'integrations', 'boolean');
        CompanySetting::setValue('github_enable_pages', $request->boolean('github_enable_pages'), 'integrations', 'boolean');
        CompanySetting::setValue('figcraft_mcp_url', trim((string) ($data['figcraft_mcp_url'] ?? '')), 'integrations', 'string');
        CompanySetting::setValue('figcraft_cli_path', trim((string) ($data['figcraft_cli_path'] ?? '')), 'integrations', 'string');

        if (filled($data['telegram_bot_token'] ?? null)) {
            CompanySetting::setSecret('telegram_bot_token', trim((string) $data['telegram_bot_token']), 'integrations', 'Encrypted Telegram Bot API token.');
        }
        if (filled($data['telegram_webhook_secret'] ?? null)) {
            CompanySetting::setSecret('telegram_webhook_secret', trim((string) $data['telegram_webhook_secret']), 'integrations', 'Encrypted webhook secret header.');
        }
        if (filled($data['workflow_tick_secret'] ?? null)) {
            CompanySetting::setSecret('workflow_tick_secret', trim((string) $data['workflow_tick_secret']), 'integrations', 'Encrypted secret header for POST /api/workflow/tick.');
        }
        if (filled($data['github_token'] ?? null)) {
            CompanySetting::setSecret('github_token', trim((string) $data['github_token']), 'integrations', 'Encrypted GitHub Personal Access Token for repo creation and push.');
        }

        $safeAudit = $data;
        unset($safeAudit['telegram_bot_token'], $safeAudit['telegram_webhook_secret'], $safeAudit['workflow_tick_secret'], $safeAudit['github_token']);
        $audit->recordUserAction($request->user(), 'settings.updated', 'company_setting', null, 'high', $safeAudit);

        return back()->with('status', 'Company settings updated.');
    }

    public function registerTelegramWebhook(Request $request, TelegramService $telegram): RedirectResponse
    {
        $data = $request->validate([
            'webhook_url' => ['required', 'url', 'starts_with:https://'],
        ]);

        $res = $telegram->registerWebhook($data['webhook_url']);

        return $res['ok']
            ? back()->with('status', 'Telegram webhook registered.')
            : back()->with('error', 'Telegram webhook registration failed: '.($res['error'] ?? $res['description'] ?? 'Unknown error'));
    }
}
