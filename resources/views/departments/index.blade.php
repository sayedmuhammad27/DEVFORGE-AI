<x-layouts.app title="Departments & Organization Chart">
    <x-page-header
        title="Departments & Organization Chart"
        description="Reporting hierarchy from Human Director through 7 departments and 13 retro-robot AI employees (including Front Office CRM)."
    />

    <x-panel :accent="true" class="mb-6 p-5">
        <p class="text-xs font-semibold text-[#FB923C]">Top Authority &amp; Communication Flow</p>
        <p class="mt-1 text-base font-bold text-[#F4F4F5]">Human Director &amp; Owner</p>
        <p class="text-xs text-[#A1A1AA]">Authorizes Level 2 and Level 3 operations, assigns AI models, and approves production releases.</p>
        <p class="mt-2 font-mono text-[11px] text-[#CBD5E1]">CUSTOMER -> CRM (Front Office) -> CEO -> Project Manager -> Specialist Agents -> Project Manager -> CEO -> CRM -> CUSTOMER</p>
    </x-panel>

    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($departments as $department)
            <x-panel class="p-5">
                <div class="flex items-center justify-between border-b border-[#272A34] pb-2.5">
                    <h2 class="text-sm font-bold text-[#F4F4F5]">{{ $department->name }}</h2>
                    <span class="font-mono text-[11px] text-[#A1A1AA]">{{ $department->code }}</span>
                </div>
                <p class="mt-2 text-xs text-[#A1A1AA]">{{ $department->description }}</p>
                <ul class="mt-4 space-y-2">
                    @foreach ($department->agents as $agent)
                        <li class="flex items-center justify-between gap-2 rounded-lg border border-[#272A34] bg-[#181A22] px-3 py-2 text-xs">
                            <a href="{{ route('employees.show', $agent->slug) }}" class="font-medium text-[#F4F4F5] hover:text-[#FB923C]">{{ $agent->name }}</a>
                            <x-status-badge :variant="$agent->status->badgeVariant()">{{ $agent->status->label() }}</x-status-badge>
                        </li>
                    @endforeach
                </ul>
            </x-panel>
        @endforeach
    </div>
</x-layouts.app>
