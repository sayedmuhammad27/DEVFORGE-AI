<x-layouts.app :title="$agent->name">
    <x-page-header :title="$agent->name" :description="$agent->code.' / '.$agent->role_title.' / '.$agent->department?->name.' Department'">
        <x-slot:actions>
            <x-status-badge :variant="$agent->status->badgeVariant()" :dot="true">{{ $agent->status->label() }}</x-status-badge>
            <x-button variant="secondary" :href="route('employees.index')">All Employees</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2 min-w-0">
            <x-panel :accent="true" class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">Role & Deliverables</h2>
                <p class="mt-2 text-sm text-[#CBD5E1]">{{ $agent->responsibilities }}</p>
                <p class="mt-3 text-xs text-[#A1A1AA]"><strong class="text-[#F4F4F5]">Deliverables:</strong> {{ $agent->deliverables }}</p>

                <div class="mt-4 border-t border-[#272A34] pt-4">
                    <h3 class="text-xs font-semibold text-[#A1A1AA]">System Instructions</h3>
                    <pre class="mt-1.5 overflow-x-auto rounded-lg border border-[#272A34] bg-[#09090B] p-3 font-mono text-xs text-[#CBD5E1] whitespace-pre-wrap">{{ $agent->system_prompt }}</pre>
                </div>
            </x-panel>

            <x-panel class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">Assigned Tools & Authorization Levels</h2>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[420px] text-left text-xs">
                        <thead class="border-b border-[#272A34] text-[#A1A1AA]">
                            <tr>
                                <th class="py-2 pr-3">Tool</th>
                                <th class="py-2 pr-3">Category</th>
                                <th class="py-2 pr-3">Level</th>
                                <th class="py-2">Sandbox</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#272A34]">
                            @foreach ($agent->permissions as $permission)
                                <tr>
                                    <td class="py-2.5 pr-3 font-medium text-[#F4F4F5]">{{ $permission->tool?->name }}</td>
                                    <td class="py-2.5 pr-3 text-[#A1A1AA]">{{ $permission->tool?->category }}</td>
                                    <td class="py-2.5 pr-3">
                                        <x-status-badge :variant="$permission->authorization_level === 3 ? 'error' : ($permission->authorization_level === 2 ? 'thinking' : 'idle')">Level {{ $permission->authorization_level }}</x-status-badge>
                                    </td>
                                    <td class="py-2.5 text-[#A1A1AA]">{{ $permission->tool?->requires_sandbox ? 'Required' : 'Control plane' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-panel>

            <x-panel class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">Execution Logs</h2>
                @if ($agent->runs->isEmpty())
                    <p class="mt-2 text-xs text-[#A1A1AA]">No execution runs recorded yet. Trigger a project evaluation to see live logs.</p>
                @else
                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full min-w-[480px] text-left text-xs">
                            <thead class="border-b border-[#272A34] text-[#A1A1AA]">
                                <tr>
                                    <th class="py-2 pr-3">Run</th>
                                    <th class="py-2 pr-3">Status</th>
                                    <th class="py-2 pr-3">Tokens</th>
                                    <th class="py-2 pr-3">Duration</th>
                                    <th class="py-2">Details</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#272A34]">
                                @foreach ($agent->runs as $run)
                                    <tr>
                                        <td class="py-2.5 pr-3 font-mono text-[#F4F4F5]">#{{ $run->id }}</td>
                                        <td class="py-2.5 pr-3">
                                            <x-status-badge :variant="$run->status === 'completed' ? 'working' : ($run->status === 'failed' ? 'error' : 'thinking')">{{ $run->status }}</x-status-badge>
                                        </td>
                                        <td class="py-2.5 pr-3 font-mono text-[#CBD5E1]">{{ number_format($run->tokens_used) }}</td>
                                        <td class="py-2.5 pr-3 font-mono text-[#CBD5E1]">{{ $run->duration_ms ? $run->duration_ms.' ms' : 'N/A' }}</td>
                                        <td class="py-2.5 text-[#A1A1AA]">{{ $run->error_message ?: mb_substr((string) $run->input_summary, 0, 80) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-panel>
        </div>

        <div class="space-y-6 min-w-0">
            <x-panel class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">Workspace & Status Control</h2>
                <dl class="mt-3 space-y-2 text-xs">
                    <div>
                        <dt class="text-[#A1A1AA]">Office Room</dt>
                        <dd class="font-medium text-[#F4F4F5]">{{ $agent->room_label }}</dd>
                    </div>
                    <div>
                        <dt class="text-[#A1A1AA]">Isolated Disk Path</dt>
                        <dd class="break-all font-mono text-[11px] text-[#CBD5E1]">{{ $agent->primaryWorkspace?->disk_path ?? 'Unassigned' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[#A1A1AA]">Active Task</dt>
                        <dd class="text-[#F4F4F5]">{{ $agent->activeTask ? $agent->activeTask->code.': '.$agent->activeTask->title : 'None' }}</dd>
                    </div>
                </dl>

                <form method="POST" action="{{ route('employees.status', $agent->slug) }}" class="mt-4 space-y-2 border-t border-[#272A34] pt-4">
                    @csrf
                    @method('PATCH')
                    <label for="agent-status" class="block text-xs font-medium text-[#F4F4F5]">Update runtime status</label>
                    <select id="agent-status" name="status" class="block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5]">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($agent->status === $status)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                    <x-button type="submit" variant="secondary" size="sm" class="w-full">Apply Status</x-button>
                </form>
            </x-panel>

            <x-panel class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">Model Assignment</h2>
                <form method="POST" action="{{ route('employees.model', $agent->slug) }}" class="mt-3 space-y-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="model_config_id" class="block text-xs font-medium text-[#F4F4F5]">Primary model</label>
                        <select id="model_config_id" name="model_config_id" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs text-[#F4F4F5]">
                            @foreach ($models as $m)
                                <option value="{{ $m->id }}" @selected($agent->model_config_id === $m->id)>{{ $m->name }} ({{ $m->provider?->name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="fallback_model_config_id" class="block text-xs font-medium text-[#F4F4F5]">Fallback model</label>
                        <select id="fallback_model_config_id" name="fallback_model_config_id" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs text-[#F4F4F5]">
                            <option value="">None</option>
                            @foreach ($models as $m)
                                <option value="{{ $m->id }}" @selected($agent->fallback_model_config_id === $m->id)>{{ $m->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-button type="submit" size="sm" class="w-full">Save Assignment</x-button>
                </form>
            </x-panel>

            <x-panel class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">Assigned Skills</h2>
                @if ($agent->skills->isEmpty())
                    <p class="mt-2 text-xs text-[#A1A1AA]">No specialized skills linked yet.</p>
                @else
                    <ul class="mt-2 space-y-2 text-xs">
                        @foreach ($agent->skills as $skill)
                            <li class="rounded-lg border border-[#272A34] bg-[#181A22] p-2.5">
                                <p class="font-semibold text-[#F4F4F5]">{{ $skill->name }}</p>
                                <p class="mt-0.5 text-[#A1A1AA]">{{ $skill->is_verified ? 'Verified locally' : 'Unverified' }}{{ $skill->is_mandatory ? ' / Mandatory' : '' }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        </div>
    </div>
</x-layouts.app>
