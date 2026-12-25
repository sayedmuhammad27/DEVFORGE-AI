<x-layouts.app title="Testing Center">
    <x-page-header
        title="Testing Center"
        description="Automated test reports from QA Engineer runs. Failed or critical results automatically file bug tasks."
    />

    <div class="grid gap-6 lg:grid-cols-3">
        <x-panel :accent="true" class="p-5">
            <h2 class="text-sm font-bold text-[#F4F4F5]">Record Test Suite Report</h2>
            <div class="mt-3"><x-error-summary :errors="$errors" /></div>

            @if ($projects->isEmpty())
                <p class="mt-2 text-xs text-[#A1A1AA]">Create a project first before recording QA reports.</p>
            @else
                <form method="POST" action="{{ route('testing.store') }}" class="mt-3 space-y-2.5 text-xs">
                    @csrf
                    <div>
                        <label for="project_id" class="block font-medium text-[#F4F4F5]">Project</label>
                        <select id="project_id" name="project_id" class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-2 text-[#F4F4F5]">
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}">{{ $project->code }}: {{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="suite_name" class="block font-medium text-[#F4F4F5]">Suite name</label>
                        <input id="suite_name" name="suite_name" type="text" required placeholder="Feature Suite" class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-[#F4F4F5]">
                    </div>
                    <div>
                        <label for="command_run" class="block font-medium text-[#F4F4F5]">Command executed</label>
                        <input id="command_run" name="command_run" type="text" placeholder="php artisan test" class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 font-mono text-[#F4F4F5]">
                    </div>
                    <div>
                        <label for="status" class="block font-medium text-[#F4F4F5]">Status</label>
                        <select id="status" name="status" class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-2 text-[#F4F4F5]">
                            <option value="passed">passed</option>
                            <option value="failed">failed</option>
                            <option value="error">error</option>
                            <option value="skipped">skipped</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="passed_count" class="block font-medium text-[#F4F4F5]">Passed</label>
                            <input id="passed_count" name="passed_count" type="number" min="0" value="0" required class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-[#F4F4F5]">
                        </div>
                        <div>
                            <label for="failed_count" class="block font-medium text-[#F4F4F5]">Failed</label>
                            <input id="failed_count" name="failed_count" type="number" min="0" value="0" required class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-[#F4F4F5]">
                        </div>
                        <div>
                            <label for="skipped_count" class="block font-medium text-[#F4F4F5]">Skipped</label>
                            <input id="skipped_count" name="skipped_count" type="number" min="0" value="0" required class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-[#F4F4F5]">
                        </div>
                        <div>
                            <label for="critical_failures" class="block font-medium text-[#F4F4F5]">Critical failures</label>
                            <input id="critical_failures" name="critical_failures" type="number" min="0" value="0" required class="mt-1 block min-h-[38px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-[#F4F4F5]">
                        </div>
                    </div>
                    <div>
                        <label for="output_excerpt" class="block font-medium text-[#F4F4F5]">Output excerpt</label>
                        <textarea id="output_excerpt" name="output_excerpt" rows="3" class="mt-1 block w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 py-2 font-mono text-[#F4F4F5]"></textarea>
                    </div>
                    <x-button type="submit" size="sm" class="w-full">Save QA Report</x-button>
                </form>
            @endif
        </x-panel>

        <div class="lg:col-span-2 min-w-0">
            @if ($reports->isEmpty())
                <x-empty-state title="No test reports recorded" description="Record a real automated test run to populate the quality gate history." />
            @else
                <x-panel class="overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[580px] text-left text-xs">
                            <thead class="border-b border-[#272A34] bg-[#0D0E12] font-semibold text-[#A1A1AA]">
                                <tr>
                                    <th class="px-4 py-3">Suite</th>
                                    <th class="px-3 py-3">Project</th>
                                    <th class="px-3 py-3">Result</th>
                                    <th class="px-3 py-3">Counts</th>
                                    <th class="px-4 py-3">Executed</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#272A34]">
                                @foreach ($reports as $report)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <p class="font-semibold text-[#F4F4F5]">{{ $report->suite_name }}</p>
                                            <p class="font-mono text-[11px] text-[#A1A1AA]">{{ $report->command_run }}</p>
                                        </td>
                                        <td class="px-3 py-3 font-mono text-[#A1A1AA]">{{ $report->project?->code }}</td>
                                        <td class="px-3 py-3"><x-status-badge :variant="$report->status === 'passed' ? 'working' : 'error'">{{ $report->status }}</x-status-badge></td>
                                        <td class="px-3 py-3 text-[#CBD5E1]">{{ $report->passed_count }} pass / {{ $report->failed_count }} fail / {{ $report->critical_failures }} critical</td>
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
