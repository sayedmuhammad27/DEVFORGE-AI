<x-layouts.app title="AI Model Registry">
    <x-page-header
        title="AI Model Registry"
        description="Configure local Ollama and cloud providers independently for each AI employee. API keys are encrypted at rest and never returned to the browser."
    />

    <div class="mb-8 grid gap-4 md:grid-cols-2">
        @foreach ($providers as $provider)
            <x-panel class="p-5">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-[#F4F4F5]">{{ $provider->name }}</h2>
                        <p class="font-mono text-[11px] text-[#A1A1AA]">driver: {{ $provider->driver }} / {{ $provider->model_configs_count }} model(s)</p>
                    </div>
                    <x-status-badge :variant="$provider->status === 'active' ? 'working' : ($provider->status === 'disabled' ? 'error' : 'thinking')">{{ $provider->status }}</x-status-badge>
                </div>
                <p class="mt-2 text-xs text-[#A1A1AA]">Credential: <strong class="text-[#F4F4F5]">{{ $provider->credentialStatusLabel() }}</strong></p>

                <form method="POST" action="{{ route('models.providers.update', $provider) }}" class="mt-4 space-y-2.5 border-t border-[#272A34] pt-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="base_url_{{ $provider->id }}" class="block text-xs font-medium text-[#F4F4F5]">Base URL</label>
                        <input id="base_url_{{ $provider->id }}" name="base_url" type="url" value="{{ $provider->base_url }}" placeholder="https://api.example.com/v1" class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 font-mono text-xs text-[#F4F4F5] placeholder:text-[#71717A]">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="api_key_{{ $provider->id }}" class="block text-xs font-medium text-[#F4F4F5]">API key (write-only)</label>
                            <input id="api_key_{{ $provider->id }}" name="api_key" type="password" autocomplete="new-password" placeholder="Leave blank to keep" class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs text-[#F4F4F5] placeholder:text-[#71717A]">
                        </div>
                        <div>
                            <label for="status_{{ $provider->id }}" class="block text-xs font-medium text-[#F4F4F5]">Status</label>
                            <select id="status_{{ $provider->id }}" name="status" class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-2 text-xs text-[#F4F4F5]">
                                <option value="unconfigured" @selected($provider->status === 'unconfigured')>unconfigured</option>
                                <option value="active" @selected($provider->status === 'active')>active</option>
                                <option value="disabled" @selected($provider->status === 'disabled')>disabled</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <label for="clear_key_{{ $provider->id }}" class="flex items-center gap-1.5 text-xs text-[#A1A1AA]">
                            <input id="clear_key_{{ $provider->id }}" name="clear_key" type="checkbox" value="1" class="h-3.5 w-3.5 accent-[#F87171]">
                            <span>Clear stored key</span>
                        </label>
                        <x-button type="submit" variant="secondary" size="sm">Update Provider</x-button>
                    </div>
                </form>
            </x-panel>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-panel :accent="true" class="p-5">
            <h2 class="text-sm font-bold text-[#F4F4F5]">Register Model Config</h2>
            <div class="mt-3"><x-error-summary :errors="$errors" /></div>
            <form method="POST" action="{{ route('models.store') }}" class="mt-3 space-y-2.5 text-xs">
                @csrf
                <div>
                    <label for="provider_id" class="block font-medium text-[#F4F4F5]">Provider</label>
                    <select id="provider_id" name="provider_id" class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-2 text-[#F4F4F5]">
                        @foreach ($providers as $p)
                            <option value="{{ $p->id }}">{{ $p->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="model_display_name" class="block font-medium text-[#F4F4F5]">Display Name</label>
                    <input id="model_display_name" name="name" type="text" required placeholder="Local Coder 3B" class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-[#F4F4F5] placeholder:text-[#71717A]">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="model_slug" class="block font-medium text-[#F4F4F5]">Slug</label>
                        <input id="model_slug" name="slug" type="text" required placeholder="local-coder-3b" class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 font-mono text-[#F4F4F5]">
                    </div>
                    <div>
                        <label for="model_name" class="block font-medium text-[#F4F4F5]">Model ID</label>
                        <input id="model_name" name="model_name" type="text" required placeholder="qwen2.5-coder:3b" class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 font-mono text-[#F4F4F5]">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="context_window" class="block font-medium text-[#F4F4F5]">Context window</label>
                        <input id="context_window" name="context_window" type="number" value="32768" required class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-[#F4F4F5]">
                    </div>
                    <div>
                        <label for="max_tokens" class="block font-medium text-[#F4F4F5]">Max tokens</label>
                        <input id="max_tokens" name="max_tokens" type="number" value="4096" required class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-[#F4F4F5]">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="input_cost_per_1k" class="block font-medium text-[#F4F4F5]">Input $/1K</label>
                        <input id="input_cost_per_1k" name="input_cost_per_1k" type="number" step="0.000001" value="0" required class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-[#F4F4F5]">
                    </div>
                    <div>
                        <label for="output_cost_per_1k" class="block font-medium text-[#F4F4F5]">Output $/1K</label>
                        <input id="output_cost_per_1k" name="output_cost_per_1k" type="number" step="0.000001" value="0" required class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-[#F4F4F5]">
                    </div>
                </div>
                <x-button type="submit" size="sm" class="w-full">Save Model Config</x-button>
            </form>
        </x-panel>

        <x-panel class="overflow-hidden lg:col-span-2">
            <div class="border-b border-[#272A34] px-5 py-3.5">
                <h2 class="text-sm font-bold text-[#F4F4F5]">Per-Employee Model Assignments</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[540px] text-left text-xs">
                    <thead class="border-b border-[#272A34] bg-[#0D0E12] text-[#A1A1AA]">
                        <tr>
                            <th class="px-4 py-2.5">Employee</th>
                            <th class="px-3 py-2.5">Primary Model</th>
                            <th class="px-3 py-2.5">Fallback</th>
                            <th class="px-4 py-2.5 text-right">Configure</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#272A34]">
                        @foreach ($agents as $agent)
                            <tr>
                                <td class="px-4 py-2.5 font-medium text-[#F4F4F5]">{{ $agent->name }}</td>
                                <td class="px-3 py-2.5 font-mono text-[11px] text-[#FB923C]">{{ $agent->modelConfig?->model_name ?? 'None' }} ({{ $agent->modelConfig?->provider?->name }})</td>
                                <td class="px-3 py-2.5 font-mono text-[11px] text-[#A1A1AA]">{{ $agent->fallbackModelConfig?->model_name ?? 'None' }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    <a href="{{ route('employees.show', $agent->slug) }}" class="font-medium text-[#FFFFFF] hover:text-[#FB923C] hover:underline">Change</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-panel>
    </div>
</x-layouts.app>
