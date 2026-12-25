<x-layouts.app title="Executive Dashboard">
    <x-page-header
        title="Executive Dashboard"
        description="Live company operations, active projects, pending human approvals, and recorded AI usage."
    >
        <x-slot:actions>
            <x-button variant="secondary" :href="route('office.index')">Open Virtual Office</x-button>
            <x-button :href="route('projects.index')">Submit Project Brief</x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($pendingApprovals->isNotEmpty())
        <div role="region" aria-label="Pending approval alert" class="mb-6 flex flex-col gap-3 rounded-[10px] border border-[#78350F] bg-[#271705] p-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-[#FBBF24]">{{ $pendingApprovals->count() }} operation(s) waiting for Human Director approval</p>
                <p class="mt-0.5 text-xs text-[#FDE68A]">Level 2 and Level 3 operations remain paused until you record an explicit decision.</p>
            </div>
            <x-button variant="dark" size="sm" :href="route('approvals.index')">Review Approvals</x-button>
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2 min-w-0">
            <x-panel :accent="true" class="overflow-hidden">
                <div class="flex items-center justify-between border-b border-[#272A34] px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-[#F4F4F5]">Active Projects</h2>
                    <a href="{{ route('projects.index') }}" class="text-xs font-medium text-[#FB923C] hover:underline">View all</a>
                </div>
                @if ($activeProjects->isEmpty())
                    <div class="px-5 py-8 text-center">
                        <p class="text-sm font-medium text-[#F4F4F5]">No active projects yet</p>
                        <p class="mt-1 text-xs text-[#A1A1AA]">Submit a software development brief to send it to the CEO Agent.</p>
                        <div class="mt-4">
                            <x-button size="sm" :href="route('projects.index')">Submit First Brief</x-button>
                        </div>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[540px] text-left text-sm">
                            <thead class="border-b border-[#272A34] bg-[#0D0E12] text-xs font-semibold text-[#A1A1AA]">
                                <tr>
                                    <th class="px-5 py-2.5">Project</th>
                                    <th class="px-4 py-2.5">Phase</th>
                                    <th class="px-4 py-2.5">Status</th>
                                    <th class="px-4 py-2.5">Pending Gates</th>
                                    <th class="px-5 py-2.5 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#272A34]">
                                @foreach ($activeProjects as $project)
                                    <tr class="hover:bg-[#181A22]">
                                        <td class="px-5 py-3">
                                            <p class="font-medium text-[#F4F4F5]">{{ $project->name }}</p>
                                            <p class="font-mono text-[11px] text-[#A1A1AA]">{{ $project->code }}</p>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-[#CBD5E1]">{{ $project->phase }}. {{ $project->phaseLabel() }}</td>
                                        <td class="px-4 py-3">
                                            <x-status-badge :variant="$project->status === 'blocked' ? 'error' : 'accent'">{{ ucfirst($project->status) }}</x-status-badge>
                                        </td>
                                        <td class="px-4 py-3 text-xs text-[#CBD5E1]">{{ $project->approvals->count() }}</td>
                                        <td class="px-5 py-3 text-right">
                                            <a href="{{ route('projects.show', $project) }}" class="text-xs font-medium text-[#FB923C] hover:underline">Open</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-panel>

            <x-panel class="overflow-hidden">
                <div class="flex items-center justify-between border-b border-[#272A34] px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-[#F4F4F5]">Recent Company Events</h2>
                    <a href="{{ route('audit-logs.index') }}" class="text-xs font-medium text-[#FB923C] hover:underline">Audit logs</a>
                </div>
                @if ($recentEvents->isEmpty())
                    <div class="px-5 py-8 text-center">
                        <p class="text-sm font-medium text-[#F4F4F5]">No recorded events yet</p>
                        <p class="mt-1 text-xs text-[#A1A1AA]">Events appear here as projects, tasks, agent runs, and approvals occur.</p>
                    </div>
                @else
                    <ul class="divide-y divide-[#272A34]">
                        @foreach ($recentEvents as $event)
                            <li class="flex flex-col gap-1 px-5 py-3 sm:flex-row sm:items-center sm:justify-between">
                                <div class="min-w-0">
                                    <p class="text-sm text-[#F4F4F5]">{{ $event->title }}</p>
                                    <p class="text-xs text-[#A1A1AA]">
                                        {{ $event->agent?->name ?? $event->user?->name ?? 'System' }}
                                        @if ($event->project)
                                            / <span class="font-mono">{{ $event->project->code }}</span>
                                        @endif
                                    </p>
                                </div>
                                <time class="shrink-0 font-mono text-[11px] text-[#A1A1AA]">{{ $event->created_at->diffForHumans() }}</time>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        </div>

        <div class="space-y-6 min-w-0">
            <x-panel class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">Operational Summary</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex items-center justify-between border-b border-[#272A34] pb-2">
                        <dt class="text-[#A1A1AA]">Total AI Employees</dt>
                        <dd class="font-semibold text-[#F4F4F5]">{{ $totalEmployees }}</dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-[#272A34] pb-2">
                        <dt class="text-[#A1A1AA]">Online Employees</dt>
                        <dd class="font-semibold text-[#F4F4F5]">{{ $onlineEmployees }}</dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-[#272A34] pb-2">
                        <dt class="text-[#A1A1AA]">Active Projects</dt>
                        <dd class="font-semibold text-[#F4F4F5]">{{ $activeProjects->count() }}</dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-[#272A34] pb-2">
                        <dt class="text-[#A1A1AA]">Completed Tasks</dt>
                        <dd class="font-semibold text-[#4ADE80]">{{ $completedTasks }}</dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-[#272A34] pb-2">
                        <dt class="text-[#A1A1AA]">Failed Tasks</dt>
                        <dd class="font-semibold text-[#F87171]">{{ $failedTasks }}</dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-[#272A34] pb-2">
                        <dt class="text-[#A1A1AA]">Pending Approvals</dt>
                        <dd class="font-semibold text-[#FBBF24]">{{ $pendingApprovals->count() }}</dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-[#272A34] pb-2">
                        <dt class="text-[#A1A1AA]">Recorded Tokens</dt>
                        <dd class="font-mono text-xs font-semibold text-[#F4F4F5]">{{ number_format($tokensTotal) }}</dd>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-[#A1A1AA]">Estimated AI Cost</dt>
                        <dd class="font-mono text-xs font-semibold text-[#F4F4F5]">${{ number_format($estimatedCost, 4) }}</dd>
                    </div>
                </dl>
                <p class="mt-3 text-[11px] text-[#A1A1AA]">{{ $totalRuns }} agent run(s) recorded in database.</p>
            </x-panel>

            <x-panel class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">Workforce Status</h2>
                <ul class="mt-3 space-y-2">
                    @foreach ($statusBreakdown as $row)
                        <li class="flex items-center justify-between text-xs">
                            <x-status-badge :variant="$row['variant']" :dot="true">{{ $row['label'] }}</x-status-badge>
                            <span class="font-semibold text-[#F4F4F5]">{{ $row['count'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </x-panel>
        </div>
    </div>
</x-layouts.app>
