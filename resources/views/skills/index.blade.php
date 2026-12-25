<x-layouts.app title="Skills & Tools Library">
    <x-page-header
        title="Skills & Tools Library"
        description="Registered agent skills and permission-gated tools across Authorization Levels 1, 2, and 3."
    />

    <div class="space-y-8">
        <section>
            <h2 class="mb-3 text-base font-bold text-[#F4F4F5]">Skills Registry</h2>
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($skills as $skill)
                    <x-panel :accent="$skill->is_mandatory" class="p-5">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-[#F4F4F5]">{{ $skill->name }}</h3>
                                <p class="font-mono text-[11px] text-[#A1A1AA]">{{ $skill->source_path ?? 'No local file linked' }}</p>
                            </div>
                            <x-status-badge :variant="$skill->is_verified ? 'working' : 'thinking'">{{ $skill->is_verified ? 'Verified' : 'Unverified' }}</x-status-badge>
                        </div>
                        <p class="mt-2 text-xs text-[#CBD5E1]">{{ $skill->description }}</p>
                        <p class="mt-3 text-[11px] text-[#A1A1AA]">Assigned to: {{ $skill->agents->pluck('name')->join(', ') ?: 'None yet' }}</p>
                    </x-panel>
                @endforeach
            </div>
        </section>

        <section>
            <h2 class="mb-3 text-base font-bold text-[#F4F4F5]">Tool Permission Catalog</h2>
            <x-panel class="overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] text-left text-xs">
                        <thead class="border-b border-[#272A34] bg-[#0D0E12] font-semibold text-[#A1A1AA]">
                            <tr>
                                <th class="px-4 py-3">Tool</th>
                                <th class="px-3 py-3">Category</th>
                                <th class="px-3 py-3">Authorization</th>
                                <th class="px-3 py-3">Sandbox</th>
                                <th class="px-4 py-3">Granted Agents</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#272A34]">
                            @foreach ($tools as $tool)
                                <tr>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-[#F4F4F5]">{{ $tool->name }}</p>
                                        <p class="text-[11px] text-[#A1A1AA]">{{ $tool->description }}</p>
                                    </td>
                                    <td class="px-3 py-3 text-[#A1A1AA]">{{ $tool->category }}</td>
                                    <td class="px-3 py-3">
                                        <x-status-badge :variant="$tool->authorization_level === 3 ? 'error' : ($tool->authorization_level === 2 ? 'thinking' : 'idle')">Level {{ $tool->authorization_level }}</x-status-badge>
                                    </td>
                                    <td class="px-3 py-3 text-[#A1A1AA]">{{ $tool->requires_sandbox ? 'Required' : 'Control plane' }}</td>
                                    <td class="px-4 py-3 text-[#CBD5E1]">{{ $tool->permissions->count() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-panel>
        </section>
    </div>
</x-layouts.app>
