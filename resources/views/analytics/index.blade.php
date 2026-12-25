<x-layouts.app title="Usage & Cost Analytics">
    <x-page-header
        title="Usage & Cost Analytics"
        description="Real token usage and cost estimates logged by ModelGateway calls. Local Ollama runs incur $0.00 API cost."
    />

    <div class="mb-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-panel class="p-4">
            <p class="text-xs text-[#A1A1AA]">Total Tokens</p>
            <p class="mt-1 font-mono text-xl font-bold text-[#F4F4F5]">{{ number_format($totalTokens) }}</p>
        </x-panel>
        <x-panel class="p-4">
            <p class="text-xs text-[#A1A1AA]">Estimated Cost</p>
            <p class="mt-1 font-mono text-xl font-bold text-[#F4F4F5]">${{ number_format($totalCost, 4) }}</p>
        </x-panel>
        <x-panel class="p-4">
            <p class="text-xs text-[#A1A1AA]">API Calls Logged</p>
            <p class="mt-1 font-mono text-xl font-bold text-[#F4F4F5]">{{ number_format($totalCalls) }}</p>
        </x-panel>
        <x-panel class="p-4">
            <p class="text-xs text-[#A1A1AA]">Failed Calls</p>
            <p class="mt-1 font-mono text-xl font-bold text-[#F87171]">{{ number_format($failedCalls) }}</p>
        </x-panel>
    </div>

    @if ($recentUsages->isEmpty())
        <x-empty-state title="No model usage logged yet" description="Run a CEO evaluation or agent task against local Ollama to record real token usage." />
    @else
        <x-panel class="overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[600px] text-left text-xs">
                    <thead class="border-b border-[#272A34] bg-[#0D0E12] font-semibold text-[#A1A1AA]">
                        <tr>
                            <th class="px-4 py-2.5">Agent</th>
                            <th class="px-3 py-2.5">Model</th>
                            <th class="px-3 py-2.5">Tokens</th>
                            <th class="px-3 py-2.5">Cost</th>
                            <th class="px-4 py-2.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#272A34]">
                        @foreach ($recentUsages as $u)
                            <tr>
                                <td class="px-4 py-2.5 text-[#F4F4F5]">{{ $u->agent?->name }}</td>
                                <td class="px-3 py-2.5 font-mono text-[11px] text-[#FB923C]">{{ $u->modelConfig?->model_name }}</td>
                                <td class="px-3 py-2.5 font-mono text-[#CBD5E1]">{{ number_format($u->total_tokens) }}</td>
                                <td class="px-3 py-2.5 font-mono text-[#CBD5E1]">${{ number_format((float) $u->estimated_cost_usd, 6) }}</td>
                                <td class="px-4 py-2.5"><x-status-badge :variant="$u->status === 'succeeded' ? 'working' : 'error'">{{ $u->status }}</x-status-badge></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-panel>
    @endif
</x-layouts.app>
