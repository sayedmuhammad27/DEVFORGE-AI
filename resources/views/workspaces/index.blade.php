<x-layouts.app title="Agent Workspaces">
    <x-page-header
        title="Isolated Agent Workspaces"
        description="Per-agent directories under agent-workspaces/ with resource quotas, network policies, and path-traversal enforcement."
    />

    <div class="grid gap-6 lg:grid-cols-3">
        <x-panel class="overflow-hidden lg:col-span-2">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-xs">
                    <thead class="border-b border-[#272A34] bg-[#0D0E12] font-semibold text-[#A1A1AA]">
                        <tr>
                            <th class="px-4 py-3">Workspace</th>
                            <th class="px-3 py-3">Agent</th>
                            <th class="px-3 py-3">Quotas</th>
                            <th class="px-3 py-3">Network</th>
                            <th class="px-4 py-3 text-right">Inspect</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#272A34]">
                        @foreach ($workspaces as $ws)
                            <tr class="{{ $selected?->id === $ws->id ? 'bg-[#1D202A]' : '' }}">
                                <td class="px-4 py-3">
                                    <p class="font-mono font-medium text-[#F4F4F5]">{{ $ws->disk_path }}</p>
                                    <p class="text-[11px] text-[#A1A1AA]">Used: {{ number_format($ws->disk_used_mb, 3) }} MB / {{ $ws->disk_limit_mb }} MB</p>
                                </td>
                                <td class="px-3 py-3 text-[#CBD5E1]">{{ $ws->agent?->name }}</td>
                                <td class="px-3 py-3 font-mono text-[11px] text-[#A1A1AA]">{{ $ws->cpu_limit }} CPU / {{ $ws->memory_limit_mb }} MB / {{ $ws->timeout_seconds }}s</td>
                                <td class="px-3 py-3"><x-status-badge>{{ $ws->network_policy }}</x-status-badge></td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('workspaces.index', ['workspace' => $ws->id]) }}" class="font-medium text-[#FB923C] hover:underline">Files</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-panel>

        <x-panel :accent="true" class="p-5">
            <h2 class="text-sm font-bold text-[#F4F4F5]">Workspace Contents</h2>
            @if (! $selected)
                <p class="mt-2 text-xs text-[#A1A1AA]">Select a workspace row to list its isolated files.</p>
            @else
                <p class="mt-1 break-all font-mono text-[11px] text-[#CBD5E1]">{{ $selected->disk_path }}</p>
                <p class="mt-1 text-[11px] text-[#A1A1AA]">Sandbox image: <span class="font-mono">{{ $selected->docker_image }}</span></p>
                @if ($files === [])
                    <p class="mt-4 text-xs text-[#A1A1AA]">Directory is provisioned and empty.</p>
                @else
                    <ul class="mt-3 space-y-1.5 text-xs">
                        @foreach ($files as $file)
                            <li>
                                <button
                                    type="button"
                                    data-ws-file="{{ $file['path'] }}"
                                    class="flex min-h-[36px] w-full items-center justify-between gap-2 rounded-md border border-[#272A34] bg-[#181A22] px-2.5 py-2 text-left hover:border-[#FB923C]"
                                >
                                    <span class="truncate font-mono text-[11px] text-[#F4F4F5]">{{ $file['path'] }}</span>
                                    <span class="shrink-0 font-mono text-[10px] text-[#A1A1AA]">{{ number_format($file['size_bytes']) }} B</span>
                                </button>
                            </li>
                        @endforeach
                    </ul>
                    <pre id="ws-file-viewer" class="mt-3 hidden max-h-[380px] overflow-auto rounded-lg border border-[#272A34] bg-[#09090B] p-3 font-mono text-[11px] text-[#E4E4E7] whitespace-pre-wrap"></pre>
                @endif
            @endif
        </x-panel>
    </div>

    @if ($selected)
        @push('scripts')
        <script>
            (function () {
                const viewer = document.getElementById('ws-file-viewer');
                document.querySelectorAll('[data-ws-file]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        if (!viewer) return;
                        const path = btn.dataset.wsFile;
                        viewer.classList.remove('hidden');
                        viewer.textContent = `Loading ${path}...`;
                        const res = await fetch(`{{ route('api.workspaces.file', $selected) }}?path=${encodeURIComponent(path)}`, { headers: { Accept: 'application/json' } });
                        const data = await res.json();
                        viewer.textContent = data.ok ? `// ${data.path}\n\n${data.content}` : (data.error || 'Error reading file');
                    });
                });
            })();
        </script>
        @endpush
    @endif
</x-layouts.app>
