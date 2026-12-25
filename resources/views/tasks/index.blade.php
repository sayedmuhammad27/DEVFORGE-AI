<x-layouts.app title="Tasks & Kanban">
    <x-page-header
        title="Task Management"
        description="Assign tasks across the 12 AI employees, track dependencies, and transition statuses."
    />

    <div class="grid gap-6 lg:grid-cols-3">
        <x-panel :accent="true" class="p-5 lg:col-span-1">
            <h2 class="text-sm font-bold text-[#F4F4F5]">Create Task</h2>
            <div class="mt-3"><x-error-summary :errors="$errors" /></div>

            @if ($projects->isEmpty())
                <p class="mt-2 text-xs text-[#A1A1AA]">Create a project first before dispatching tasks.</p>
                <div class="mt-3"><x-button size="sm" :href="route('projects.index')">Go to Projects</x-button></div>
            @else
                <form method="POST" action="{{ route('tasks.store') }}" class="mt-3 space-y-3">
                    @csrf
                    <div>
                        <label for="project_id" class="block text-xs font-medium text-[#F4F4F5]">Project</label>
                        <select id="project_id" name="project_id" required class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5]">
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}">{{ $project->code }}: {{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="title" class="block text-xs font-medium text-[#F4F4F5]">Title</label>
                        <input id="title" name="title" type="text" required placeholder="Draft ERD and migrations" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5] placeholder:text-[#71717A]">
                    </div>
                    <div>
                        <label for="description" class="block text-xs font-medium text-[#F4F4F5]">Description</label>
                        <textarea id="description" name="description" rows="3" class="mt-1 block w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 py-2 text-sm text-[#F4F4F5]"></textarea>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="phase" class="block text-xs font-medium text-[#F4F4F5]">Phase</label>
                            <select id="phase" name="phase" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-2 text-xs text-[#F4F4F5]">
                                @foreach ($phases as $p)
                                    <option value="{{ $p->value }}">{{ $p->value }}. {{ $p->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="priority" class="block text-xs font-medium text-[#F4F4F5]">Priority</label>
                            <select id="priority" name="priority" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-2 text-xs text-[#F4F4F5]">
                                <option value="low">Low</option>
                                <option value="normal" selected>Normal</option>
                                <option value="high">High</option>
                                <option value="critical">Critical</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="assigned_agent_id" class="block text-xs font-medium text-[#F4F4F5]">Assigned Agent</label>
                        <select id="assigned_agent_id" name="assigned_agent_id" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5]">
                            <option value="">Unassigned</option>
                            @foreach ($agents as $agent)
                                <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-button type="submit" size="touch" class="w-full">Dispatch Task</x-button>
                </form>
            @endif
        </x-panel>

        <div class="lg:col-span-2 min-w-0">
            @if ($tasks->isEmpty())
                <x-empty-state title="No tasks created yet" description="Submit a project brief or create a task to populate the Kanban Wall." />
            @else
                <x-panel class="overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[680px] text-left text-xs">
                            <thead class="border-b border-[#272A34] bg-[#0D0E12] font-semibold text-[#A1A1AA]">
                                <tr>
                                    <th class="px-4 py-3">Task</th>
                                    <th class="px-3 py-3">Project</th>
                                    <th class="px-3 py-3">Owner</th>
                                    <th class="px-3 py-3">Priority</th>
                                    <th class="px-4 py-3">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#272A34]">
                                @foreach ($tasks as $task)
                                    <tr>
                                        <td class="px-4 py-3">
                                            <p class="font-medium text-[#F4F4F5]">{{ $task->title }}</p>
                                            <p class="font-mono text-[11px] text-[#A1A1AA]">{{ $task->code }} / Phase {{ $task->phase }}</p>
                                        </td>
                                        <td class="px-3 py-3 font-mono text-[#A1A1AA]">{{ $task->project?->code }}</td>
                                        <td class="px-3 py-3 text-[#CBD5E1]">{{ $task->assignedAgent?->name ?? 'Unassigned' }}</td>
                                        <td class="px-3 py-3">
                                            <x-status-badge :variant="$task->priority === 'critical' ? 'error' : ($task->priority === 'high' ? 'thinking' : 'idle')">{{ ucfirst($task->priority) }}</x-status-badge>
                                        </td>
                                        <td class="px-4 py-3">
                                            <form method="POST" action="{{ route('tasks.status', $task) }}" class="flex items-center gap-1.5">
                                                @csrf
                                                @method('PATCH')
                                                <select name="status" aria-label="Status for {{ $task->code }}" class="min-h-[34px] rounded-md border border-[#343846] bg-[#181A22] px-2 text-xs text-[#F4F4F5]">
                                                    @foreach (['pending','queued','in_progress','review','blocked','completed','failed','cancelled'] as $st)
                                                        <option value="{{ $st }}" @selected($task->status === $st)>{{ $st }}</option>
                                                    @endforeach
                                                </select>
                                                <x-button type="submit" variant="secondary" size="sm">Save</x-button>
                                            </form>
                                        </td>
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
