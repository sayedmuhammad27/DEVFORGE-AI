<x-layouts.app title="Virtual Office" :full-bleed="true">
    <section
        id="office-root"
        aria-label="DEVFORGE AI Virtual Office"
        class="relative flex h-[calc(100dvh-3.5rem)] min-h-[560px] w-full flex-col overflow-hidden bg-[#09090B]"
    >
        <h1 class="sr-only">DEVFORGE AI Dark Isometric Virtual Office</h1>

        {{-- Top-Left: ai-office style Camera Presets + Lift Floor/Project Switcher --}}
        <div class="z-10 m-3 flex flex-col items-start gap-2 sm:absolute sm:top-0 sm:left-0">
            <div class="df-hud-surface flex flex-wrap items-center gap-1 rounded-[10px] p-1.5" role="group" aria-label="Camera views">
                <button type="button" data-preset="overview" aria-pressed="true" class="preset-btn min-h-[36px] rounded-lg bg-[#FFFFFF] px-3 text-xs font-semibold text-[#09090B]">Overview</button>
                <button type="button" data-preset="plan" aria-pressed="false" class="preset-btn min-h-[36px] rounded-lg px-2.5 text-xs font-medium text-[#CBD5E1] hover:bg-[#1E2028] hover:text-white">Plan</button>
                <button type="button" data-preset="closeup" aria-pressed="false" class="preset-btn min-h-[36px] rounded-lg px-2.5 text-xs font-medium text-[#CBD5E1] hover:bg-[#1E2028] hover:text-white">Close up</button>
                <button type="button" data-preset="lobby" aria-pressed="false" class="preset-btn min-h-[36px] rounded-lg px-2.5 text-xs font-medium text-[#CBD5E1] hover:bg-[#1E2028] hover:text-white">Lobby</button>
                <button type="button" data-preset="garden" aria-pressed="false" class="preset-btn min-h-[36px] rounded-lg px-2.5 text-xs font-medium text-[#CBD5E1] hover:bg-[#1E2028] hover:text-white">Garden &amp; Games</button>
                <button type="button" data-preset="dorm" aria-pressed="false" class="preset-btn min-h-[36px] rounded-lg px-2.5 text-xs font-medium text-[#CBD5E1] hover:bg-[#1E2028] hover:text-white">Mess / Dorm</button>
                <button type="button" id="reset-camera-btn" class="min-h-[36px] rounded-lg border border-[#343846] bg-[#181A22] px-2.5 text-xs font-medium text-[#F4F4F5] hover:bg-[#222530]">Reset view</button>
            </div>

            <div class="relative">
                <button
                    type="button"
                    id="lift-toggle-btn"
                    aria-expanded="false"
                    aria-controls="lift-menu"
                    class="df-hud-surface inline-flex min-h-[36px] items-center gap-1.5 rounded-[10px] px-3 text-xs font-semibold text-[#F4F4F5] hover:border-[#FB923C]"
                >
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 15l5 5 5-5M7 9l5-5 5 5"/></svg>
                    <span id="lift-current-label">Lift: Lobby</span>
                    @if (($initialOfficeState['notices']['total'] ?? 0) > 0)
                        <span id="lift-notice-badge" class="rounded bg-[#EF4444] px-1.5 py-0.5 text-[10px] font-bold text-white">{{ $initialOfficeState['notices']['total'] }}</span>
                    @else
                        <span id="lift-notice-badge" class="hidden rounded bg-[#EF4444] px-1.5 py-0.5 text-[10px] font-bold text-white">0</span>
                    @endif
                </button>

                <div
                    id="lift-menu"
                    class="df-hud-surface mt-1.5 hidden w-[268px] rounded-[10px] p-2 text-xs"
                    role="region"
                    aria-label="Lift floor and project switcher"
                >
                    <button type="button" data-lift-floor="lobby" class="flex min-h-[38px] w-full items-center justify-between rounded-lg bg-[#1E2028] px-2.5 text-left font-semibold text-[#F4F4F5]">
                        <span>Lobby (Front Office / CRM)</span>
                        <span class="font-mono text-[10px] text-[#FB923C]">L0</span>
                    </button>
                    <div id="lift-projects-list" class="mt-1.5 max-h-[220px] space-y-1 overflow-y-auto border-t border-[#272A34] pt-1.5">
                        @forelse ($initialOfficeState['projects'] ?? [] as $p)
                            <a
                                href="{{ $p['url'] }}"
                                class="flex min-h-[40px] items-center justify-between gap-2 rounded-lg px-2.5 py-1.5 text-[#CBD5E1] hover:bg-[#181A22] hover:text-white"
                            >
                                <span class="min-w-0">
                                    <span class="block truncate font-semibold text-[#F4F4F5]">{{ $p['code'] }} · {{ $p['name'] }}</span>
                                    <span class="block text-[10px] text-[#A1A1AA]">Phase {{ $p['phase'] }}/13 · {{ $p['completed_tasks'] }}/{{ $p['total_tasks'] }} tasks</span>
                                </span>
                                @if ($p['awaiting_director_input'])
                                    <span class="shrink-0 rounded bg-[#EF4444] px-1.5 py-0.5 text-[10px] font-bold text-white">!</span>
                                @endif
                            </a>
                        @empty
                            <p class="px-2.5 py-2 text-[11px] text-[#A1A1AA]">No projects yet. Chat CRM or submit a brief.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Top-Right: Scene Settings Popover --}}
        <div class="relative z-10 m-3 mt-0 self-end sm:absolute sm:top-0 sm:right-0 sm:m-3">
            <button
                type="button"
                id="scene-settings-btn"
                aria-expanded="false"
                aria-controls="scene-settings-panel"
                class="df-hud-surface inline-flex min-h-[38px] items-center gap-1.5 rounded-[10px] px-3 text-xs font-semibold text-[#F4F4F5] hover:border-[#FB923C]"
            >
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.01a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                <span>Scene settings</span>
            </button>

            <div
                id="scene-settings-panel"
                class="df-hud-surface mt-1.5 hidden w-[264px] space-y-3 rounded-[10px] p-3.5 text-xs sm:absolute sm:right-0"
            >
                <div class="flex items-center gap-1.5">
                    <button type="button" id="mode-3d-btn" aria-pressed="true" class="min-h-[34px] flex-1 rounded-lg bg-[#FFFFFF] px-2 font-semibold text-[#09090B]">3D Office</button>
                    <button type="button" id="mode-2d-btn" aria-pressed="false" class="min-h-[34px] flex-1 rounded-lg border border-[#343846] bg-[#181A22] px-2 font-medium text-[#F4F4F5] hover:bg-[#222530]">2D Map</button>
                </div>

                <label for="toggle-labels-checkbox" class="flex min-h-[30px] items-center justify-between gap-2 text-[#F4F4F5]">
                    <span>Room &amp; agent labels</span>
                    <input id="toggle-labels-checkbox" type="checkbox" checked class="h-4 w-4 accent-[#FB923C]">
                </label>

                <label for="toggle-idle-life-checkbox" class="flex min-h-[30px] items-center justify-between gap-2 text-[#F4F4F5]">
                    <span>Idle activities (coffee / lounge)</span>
                    <input id="toggle-idle-life-checkbox" type="checkbox" checked class="h-4 w-4 accent-[#FB923C]">
                </label>

                <div class="border-t border-[#272A34] pt-2.5">
                    <p class="mb-1.5 text-[11px] font-semibold text-[#A1A1AA]">Focus department</p>
                    <div class="flex flex-wrap gap-1" role="group" aria-label="Filter by department">
                        <button type="button" data-zone="all" aria-pressed="true" class="dept-filter-btn min-h-[30px] rounded-md bg-[#FB923C] px-2 text-[11px] font-semibold text-[#09090B]">All</button>
                        @foreach ($departments as $dept)
                            <button
                                type="button"
                                data-zone="{{ $dept->slug }}"
                                aria-pressed="false"
                                class="dept-filter-btn min-h-[30px] rounded-md border border-[#272A34] bg-[#121318] px-2 text-[11px] font-medium text-[#CBD5E1] hover:bg-[#1E2028]"
                            >{{ $dept->name }}</button>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- 3D Canvas --}}
        <div id="office-3d-wrap" class="relative flex-1 min-h-0">
            <div id="office-canvas" class="h-full w-full" role="img" aria-label="Interactive 3D dark isometric office containing 13 retro-robot AI employees, Lobby, Lift, Lounge, and 9 shared facilities"></div>
            <div
                id="office-hover-tooltip"
                class="pointer-events-none fixed z-30 hidden rounded-md border border-[#343846] bg-[#181A22] px-2.5 py-1.5 text-xs font-medium text-[#F4F4F5] shadow-lg"
            ></div>
        </div>

        {{-- 2D Fallback --}}
        <div id="office-2d-fallback" class="hidden flex-1 overflow-y-auto px-4 py-4 sm:pt-24 sm:pb-24">
            <p id="office-fallback-reason" class="mb-4 hidden rounded-lg border border-[#78350F] bg-[#271705] px-3 py-2 text-xs text-[#FBBF24]"></p>

            <div class="mb-6">
                <h2 class="mb-2.5 text-xs font-semibold tracking-wide text-[#A1A1AA]">13 AI Employee Workstations</h2>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($agents as $agent)
                        <button
                            type="button"
                            data-fallback-agent="{{ $agent->slug }}"
                            class="df-panel flex min-h-[44px] flex-col items-start p-3.5 text-left transition-colors hover:border-[#FB923C]"
                        >
                            <div class="flex w-full items-center justify-between gap-2">
                                <span class="text-sm font-semibold text-[#F4F4F5]">{{ $agent->name }}</span>
                                <x-status-badge :variant="$agent->status->badgeVariant()">{{ $agent->status->label() }}</x-status-badge>
                            </div>
                            <span class="mt-1 text-xs text-[#A1A1AA]">{{ $agent->room_label }} ({{ $agent->department?->name }})</span>
                            <span class="mt-2 font-mono text-[11px] text-[#A1A1AA]">{{ $agent->modelConfig?->model_name ?? 'No model assigned' }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div>
                <h2 class="mb-2.5 text-xs font-semibold tracking-wide text-[#A1A1AA]">9 Shared Office Facilities</h2>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($facilities as $facility)
                        <a
                            href="{{ route($facility->route_name) }}"
                            class="df-panel df-oak-rule block min-h-[44px] p-3.5 transition-colors hover:border-[#FB923C]"
                        >
                            <p class="text-xs font-bold tracking-wide text-[#FFFFFF]">{{ $facility->label }}</p>
                            <p class="mt-1 text-xs text-[#A1A1AA]">{{ $facility->description }}</p>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Bottom-Right Floating Notice Card + Quick Action Dock (ai-office pattern in Dark Obsidian) --}}
        <div class="z-10 mx-3 mb-2 flex flex-col items-end gap-2 sm:absolute sm:right-3 sm:bottom-12 sm:m-0">
            <div id="office-notice-card" class="df-hud-surface w-full max-w-[300px] rounded-[10px] px-3.5 py-2.5 text-xs text-[#CBD5E1]">
                @php $n = $initialOfficeState['notices'] ?? ['approvals_count' => 0, 'awaiting_count' => 0, 'total' => 0]; @endphp
                @if (($n['total'] ?? 0) > 0)
                    <p id="notice-card-text" class="text-[#F4F4F5]">
                        Notice Board: <strong class="text-[#FBBF24]">{{ $n['approvals_count'] }}</strong> approval(s), <strong class="text-[#FB923C]">{{ $n['awaiting_count'] }}</strong> awaiting reply.
                    </p>
                    <a id="notice-card-link" href="{{ ($n['approvals_count'] ?? 0) > 0 ? route('approvals.index') : ($n['latest_question']['url'] ?? route('projects.index')) }}" class="mt-1.5 inline-block font-semibold text-[#FB923C] hover:underline">Open Notice Board</a>
                @else
                    <p id="notice-card-text" class="text-[#A1A1AA]">Notice Board is clear: nothing needs your approval right now.</p>
                    <a id="notice-card-link" href="{{ route('approvals.index') }}" class="mt-1 inline-block text-[11px] font-medium text-[#CBD5E1] hover:text-white hover:underline">Open Approval Center</a>
                @endif
            </div>

            <div class="flex flex-wrap items-center justify-end gap-1.5">
                <button
                    type="button"
                    id="team-chat-btn"
                    class="df-hud-surface inline-flex min-h-[38px] items-center gap-1.5 rounded-[10px] px-3 text-xs font-semibold text-[#F4F4F5] hover:border-[#FB923C]"
                >Team Chat &amp; Progress</button>
                <button
                    type="button"
                    id="status-update-btn"
                    class="df-hud-surface inline-flex min-h-[38px] items-center gap-1.5 rounded-[10px] px-3 text-xs font-semibold text-[#F4F4F5] hover:border-[#FB923C]"
                >Status update</button>
                <a
                    href="{{ route('communication.index') }}"
                    class="inline-flex min-h-[38px] items-center rounded-[10px] border border-[#343846] bg-[#181A22] px-3 text-xs font-semibold text-[#F4F4F5] hover:bg-[#222530]"
                >Meeting Room</a>
                <a
                    href="{{ route('crm.index') }}"
                    class="inline-flex min-h-[38px] items-center rounded-[10px] bg-[#FB923C] px-3 text-xs font-semibold text-[#09090B] hover:bg-[#F97316]"
                >Chat with CRM</a>
            </div>
        </div>

        {{-- Right Inspector Drawer (Fixed header + independent smooth scrollable body) --}}
        <aside
            id="office-inspector"
            aria-label="Selected office item details"
            class="df-hud-surface fixed inset-x-0 bottom-0 z-30 hidden max-h-[72dvh] flex-col overflow-hidden rounded-t-[12px] sm:inset-x-auto sm:top-[4.25rem] sm:right-3 sm:bottom-[10.5rem] sm:w-[356px] sm:max-h-[calc(100dvh-15.5rem)] sm:rounded-[10px]"
        >
            <div class="flex shrink-0 items-start justify-between gap-2 border-b border-[#272A34] px-5 pt-4 pb-3">
                <div class="min-w-0">
                    <p id="inspector-eyebrow" class="text-[11px] font-semibold text-[#A1A1AA]"></p>
                    <h2 id="inspector-title" class="truncate text-base font-bold text-[#F4F4F5]"></h2>
                </div>
                <button
                    type="button"
                    id="inspector-close-btn"
                    aria-label="Close details panel"
                    class="inline-flex min-h-[36px] min-w-[36px] items-center justify-center rounded-lg border border-[#343846] bg-[#181A22] text-[#A1A1AA] hover:text-white"
                >
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
            <div id="inspector-body" class="df-scroll min-h-0 flex-1 overflow-y-auto overscroll-contain px-5 py-4 space-y-3 text-sm"></div>
        </aside>

        {{-- Footer Status Strip --}}
        <footer class="z-10 flex shrink-0 flex-wrap items-center justify-between gap-2 border-t border-[#272A34] bg-[#0D0E12] px-4 py-2 text-xs text-[#A1A1AA]">
            <div id="office-status-bar" class="flex flex-wrap items-center gap-3">
                <span>Working: <strong id="count-WORKING" class="text-[#4ADE80]">{{ $statusCounts['WORKING'] ?? 0 }}</strong></span>
                <span>Thinking: <strong id="count-THINKING" class="text-[#FBBF24]">{{ $statusCounts['THINKING'] ?? 0 }}</strong></span>
                <span>Communicating: <strong id="count-COMMUNICATING" class="text-[#93C5FD]">{{ $statusCounts['COMMUNICATING'] ?? 0 }}</strong></span>
                <span>Reviewing: <strong id="count-REVIEWING" class="text-[#FB923C]">{{ $statusCounts['REVIEWING'] ?? 0 }}</strong></span>
                <span>Idle: <strong id="count-IDLE" class="text-[#CBD5E1]">{{ $statusCounts['IDLE'] ?? 0 }}</strong></span>
                <span>Error: <strong id="count-ERROR" class="text-[#F87171]">{{ $statusCounts['ERROR'] ?? 0 }}</strong></span>
                <span>Offline: <strong id="count-OFFLINE" class="text-[#A1A1AA]">{{ $statusCounts['OFFLINE'] ?? 0 }}</strong></span>
            </div>
            <p id="office-sync-status" class="text-[11px] text-[#A1A1AA]">{{ $activeMeeting ? 'Active meeting: '.$activeMeeting->title : 'Live state synchronized from backend' }}</p>
        </footer>
    </section>

    @push('scripts')
    <script>
        (function () {
            let state = @json($initialOfficeState);
            let sceneHandle = null;
            let pollTimer = null;

            const wrap3d = document.getElementById('office-3d-wrap');
            const canvasHost = document.getElementById('office-canvas');
            const fallback2d = document.getElementById('office-2d-fallback');
            const fallbackReason = document.getElementById('office-fallback-reason');
            const tooltip = document.getElementById('office-hover-tooltip');
            const inspector = document.getElementById('office-inspector');
            const inspectorEyebrow = document.getElementById('inspector-eyebrow');
            const inspectorTitle = document.getElementById('inspector-title');
            const inspectorBody = document.getElementById('inspector-body');
            const syncStatus = document.getElementById('office-sync-status');

            const mode3dBtn = document.getElementById('mode-3d-btn');
            const mode2dBtn = document.getElementById('mode-2d-btn');
            const resetBtn = document.getElementById('reset-camera-btn');
            const labelsChk = document.getElementById('toggle-labels-checkbox');
            const idleChk = document.getElementById('toggle-idle-life-checkbox');
            const liftBtn = document.getElementById('lift-toggle-btn');
            const liftMenu = document.getElementById('lift-menu');
            const settingsBtn = document.getElementById('scene-settings-btn');
            const settingsPanel = document.getElementById('scene-settings-panel');

            function escapeHtml(str) {
                const div = document.createElement('div');
                div.textContent = str == null ? '' : String(str);
                return div.innerHTML;
            }

            function openInspector() {
                inspector.classList.remove('hidden');
                inspector.classList.add('flex');
                inspectorBody.scrollTop = 0;
            }

            function closeInspector() {
                inspector.classList.add('hidden');
                inspector.classList.remove('flex');
            }

            // Prevent mouse wheel / touch scroll inside the drawer from zooming the 3D camera.
            inspector.addEventListener('wheel', (e) => e.stopPropagation(), { passive: true });
            inspector.addEventListener('pointerdown', (e) => e.stopPropagation());

            function renderAgentInspector(agent) {
                inspectorEyebrow.textContent = `${agent.code} / ${agent.department || 'Department'}`;
                inspectorTitle.textContent = agent.name;
                const tools = (agent.tools || []).map((t) => `<span class="inline-block rounded-md border border-[#343846] bg-[#181A22] px-2 py-0.5 text-[11px] text-[#CBD5E1]">${escapeHtml(t.name)} (L${t.level})</span>`).join(' ');
                const taskHtml = agent.active_task
                    ? `<p class="font-medium text-[#F4F4F5]">${escapeHtml(agent.active_task.code)}: ${escapeHtml(agent.active_task.title)}</p>`
                    : `<p class="text-[#A1A1AA]">No active task assigned.</p>`;

                const locLabels = {
                    desk: agent.room_label,
                    meeting_room: 'Meeting Room Table',
                    server_room: 'Server Room (Saving Data)',
                    design_board: 'Design Board (Sketching)',
                };
                const locationText = locLabels[agent.activity_location] || agent.room_label;
                const noteHtml = agent.activity_note
                    ? `<p class="mt-1 rounded border border-[#272A34] bg-[#0D0E12] px-2 py-1 text-[11px] text-[#FB923C]">${escapeHtml(agent.activity_note)}</p>`
                    : '';

                inspectorBody.innerHTML = `
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div>
                            <p class="text-[#A1A1AA]">Status</p>
                            <p class="mt-0.5 font-semibold text-[#F4F4F5]">${escapeHtml(agent.status_label || agent.status)} (${Number(agent.today_completed || 0)} today)</p>
                        </div>
                        <div>
                            <p class="text-[#A1A1AA]">Location</p>
                            <p class="mt-0.5 font-semibold text-[#F4F4F5]">${escapeHtml(locationText)}</p>
                        </div>
                    </div>
                    ${noteHtml}
                    <div>
                        <p class="text-xs text-[#A1A1AA]">Model Configuration</p>
                        <p class="mt-0.5 font-mono text-xs text-[#FB923C]">${escapeHtml(agent.model_name || 'Unassigned')}</p>
                        <p class="text-[11px] text-[#A1A1AA]">${escapeHtml(agent.provider_name || 'No provider configured')}</p>
                    </div>
                    <div>
                        <p class="text-xs text-[#A1A1AA]">Active Task</p>
                        <div class="mt-0.5 text-xs">${taskHtml}</div>
                    </div>
                    <div>
                        <p class="text-xs text-[#A1A1AA]">Workspace Path</p>
                        <p class="mt-0.5 break-all font-mono text-[11px] text-[#CBD5E1]">${escapeHtml(agent.workspace_path || 'Not provisioned')}</p>
                    </div>
                    <div>
                        <p class="mb-1 text-xs text-[#A1A1AA]">Assigned Tools</p>
                        <div class="flex flex-wrap gap-1">${tools || '<span class="text-xs text-[#A1A1AA]">None</span>'}</div>
                    </div>
                    <div class="pt-2 flex flex-col gap-2">
                        <a href="${escapeHtml(agent.profile_url)}" class="inline-flex min-h-[42px] w-full items-center justify-center rounded-lg bg-[#FB923C] px-4 text-xs font-semibold text-[#09090B] hover:bg-[#F97316]">Watch Live Work &amp; Output</a>
                        ${agent.slug === 'ui-ux-designer' ? `<a href="{{ route('design-board.index') }}" class="inline-flex min-h-[38px] w-full items-center justify-center rounded-lg border border-[#343846] bg-[#181A22] px-4 text-xs font-semibold text-[#F4F4F5] hover:bg-[#222530]">Open Design Board</a>` : ''}
                    </div>
                `;
                openInspector();
            }

            function renderFacilityInspector(facility) {
                inspectorEyebrow.textContent = 'Shared Facility';
                inspectorTitle.textContent = facility.name;
                inspectorBody.innerHTML = `
                    <p class="text-xs leading-relaxed text-[#CBD5E1]">${escapeHtml(facility.description)}</p>
                    <div class="pt-2">
                        <a href="${escapeHtml(facility.url)}" class="inline-flex min-h-[42px] w-full items-center justify-center rounded-lg bg-[#FB923C] px-4 text-xs font-semibold text-[#09090B] hover:bg-[#F97316]">Open ${escapeHtml(facility.name)}</a>
                    </div>
                `;
                openInspector();
            }

            function renderStatusUpdateDrawer() {
                inspectorEyebrow.textContent = 'Live Office Readout';
                inspectorTitle.textContent = 'Status Update & ETA';
                const rows = (state.agents || []).map((a) => {
                    const taskLine = a.active_task
                        ? `${escapeHtml(a.active_task.code)}: ${escapeHtml(a.active_task.title)}`
                        : (a.activity_note ? escapeHtml(a.activity_note) : 'Standing by at desk.');
                    const active = ['WORKING', 'THINKING', 'REVIEWING', 'COMMUNICATING'].includes(a.status);
                    const pct = Number(a.progress_pct || 0);
                    const etaTxt = a.is_over_avg ? `${Number(a.elapsed_seconds || 0)}s elapsed` : `ETA ~${escapeHtml(a.eta_label || '25s')}`;
                    const barHtml = active ? `
                        <div class="mt-2 h-1.5 w-full overflow-hidden rounded-full bg-[#272A34]">
                            <div class="h-full rounded-full bg-[#FB923C]" style="width:${Math.max(8, pct)}%"></div>
                        </div>
                        <p class="mt-1 font-mono text-[10px] text-[#FB923C]">${pct}% | ${etaTxt}</p>
                    ` : '';
                    return `
                        <div class="rounded-lg border border-[#272A34] bg-[#121318] p-2.5 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <a href="${escapeHtml(a.profile_url)}" class="font-bold text-[#F4F4F5] hover:text-[#FB923C]">${escapeHtml(a.name.replace(' Agent', ''))}</a>
                                <span class="font-mono text-[10px] text-[#A1A1AA]">${escapeHtml(a.status)} | ${Number(a.today_completed || 0)} today</span>
                            </div>
                            <p class="mt-1 text-[11px] text-[#CBD5E1]">${taskLine}</p>
                            ${barHtml}
                        </div>
                    `;
                }).join('');
                inspectorBody.innerHTML = `<div class="space-y-2">${rows}</div>`;
                openInspector();
            }

            function renderTeamChatDrawer() {
                inspectorEyebrow.textContent = 'Live Team Progress & Conversations';
                inspectorTitle.textContent = 'Team Chat & Progress';
                const projectsHtml = (state.projects || []).slice(0, 3).map((p) => `
                    <a href="${escapeHtml(p.url)}" class="block rounded-lg border border-[#272A34] bg-[#121318] p-2.5 hover:border-[#FB923C]">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-bold text-[#F4F4F5] truncate">${escapeHtml(p.code)} · ${escapeHtml(p.name)}</span>
                            <span class="shrink-0 font-mono text-[10px] text-[#FB923C]">${Number(p.progress_pct || 0)}%</span>
                        </div>
                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-[#272A34]">
                            <div class="h-full rounded-full bg-[#4ADE80]" style="width:${Number(p.progress_pct || 0)}%"></div>
                        </div>
                        <p class="mt-1 font-mono text-[10px] text-[#A1A1AA]">Phase ${p.phase}/13 · ${p.completed_tasks}/${p.total_tasks} tasks · ${Number(p.progress_pct || 0) >= 100 ? 'Complete' : 'ETA ~' + escapeHtml(p.eta_label || '-')}</p>
                    </a>
                `).join('') || '<p class="text-xs text-[#A1A1AA]">No projects yet.</p>';

                const chatHtml = (state.recent_handoffs || []).map((m) => `
                    <div class="rounded-lg border border-[#272A34] bg-[#121318] p-2.5 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-[#F4F4F5]">${escapeHtml(m.from_name || m.from_slug)} &rarr; ${escapeHtml(m.to_name || m.to_slug)}</span>
                            <span class="shrink-0 rounded bg-[#1E2028] px-1.5 py-0.5 font-mono text-[9px] text-[#93C5FD]">${m.location === 'garden' ? 'Garden' : 'Meeting Room'}</span>
                        </div>
                        <p class="mt-1 text-[11px] leading-relaxed text-[#CBD5E1]">${escapeHtml(m.message || m.event_type)}</p>
                        <p class="mt-1 font-mono text-[9.5px] text-[#A1A1AA]">${escapeHtml(m.project_code || '')} · ${escapeHtml(m.time_ago || '')}</p>
                    </div>
                `).join('') || '<p class="text-xs text-[#A1A1AA]">No inter-agent messages yet.</p>';

                inspectorBody.innerHTML = `
                    <div class="space-y-2">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-[#A1A1AA]">Project Progress &amp; ETA</p>
                        ${projectsHtml}
                    </div>
                    <div class="mt-4 space-y-2 border-t border-[#272A34] pt-3">
                        <p class="text-[11px] font-semibold uppercase tracking-wide text-[#A1A1AA]">What Agents Are Discussing</p>
                        ${chatHtml}
                    </div>
                `;
                openInspector();
            }

            function updateNoticeCard(notices) {
                const badge = document.getElementById('lift-notice-badge');
                const text = document.getElementById('notice-card-text');
                const link = document.getElementById('notice-card-link');
                const total = Number(notices?.total || 0);
                if (badge) {
                    badge.textContent = String(total);
                    badge.classList.toggle('hidden', total === 0);
                }
                if (text) {
                    text.innerHTML = total > 0
                        ? `Notice Board: <strong class="text-[#FBBF24]">${Number(notices.approvals_count || 0)}</strong> approval(s), <strong class="text-[#FB923C]">${Number(notices.awaiting_count || 0)}</strong> awaiting reply.`
                        : 'Notice Board is clear: nothing needs your approval right now.';
                }
                if (link) {
                    if (Number(notices?.approvals_count || 0) > 0) {
                        link.href = '{{ route('approvals.index') }}';
                        link.textContent = 'Open Notice Board';
                    } else if (notices?.latest_question?.url) {
                        link.href = notices.latest_question.url;
                        link.textContent = `Answer ${notices.latest_question.code}`;
                    } else {
                        link.href = '{{ route('approvals.index') }}';
                        link.textContent = 'Open Approval Center';
                    }
                }
            }

            function setActivePreset(name) {
                document.querySelectorAll('.preset-btn').forEach((b) => {
                    const active = b.dataset.preset === name;
                    b.setAttribute('aria-pressed', active ? 'true' : 'false');
                    b.className = active
                        ? 'preset-btn min-h-[36px] rounded-lg bg-[#FFFFFF] px-3 text-xs font-semibold text-[#09090B]'
                        : 'preset-btn min-h-[36px] rounded-lg px-2.5 text-xs font-medium text-[#CBD5E1] hover:bg-[#1E2028] hover:text-white';
                });
            }

            function setMode(mode, reason = null) {
                const use3d = mode === '3d';
                wrap3d.classList.toggle('hidden', !use3d);
                fallback2d.classList.toggle('hidden', use3d);
                mode3dBtn.setAttribute('aria-pressed', use3d ? 'true' : 'false');
                mode2dBtn.setAttribute('aria-pressed', use3d ? 'false' : 'true');
                mode3dBtn.className = use3d
                    ? 'min-h-[34px] flex-1 rounded-lg bg-[#FFFFFF] px-2 font-semibold text-[#09090B]'
                    : 'min-h-[34px] flex-1 rounded-lg border border-[#343846] bg-[#181A22] px-2 font-medium text-[#F4F4F5] hover:bg-[#222530]';
                mode2dBtn.className = !use3d
                    ? 'min-h-[34px] flex-1 rounded-lg bg-[#FFFFFF] px-2 font-semibold text-[#09090B]'
                    : 'min-h-[34px] flex-1 rounded-lg border border-[#343846] bg-[#181A22] px-2 font-medium text-[#F4F4F5] hover:bg-[#222530]';

                if (reason) {
                    fallbackReason.textContent = `2D fallback active: ${reason}`;
                    fallbackReason.classList.remove('hidden');
                }
            }

            async function mount3D() {
                if (!window.DevForgeOffice) {
                    setMode('2d', '3D module did not load yet.');
                    return;
                }
                const result = await window.DevForgeOffice.mount(canvasHost, state, {
                    onSelectAgent: renderAgentInspector,
                    onSelectFacility: renderFacilityInspector,
                    onHover: (hit, event) => {
                        if (!hit) {
                            tooltip.classList.add('hidden');
                            return;
                        }
                        tooltip.textContent = hit.kind === 'agent'
                            ? `${hit.data.name} (${hit.data.status_label})`
                            : `${hit.data.name}`;
                        tooltip.style.left = `${event.clientX + 12}px`;
                        tooltip.style.top = `${event.clientY + 12}px`;
                        tooltip.classList.remove('hidden');
                    },
                });
                if (result.ok) {
                    sceneHandle = result.instance;
                    setMode('3d');
                } else {
                    setMode('2d', result.reason);
                }
            }

            function updateCounts(counts) {
                for (const [k, v] of Object.entries(counts || {})) {
                    const el = document.getElementById(`count-${k}`);
                    if (el) el.textContent = String(v);
                }
            }

            async function pollState() {
                try {
                    const res = await fetch('{{ route('api.office.state') }}', { headers: { Accept: 'application/json' } });
                    if (!res.ok) throw new Error(`HTTP ${res.status}`);
                    const next = await res.json();
                    state = next;
                    updateCounts(next.status_counts);
                    updateNoticeCard(next.notices);
                    sceneHandle?.applyStateUpdate(next);
                    syncStatus.textContent = next.active_meeting
                        ? `Active meeting: ${next.active_meeting.title} (${(next.active_meeting.participant_slugs || []).length} agents)`
                        : `Synced ${new Date(next.timestamp).toLocaleTimeString()}`;
                } catch {
                    syncStatus.textContent = 'Sync delayed: unable to refresh status';
                }
            }

            document.querySelectorAll('.preset-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const preset = btn.dataset.preset;
                    setActivePreset(preset);
                    sceneHandle?.setCameraPreset(preset);
                });
            });
            resetBtn.addEventListener('click', () => {
                setActivePreset('overview');
                sceneHandle?.resetCamera();
            });

            liftBtn.addEventListener('click', () => {
                const open = liftMenu.classList.toggle('hidden') === false;
                liftBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            liftMenu.querySelector('[data-lift-floor="lobby"]')?.addEventListener('click', () => {
                liftMenu.classList.add('hidden');
                liftBtn.setAttribute('aria-expanded', 'false');
                setActivePreset('lobby');
                sceneHandle?.setCameraPreset('lobby');
            });

            settingsBtn.addEventListener('click', () => {
                const open = settingsPanel.classList.toggle('hidden') === false;
                settingsBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            labelsChk.addEventListener('change', () => sceneHandle?.setLabelsVisible(labelsChk.checked));
            idleChk.addEventListener('change', () => sceneHandle?.setIdleLifeEnabled(idleChk.checked));
            mode3dBtn.addEventListener('click', () => {
                if (!sceneHandle) mount3D();
                else setMode('3d');
            });
            mode2dBtn.addEventListener('click', () => setMode('2d'));

            document.getElementById('team-chat-btn').addEventListener('click', renderTeamChatDrawer);
            document.getElementById('status-update-btn').addEventListener('click', renderStatusUpdateDrawer);
            document.getElementById('inspector-close-btn').addEventListener('click', closeInspector);
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    closeInspector();
                    liftMenu.classList.add('hidden');
                    liftBtn.setAttribute('aria-expanded', 'false');
                    settingsPanel.classList.add('hidden');
                    settingsBtn.setAttribute('aria-expanded', 'false');
                }
            });

            document.querySelectorAll('.dept-filter-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const zone = btn.dataset.zone;
                    document.querySelectorAll('.dept-filter-btn').forEach((b) => {
                        const active = b === btn;
                        b.setAttribute('aria-pressed', active ? 'true' : 'false');
                        b.className = active
                            ? 'dept-filter-btn min-h-[30px] rounded-md bg-[#FB923C] px-2 text-[11px] font-semibold text-[#09090B]'
                            : 'dept-filter-btn min-h-[30px] rounded-md border border-[#272A34] bg-[#121318] px-2 text-[11px] font-medium text-[#CBD5E1] hover:bg-[#1E2028]';
                    });
                    sceneHandle?.focusDepartment(zone);
                });
            });

            document.querySelectorAll('[data-fallback-agent]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const agent = (state.agents || []).find((a) => a.slug === btn.dataset.fallbackAgent);
                    if (agent) renderAgentInspector(agent);
                });
            });

            if (document.readyState === 'complete') {
                mount3D();
            } else {
                window.addEventListener('load', mount3D, { once: true });
            }

            pollTimer = setInterval(pollState, 12000);
            window.addEventListener('beforeunload', () => {
                if (pollTimer) clearInterval(pollTimer);
                sceneHandle?.dispose();
            });
        })();
    </script>
    @endpush
</x-layouts.app>
