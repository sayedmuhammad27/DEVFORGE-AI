<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\ModelConfig;
use App\Models\ModelProvider;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModelRegistryController extends Controller
{
    public function index(): View
    {
        $providers = ModelProvider::query()->withCount('modelConfigs')->orderBy('name')->get();
        $models = ModelConfig::query()->with(['provider', 'fallbackModel', 'agents'])->orderBy('name')->get();
        $agents = Agent::query()->with(['department', 'modelConfig.provider', 'fallbackModelConfig'])->orderBy('sort_order')->get();

        return view('models.index', compact('providers', 'models', 'agents'));
    }

    public function updateProvider(Request $request, ModelProvider $provider, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'base_url' => ['nullable', 'url', 'max:255'],
            'api_key' => ['nullable', 'string', 'max:512'],
            'clear_key' => ['nullable', 'boolean'],
            'rate_limit_rpm' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'status' => ['required', 'in:active,unconfigured,disabled'],
        ]);

        $updates = [
            'base_url' => array_key_exists('base_url', $data) ? ($data['base_url'] ?: null) : $provider->base_url,
            'rate_limit_rpm' => array_key_exists('rate_limit_rpm', $data) ? ($data['rate_limit_rpm'] ?: null) : $provider->rate_limit_rpm,
            'status' => $data['status'],
        ];

        // Write-only API key update; never return raw secret values to the client.
        if (! empty($data['clear_key'])) {
            $updates['encrypted_api_key'] = null;
            $updates['status'] = $provider->is_local ? $data['status'] : 'unconfigured';
        } elseif (filled($data['api_key'] ?? null)) {
            $updates['encrypted_api_key'] = trim($data['api_key']);
            $updates['status'] = 'active';
        }

        $provider->forceFill($updates)->save();

        $audit->recordUserAction(
            $request->user(),
            'model_provider.updated',
            'model_provider',
            $provider->id,
            'high',
            [
                'provider' => $provider->slug,
                'status' => $provider->status,
                'key_changed' => filled($data['api_key'] ?? null) || ! empty($data['clear_key']),
            ]
        );

        return back()->with('status', "Updated provider settings for {$provider->name}.");
    }

    public function storeModel(Request $request, AuditService $audit): RedirectResponse
    {
        $data = $request->validate([
            'provider_id' => ['required', 'exists:model_providers,id'],
            'name' => ['required', 'string', 'max:120'],
            'model_name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'alpha_dash', 'max:80', 'unique:model_configs,slug'],
            'context_window' => ['required', 'integer', 'min:1024', 'max:4000000'],
            'temperature' => ['nullable', 'numeric', 'between:0,2'],
            'max_tokens' => ['required', 'integer', 'min:128', 'max:200000'],
            'input_cost_per_1k' => ['required', 'numeric', 'min:0'],
            'output_cost_per_1k' => ['required', 'numeric', 'min:0'],
            'monthly_budget_usd' => ['nullable', 'numeric', 'min:0'],
            'fallback_model_config_id' => ['nullable', 'exists:model_configs,id'],
        ]);

        $model = ModelConfig::query()->create([...$data, 'status' => 'active']);

        $audit->recordUserAction($request->user(), 'model_config.created', 'model_config', $model->id, 'info', ['slug' => $model->slug, 'model' => $model->model_name]);

        return back()->with('status', "Registered model {$model->name}.");
    }
}
