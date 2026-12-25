<x-layouts.app title="Audit Logs">
    <x-page-header
        title="Audit Logs"
        description="Immutable record of Human Director, agent, and system actions with automatic secret redaction."
    />

    <form method="GET" action="{{ route('audit-logs.index') }}" class="mb-4 flex flex-wrap items-end gap-3">
        <div>
            <label for="actor_type" class="block text-xs font-medium text-[#F4F4F5]">Actor</label>
            <select id="actor_type" name="actor_type" class="mt-1 min-h-[38px] rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs text-[#F4F4F5]">
                <option value="">All actors</option>
                <option value="user" @selected(request('actor_type') === 'user')>Human user</option>
                <option value="agent" @selected(request('actor_type') === 'agent')>AI agent</option>
                <option value="system" @selected(request('actor_type') === 'system')>System</option>
            </select>
        </div>
        <div>
            <label for="severity" class="block text-xs font-medium text-[#F4F4F5]">Severity</label>
            <select id="severity" name="severity" class="mt-1 min-h-[38px] rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs text-[#F4F4F5]">
                <option value="">All severities</option>
                @foreach (['info','warning','high'] as $sev)
                    <option value="{{ $sev }}" @selected(request('severity') === $sev)>{{ $sev }}</option>
                @endforeach
            </select>
        </div>
        <x-button type="submit" variant="secondary" size="sm">Filter</x-button>
    </form>

    @if ($logs->isEmpty())
        <x-empty-state title="No audit events match this filter" description="Events will appear here as users sign in and perform control-plane operations." />
    @else
        <x-panel class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-xs">
                    <thead class="border-b border-[#272A34] bg-[#0D0E12] font-semibold text-[#A1A1AA]">
                        <tr>
                            <th class="px-4 py-2.5">Timestamp</th>
                            <th class="px-3 py-2.5">Actor</th>
                            <th class="px-3 py-2.5">Action</th>
                            <th class="px-3 py-2.5">Severity</th>
                            <th class="px-4 py-2.5">Details</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#272A34]">
                        @foreach ($logs as $log)
                            <tr>
                                <td class="px-4 py-2.5 font-mono text-[11px] text-[#A1A1AA]">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                                <td class="px-3 py-2.5 text-[#CBD5E1]">{{ $log->user?->name ?? $log->agent?->name ?? 'System' }}</td>
                                <td class="px-3 py-2.5 font-mono text-[#F4F4F5]">{{ $log->action }}</td>
                                <td class="px-3 py-2.5"><x-status-badge :variant="$log->severity === 'high' ? 'error' : ($log->severity === 'warning' ? 'thinking' : 'idle')">{{ $log->severity }}</x-status-badge></td>
                                <td class="px-4 py-2.5 font-mono text-[11px] text-[#A1A1AA]">{{ $log->changes ? json_encode($log->changes) : '' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-panel>
        <div class="mt-4">{{ $logs->links() }}</div>
    @endif
</x-layouts.app>
