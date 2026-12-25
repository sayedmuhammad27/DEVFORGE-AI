<x-layouts.app title="Deployment Center & Server Room">
    <x-page-header
        title="Deployment Center & Server Room"
        description="Manage project environments and authorized releases. Production deployments always require Level 3 Human Director approval."
    />

    @if ($environments->isEmpty())
        <x-empty-state title="No environments provisioned yet" description="Submit a project brief to create local, staging, and production environment definitions." />
    @else
        <div class="mb-8 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($environments as $env)
                <x-panel :accent="$env->name === 'production'" class="p-5">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <p class="font-mono text-[11px] text-[#A1A1AA]">{{ $env->project?->code }}</p>
                            <h2 class="text-sm font-bold text-[#F4F4F5]">{{ ucfirst($env->name) }}</h2>
                        </div>
                        <x-status-badge :variant="$env->name === 'production' ? 'error' : ($env->name === 'staging' ? 'thinking' : 'idle')">{{ $env->status }}</x-status-badge>
                    </div>
                    <p class="mt-2 text-xs text-[#A1A1AA]">Driver: <span class="font-mono text-[#CBD5E1]">{{ $env->driver }}</span> / {{ $env->cpu_limit }} CPU / {{ $env->memory_limit_mb }} MB RAM</p>

                    @if (in_array($env->name, ['staging', 'production'], true))
                        <div class="mt-4 space-y-2 border-t border-[#272A34] pt-3">
                            <form method="POST" action="{{ route('deployments.request-approval', [$env->project, $env]) }}">
                                @csrf
                                <x-button type="submit" variant="secondary" size="sm" class="w-full">Request Approval</x-button>
                            </form>
                            <form method="POST" action="{{ route('deployments.deploy', [$env->project, $env]) }}" class="flex gap-1.5">
                                @csrf
                                <input name="git_ref" type="text" value="main" aria-label="Git ref for {{ $env->project?->code }} {{ $env->name }}" class="min-h-[38px] min-w-0 flex-1 rounded-lg border border-[#343846] bg-[#181A22] px-2.5 font-mono text-xs text-[#F4F4F5]">
                                <x-button type="submit" variant="dark" size="sm">Authorize</x-button>
                            </form>
                        </div>
                    @endif
                </x-panel>
            @endforeach
        </div>
    @endif

    <x-panel class="overflow-hidden">
        <div class="border-b border-[#272A34] px-5 py-3.5">
            <h2 class="text-sm font-bold text-[#F4F4F5]">Deployment Logs</h2>
        </div>
        @if ($logs->isEmpty())
            <p class="p-5 text-xs text-[#A1A1AA]">No deployment actions recorded yet.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[600px] text-left text-xs">
                    <thead class="border-b border-[#272A34] bg-[#0D0E12] font-semibold text-[#A1A1AA]">
                        <tr>
                            <th class="px-4 py-2.5">Project</th>
                            <th class="px-3 py-2.5">Environment</th>
                            <th class="px-3 py-2.5">Ref</th>
                            <th class="px-3 py-2.5">Approval</th>
                            <th class="px-4 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#272A34]">
                        @foreach ($logs as $log)
                            <tr>
                                <td class="px-4 py-2.5 font-mono text-[#F4F4F5]">{{ $log->project?->code }}</td>
                                <td class="px-3 py-2.5 text-[#CBD5E1]">{{ $log->environment?->name }}</td>
                                <td class="px-3 py-2.5 font-mono text-[#CBD5E1]">{{ $log->git_ref }}</td>
                                <td class="px-3 py-2.5 font-mono text-[#A1A1AA]">#{{ $log->approval_id ?? 'N/A' }}</td>
                                <td class="px-4 py-2.5"><x-status-badge variant="working">{{ $log->status }}</x-status-badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-panel>
</x-layouts.app>
