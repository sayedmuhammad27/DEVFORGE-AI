<x-layouts.app title="Projects">
    <x-page-header
        title="Projects"
        description="Submit a software development brief to the CEO Agent and monitor progress through the 13-phase workflow."
    />

    <div class="grid gap-6 lg:grid-cols-3">
        <x-panel :accent="true" class="p-5 lg:col-span-1">
            <h2 class="text-sm font-bold text-[#F4F4F5]">Submit New Project Brief</h2>
            <p class="mt-1 text-xs text-[#A1A1AA]">Creating a project creates its environments, intake task, shared memory entry, and dispatches a structured message to the CEO Agent.</p>

            <div class="mt-4">
                <x-error-summary :errors="$errors" />
            </div>

            <form method="POST" action="{{ route('projects.store') }}" class="mt-4 space-y-3.5">
                @csrf
                <div>
                    <label for="name" class="block text-xs font-medium text-[#F4F4F5]">Project name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required placeholder="Inventory Management Portal" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5] placeholder:text-[#71717A]">
                </div>
                <div>
                    <label for="brief" class="block text-xs font-medium text-[#F4F4F5]">Project brief</label>
                    <textarea id="brief" name="brief" rows="5" required placeholder="Describe goals, core features, user roles, and constraints..." class="mt-1 block w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 py-2 text-sm text-[#F4F4F5] placeholder:text-[#71717A]">{{ old('brief') }}</textarea>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="priority" class="block text-xs font-medium text-[#F4F4F5]">Priority</label>
                        <select id="priority" name="priority" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5]">
                            <option value="low">Low</option>
                            <option value="normal" selected>Normal</option>
                            <option value="high">High</option>
                            <option value="critical">Critical</option>
                        </select>
                    </div>
                    <div>
                        <label for="stack" class="block text-xs font-medium text-[#F4F4F5]">Stack</label>
                        <input id="stack" name="stack" type="text" value="{{ old('stack', 'laravel-livewire-tailwind') }}" required class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs font-mono text-[#F4F4F5]">
                    </div>
                </div>
                <x-button type="submit" size="touch" class="w-full">Submit Brief to CEO</x-button>
            </form>
        </x-panel>

        <div class="lg:col-span-2 min-w-0">
            @if ($projects->isEmpty())
                <x-empty-state
                    title="No projects submitted yet"
                    description="Use the project brief form on the left to start Phase 1 (Project Intake) with the CEO Agent."
                />
            @else
                <div class="space-y-3">
                    @foreach ($projects as $project)
                        <article class="df-panel p-5 hover:border-[#363A48]">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <p class="font-mono text-[11px] text-[#A1A1AA]">{{ $project->code }} / Priority: {{ ucfirst($project->priority) }}</p>
                                    <h3 class="mt-0.5 text-base font-bold text-[#F4F4F5]">
                                        <a href="{{ route('projects.show', $project) }}" class="hover:text-[#FB923C]">{{ $project->name }}</a>
                                    </h3>
                                    <p class="mt-1 text-xs text-[#CBD5E1] line-clamp-2">{{ $project->brief }}</p>
                                </div>
                                <div class="flex shrink-0 flex-wrap items-center gap-2">
                                    <x-status-badge :variant="$project->status === 'blocked' ? 'error' : 'accent'">Phase {{ $project->phase }}: {{ $project->phaseLabel() }}</x-status-badge>
                                    <x-button variant="secondary" size="sm" :href="route('projects.show', $project)">Open</x-button>
                                </div>
                            </div>
                            <div class="mt-3 flex flex-wrap items-center gap-4 border-t border-[#272A34] pt-3 text-xs text-[#A1A1AA]">
                                <span>Tasks: <strong class="text-[#F4F4F5]">{{ $project->tasks_count }}</strong></span>
                                <span>Artifacts: <strong class="text-[#F4F4F5]">{{ $project->artifacts_count }}</strong></span>
                                <span>Pending Approvals: <strong class="text-[#FBBF24]">{{ $project->approvals_count }}</strong></span>
                                <span class="font-mono">{{ $project->stack }}</span>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
