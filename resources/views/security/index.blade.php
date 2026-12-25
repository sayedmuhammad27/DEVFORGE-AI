<x-layouts.app title="Security Center">
    <x-page-header
        title="Security Center"
        description="OWASP audits, dependency reviews, and vulnerability reports. Critical findings block release promotion."
    />

    @if ($blockedProjects->isNotEmpty())
        <div role="alert" class="mb-6 rounded-[10px] border border-[#7F1D1D] bg-[#2B0B0E] px-4 py-3 text-sm text-[#F87171]">
            Blocked projects with unresolved critical findings: {{ $blockedProjects->pluck('code')->join(', ') }}
        </div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <x-panel :accent="true" class="p-5">
            <h2 class="text-sm font-bold text-[#F4F4F5]">Record Security Report</h2>
            <div class="mt-3"><x-error-summary :errors="$errors" /></div>

            @if ($projects->isEmpty())
                <p class="mt-2 text-xs text-[#A1A1AA]">Create a project first before recording security scans.</p>
            @else
                <form method="POST" action="{{ route('security.store') }}" class="mt-3 space-y-2.5 text-xs">
                    @csrf
                    <div>
                        <label for="sec_project_id" class="block font-medium text-[#F4F4F5]">Project</label>
                        <select id="sec_project_id" name="project_id" class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-2 text-[#F4F4F5]">
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}">{{ $project->code }}: {{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="scan_type" class="block font-medium text-[#F4F4F5]">Scan type</label>
                        <input id="scan_type" name="scan_type" type="text" required placeholder="OWASP & Composer Audit" class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-[#F4F4F5]">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="critical_count" class="block font-medium text-[#F4F4F5]">Critical</label>
                            <input id="critical_count" name="critical_count" type="number" min="0" value="0" required class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-[#F4F4F5]">
                        </div>
                        <div>
                            <label for="high_count" class="block font-medium text-[#F4F4F5]">High</label>
                            <input id="high_count" name="high_count" type="number" min="0" value="0" required class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-[#F4F4F5]">
                        </div>
                        <div>
                            <label for="medium_count" class="block font-medium text-[#F4F4F5]">Medium</label>
                            <input id="medium_count" name="medium_count" type="number" min="0" value="0" required class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-[#F4F4F5]">
                        </div>
                        <div>
                            <label for="low_count" class="block font-medium text-[#F4F4F5]">Low</label>
                            <input id="low_count" name="low_count" type="number" min="0" value="0" required class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-[#F4F4F5]">
                        </div>
                    </div>
                    <div>
                        <label for="summary" class="block font-medium text-[#F4F4F5]">Summary</label>
                        <textarea id="summary" name="summary" rows="3" class="mt-1 block w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 py-2 text-[#F4F4F5]"></textarea>
                    </div>
                    <div>
                        <label for="remediation" class="block font-medium text-[#F4F4F5]">Remediation guidance</label>
                        <textarea id="remediation" name="remediation" rows="2" class="mt-1 block w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 py-2 text-[#F4F4F5]"></textarea>
                    </div>
                    <x-button type="submit" size="sm" class="w-full">Save Security Report</x-button>
                </form>
            @endif
        </x-panel>

        <div class="lg:col-span-2 min-w-0">
            @if ($reports->isEmpty())
                <x-empty-state title="No security audits recorded" description="Submit a real security scan report to track findings and release blocks." />
            @else
                <x-panel class="overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[580px] text-left text-xs">
                            <thead class="border-b border-[#272A34] bg-[#0D0E12] font-semibold text-[#A1A1AA]">
                                <tr>
                                    <th class="px-4 py-3">Scan</th>
                                    <th class="px-3 py-3">Project</th>
                                    <th class="px-3 py-3">Status</th>
                                    <th class="px-3 py-3">Findings (C/H/M/L)</th>
                                    <th class="px-4 py-3">Executed</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#272A34]">
                                @foreach ($reports as $report)
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-[#F4F4F5]">{{ $report->scan_type }}</td>
                                        <td class="px-3 py-3 font-mono text-[#A1A1AA]">{{ $report->project?->code }}</td>
                                        <td class="px-3 py-3"><x-status-badge :variant="$report->status === 'passed' ? 'working' : ($report->status === 'critical_blocked' ? 'error' : 'thinking')">{{ $report->status }}</x-status-badge></td>
                                        <td class="px-3 py-3 font-mono text-[#CBD5E1]">{{ $report->critical_count }} / {{ $report->high_count }} / {{ $report->medium_count }} / {{ $report->low_count }}</td>
                                        <td class="px-4 py-3 font-mono text-[11px] text-[#A1A1AA]">{{ $report->executed_at->diffForHumans() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </x-panel>
            @endif
        </div>
    </div>
</x-layouts.app>
