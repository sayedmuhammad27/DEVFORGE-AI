<x-layouts.app title="AI Employees">
    <x-page-header
        title="AI Employees"
        description="13 specialized retro-robot AI employees across 7 departments, each with an independent identity, workspace, web research access, and model configuration."
    >
        <x-slot:actions>
            <x-button variant="secondary" :href="route('departments.index')">Organization Chart</x-button>
            <x-button :href="route('models.index')">Model Registry</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="space-y-8">
        @foreach ($departments as $department)
            <section aria-labelledby="dept-{{ $department->slug }}">
                <div class="mb-3 flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="dept-{{ $department->slug }}" class="text-base font-bold text-[#F4F4F5]">{{ $department->name }} Department</h2>
                    <span class="text-xs text-[#A1A1AA]">{{ $department->description }}</span>
                </div>
                <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($department->agents as $agent)
                        <article class="df-panel flex flex-col justify-between p-5 hover:border-[#363A48]">
                            <div>
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div
                                            class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-[#343846] text-xs font-bold text-white"
                                            style="background-color: {{ $agent->avatar_color }};"
                                            aria-hidden="true"
                                        >{{ $agent->initials() }}</div>
                                        <div class="min-w-0">
                                            <h3 class="truncate text-sm font-bold text-[#F4F4F5]">{{ $agent->name }}</h3>
                                            <p class="truncate text-xs text-[#A1A1AA]">{{ $agent->code }} / {{ $agent->role_title }}</p>
                                        </div>
                                    </div>
                                    <x-status-badge :variant="$agent->status->badgeVariant()" :dot="true">{{ $agent->status->label() }}</x-status-badge>
                                </div>

                                <p class="mt-3 text-xs leading-relaxed text-[#CBD5E1]">{{ $agent->responsibilities }}</p>

                                <dl class="mt-4 space-y-1.5 border-t border-[#272A34] pt-3 text-xs">
                                    <div class="flex justify-between gap-2">
                                        <dt class="text-[#A1A1AA]">Office Room</dt>
                                        <dd class="font-medium text-[#F4F4F5]">{{ $agent->room_label }}</dd>
                                    </div>
                                    <div class="flex justify-between gap-2">
                                        <dt class="text-[#A1A1AA]">Model</dt>
                                        <dd class="font-mono text-[11px] text-[#FB923C]">{{ $agent->modelConfig?->model_name ?? 'Unassigned' }}</dd>
                                    </div>
                                    <div class="flex justify-between gap-2">
                                        <dt class="text-[#A1A1AA]">Workspace</dt>
                                        <dd class="truncate font-mono text-[11px] text-[#A1A1AA]">{{ $agent->primaryWorkspace?->disk_path ?? 'None' }}</dd>
                                    </div>
                                </dl>
                            </div>

                            <div class="mt-4 flex items-center justify-between gap-2 border-t border-[#272A34] pt-3">
                                <span class="text-[11px] text-[#A1A1AA]">{{ $agent->skills->count() }} skill(s)</span>
                                <x-button variant="secondary" size="sm" :href="route('employees.show', $agent->slug)">Open Profile</x-button>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</x-layouts.app>
