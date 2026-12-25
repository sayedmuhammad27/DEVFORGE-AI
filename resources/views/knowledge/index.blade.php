<x-layouts.app title="Knowledge Vault">
    <x-page-header
        title="Knowledge Vault"
        description="Shared project memory entries and submitted technical artifacts stored across agents."
    />

    <div class="grid gap-6 lg:grid-cols-2">
        <x-panel :accent="true" class="p-5">
            <h2 class="text-sm font-bold text-[#F4F4F5]">Shared Memory Entries ({{ $memories->count() }})</h2>
            @if ($memories->isEmpty())
                <p class="mt-3 text-xs text-[#A1A1AA]">No memory entries recorded yet. Submitting a project brief automatically stores its brief in project memory.</p>
            @else
                <ul class="mt-3 space-y-3">
                    @foreach ($memories as $memory)
                        <li class="rounded-lg border border-[#272A34] bg-[#181A22] p-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-mono font-semibold text-[#F4F4F5]">{{ $memory->memory_key }}</span>
                                <x-status-badge>{{ $memory->scope }}</x-status-badge>
                            </div>
                            <p class="mt-1.5 text-[#CBD5E1] whitespace-pre-line">{{ mb_substr($memory->content, 0, 260) }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel>

        <x-panel class="p-5">
            <h2 class="text-sm font-bold text-[#F4F4F5]">Submitted Artifacts ({{ $artifacts->count() }})</h2>
            @if ($artifacts->isEmpty())
                <p class="mt-3 text-xs text-[#A1A1AA]">No artifacts submitted yet.</p>
            @else
                <ul class="mt-3 space-y-3">
                    @foreach ($artifacts as $artifact)
                        <li class="rounded-lg border border-[#272A34] bg-[#181A22] p-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-[#F4F4F5]">{{ $artifact->title }}</span>
                                <x-status-badge variant="accent">v{{ $artifact->version }}</x-status-badge>
                            </div>
                            <p class="mt-1 font-mono text-[11px] text-[#CBD5E1]">{{ $artifact->file_path }}</p>
                            <p class="mt-1 text-[#A1A1AA]">{{ $artifact->agent?->name }} / {{ $artifact->project?->code }}</p>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-panel>
    </div>
</x-layouts.app>
