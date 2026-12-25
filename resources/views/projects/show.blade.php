<x-layouts.app :title="$project->name">
    @php
        $hasPendingApproval = $project->approvals->where('status', 'pending')->isNotEmpty();
        $canAutoTick = $project->auto_mode && ! $project->awaiting_director_input && ! $hasPendingApproval && ! in_array($project->status, ['delivered', 'archived'], true);
    @endphp

    <x-page-header :title="$project->name" :description="$project->code.' / Phase '.$project->phase.' ('.$project->phaseLabel().') / Stack: '.$project->stack">
        <x-slot:actions>
            <x-status-badge :variant="$project->status === 'blocked' ? 'error' : 'accent'">{{ ucfirst($project->status) }}</x-status-badge>
            <x-status-badge :variant="$project->auto_mode ? 'working' : 'idle'">{{ $project->auto_mode ? 'Auto: ON' : 'Auto: Paused' }}</x-status-badge>
            <form method="POST" action="{{ route('workflow.advance', $project) }}">
                @csrf
                <x-button type="submit" size="sm">Run Next Step</x-button>
            </form>
            <form method="POST" action="{{ route('workflow.auto-mode', $project) }}">
                @csrf
                @method('PATCH')
                <x-button type="submit" variant="secondary" size="sm">{{ $project->auto_mode ? 'Pause Auto' : 'Resume Auto' }}</x-button>
            </form>
            <form method="POST" action="{{ route('projects.evaluate-ceo', $project) }}">
                @csrf
                <x-button type="submit" variant="dark" size="sm">Run CEO Evaluation</x-button>
            </form>
            <form method="POST" action="{{ route('projects.generate-plan', $project) }}">
                @csrf
                <x-button type="submit" variant="secondary" size="sm">Generate PM Task Plan</x-button>
            </form>
            <form method="POST" action="{{ route('projects.pm-report', $project) }}">
                @csrf
                <x-button type="submit" variant="secondary" size="sm">Generate PM Report</x-button>
            </form>
        </x-slot:actions>
    </x-page-header>

    @if ($project->awaiting_director_input)
        <div role="alert" class="mb-4 rounded-[10px] border border-[#78350F] bg-[#271705] px-4 py-3 text-sm text-[#FBBF24]">
            <p class="font-semibold">Awaiting Human Director Input ({{ $project->pendingQuestionAgent?->name ?? 'AI Agent' }})</p>
            <p class="mt-1 text-xs text-[#FDE68A]">{{ $project->pending_question }}</p>
            <p class="mt-1 text-[11px] text-[#CBD5E1]">Reply naturally on Telegram to answer this suggestion/question and automatically resume the pipeline.</p>
        </div>
    @endif

    @if ($canAutoTick)
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2 rounded-[10px] border border-[#166534] bg-[#052E16] px-4 py-2 text-xs text-[#4ADE80]">
            <span id="auto-tick-status">Auto-step active: executing next ready agent every 20s while this page stays open.</span>
            <button type="button" id="auto-tick-stop-btn" class="min-h-[32px] rounded-md border border-[#166534] bg-[#0D0E12] px-2.5 text-[11px] font-semibold text-[#F4F4F5] hover:bg-[#181A22]">Stop Live Polling</button>
        </div>
    @endif

    @if ($project->hasCriticalReleaseBlocker())
        <div role="alert" class="mb-6 rounded-[10px] border border-[#7F1D1D] bg-[#2B0B0E] px-4 py-3 text-sm text-[#F87171]">
            Release gate blocked: unresolved critical QA or security findings exist for this project.
        </div>
    @endif

    <div class="mb-6 overflow-x-auto pb-1">
        <ol class="flex min-w-[780px] gap-1.5" aria-label="13-phase development workflow">
            @foreach ($phases as $p)
                @php
                    $isCurrent = $project->phase === $p->value;
                    $isDone = $project->phase > $p->value;
                @endphp
                <li class="flex-1 rounded-md border px-2 py-1.5 text-center text-[11px] {{ $isCurrent ? 'border-[#FB923C] bg-[#271705] font-semibold text-[#FBBF24]' : ($isDone ? 'border-[#166534] bg-[#052E16] text-[#4ADE80]' : 'border-[#272A34] bg-[#121318] text-[#A1A1AA]') }}">
                    {{ $p->value }}. {{ $p->label() }}
                </li>
            @endforeach
        </ol>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2 min-w-0">
            <x-panel :accent="true" class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">Project Brief</h2>
                <p class="mt-2 whitespace-pre-line text-sm text-[#CBD5E1]">{{ $project->brief }}</p>
                @if ($project->executive_summary)
                    <div class="mt-4 border-t border-[#272A34] pt-3">
                        <h3 class="text-xs font-semibold text-[#FB923C]">CEO Executive Summary</h3>
                        <p class="mt-1 whitespace-pre-line text-xs text-[#F4F4F5]">{{ $project->executive_summary }}</p>
                    </div>
                @endif
            </x-panel>

            <x-panel class="overflow-hidden">
                <div class="flex items-center justify-between border-b border-[#272A34] px-5 py-3.5">
                    <h2 class="text-sm font-semibold text-[#F4F4F5]">Tasks ({{ $project->tasks->count() }})</h2>
                    <a href="{{ route('tasks.index', ['project_id' => $project->id]) }}" class="text-xs font-medium text-[#FB923C] hover:underline">Manage all</a>
                </div>
                @if ($project->tasks->isEmpty())
                    <div class="p-5 text-xs text-[#A1A1AA]">No tasks yet. Use "Generate PM Task Plan" to create the sequenced 10-stage plan.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[520px] text-left text-xs">
                            <thead class="border-b border-[#272A34] bg-[#0D0E12] text-[#A1A1AA]">
                                <tr>
                                    <th class="px-5 py-2.5">Code</th>
                                    <th class="px-4 py-2.5">Task</th>
                                    <th class="px-4 py-2.5">Agent</th>
                                    <th class="px-5 py-2.5">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#272A34]">
                                @foreach ($project->tasks as $task)
                                    <tr>
                                        <td class="px-5 py-2.5 font-mono text-[#A1A1AA]">{{ $task->code }}</td>
                                        <td class="px-4 py-2.5 font-medium text-[#F4F4F5]">{{ $task->title }}</td>
                                        <td class="px-4 py-2.5 text-[#CBD5E1]">{{ $task->assignedAgent?->name ?? 'Unassigned' }}</td>
                                        <td class="px-5 py-2.5">
                                            <x-status-badge :variant="$task->status === 'completed' ? 'working' : ($task->status === 'failed' || $task->status === 'blocked' ? 'error' : 'idle')">{{ $task->status }}</x-status-badge>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-panel>

            <x-panel class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">Artifacts ({{ $project->artifacts->count() }})</h2>
                @if ($project->artifacts->isEmpty())
                    <p class="mt-2 text-xs text-[#A1A1AA]">No artifacts submitted yet.</p>
                @else
                    <ul class="mt-3 space-y-2 text-xs">
                        @foreach ($project->artifacts as $artifact)
                            <li class="flex flex-col justify-between gap-1 rounded-lg border border-[#272A34] bg-[#181A22] p-3 sm:flex-row sm:items-center">
                                <div class="min-w-0">
                                    <p class="font-semibold text-[#F4F4F5]">{{ $artifact->title }} (v{{ $artifact->version }})</p>
                                    <p class="truncate font-mono text-[11px] text-[#A1A1AA]">{{ $artifact->file_path }}</p>
                                </div>
                                <x-status-badge variant="accent">{{ $artifact->type }}</x-status-badge>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        </div>

        <div class="space-y-6 min-w-0">
            <x-panel class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">UI UX Pro Max Design System</h2>
                <p class="mt-1 text-xs text-[#A1A1AA]">Runs the local `.agents/skills/ui-ux-pro-max` script to generate and persist `MASTER.md`.</p>
                <p class="mt-2 break-all font-mono text-[11px] text-[#CBD5E1]">{{ $project->design_system_path }}</p>
                <form method="POST" action="{{ route('projects.design-system', $project) }}" class="mt-3 space-y-2">
                    @csrf
                    <label for="design_query" class="block text-xs font-medium text-[#F4F4F5]">Product style query</label>
                    <input id="design_query" name="design_query" type="text" required value="{{ $project->name }} web app dark obsidian" class="block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs text-[#F4F4F5]">
                    <x-button type="submit" variant="secondary" size="sm" class="w-full">Generate MASTER.md</x-button>
                </form>
            </x-panel>

            <x-panel class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">Environments & Deployment Gates</h2>
                <ul class="mt-3 space-y-3 text-xs">
                    @foreach ($project->environments as $env)
                        <li class="rounded-lg border border-[#272A34] bg-[#181A22] p-3">
                            <div class="flex items-center justify-between">
                                <span class="font-semibold text-[#F4F4F5]">{{ ucfirst($env->name) }}</span>
                                <x-status-badge>{{ $env->status }}</x-status-badge>
                            </div>
                            <p class="mt-1 text-[#A1A1AA]">{{ $env->cpu_limit }} CPU / {{ $env->memory_limit_mb }} MB RAM / {{ $env->disk_limit_mb }} MB disk</p>
                            @if (in_array($env->name, ['staging', 'production'], true))
                                <form method="POST" action="{{ route('deployments.request-approval', [$project, $env]) }}" class="mt-2">
                                    @csrf
                                    <x-button type="submit" variant="secondary" size="sm" class="w-full">Request {{ $env->name === 'production' ? 'Level 3' : 'Level 2' }} Approval</x-button>
                                </form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-panel>

            <x-panel class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">Project Events</h2>
                <ul class="mt-3 space-y-2 text-xs">
                    @forelse ($project->events->take(10) as $event)
                        <li class="border-b border-[#272A34] pb-2 last:border-0">
                            <p class="text-[#F4F4F5]">{{ $event->title }}</p>
                            <time class="font-mono text-[10px] text-[#A1A1AA]">{{ $event->created_at->diffForHumans() }}</time>
                        </li>
                    @empty
                        <li class="text-[#A1A1AA]">No events yet.</li>
                    @endforelse
                </ul>
            </x-panel>
        </div>
    </div>

    @if ($canAutoTick)
        @push('scripts')
        <script>
            (function () {
                const statusEl = document.getElementById('auto-tick-status');
                const stopBtn = document.getElementById('auto-tick-stop-btn');
                let timer = null;
                let busy = false;
                let stopped = false;

                async function runTick() {
                    if (busy || stopped) return;
                    busy = true;
                    if (statusEl) statusEl.textContent = 'Running next agent step...';
                    try {
                        const res = await fetch('{{ route('workflow.advance', $project) }}', {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json',
                            },
                        });
                        const data = await res.json();
                        if (!res.ok || data.awaiting_director_input || ['awaiting_approval', 'awaiting_input', 'delivered', 'blocked', 'error'].includes(data.status)) {
                            stopped = true;
                            if (timer) clearInterval(timer);
                            if (statusEl) statusEl.textContent = data.message || `Stopped (${data.status}). Reloading...`;
                            setTimeout(() => window.location.reload(), 1200);
                            return;
                        }
                        if (statusEl) statusEl.textContent = `Completed step (${data.task_code || data.status}). Refreshing...`;
                        setTimeout(() => window.location.reload(), 900);
                    } catch {
                        if (statusEl) statusEl.textContent = 'Auto-step request delayed. Retrying in 20s...';
                    } finally {
                        busy = false;
                    }
                }

                stopBtn?.addEventListener('click', () => {
                    stopped = true;
                    if (timer) clearInterval(timer);
                    if (statusEl) statusEl.textContent = 'Live browser polling paused.';
                });

                timer = setInterval(runTick, 20000);
            })();
        </script>
        @endpush
    @endif
</x-layouts.app>
