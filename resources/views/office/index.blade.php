<x-layouts.app title="Virtual Office" :full-bleed="true">
    <section
        id="office-root"
        aria-label="DEVFORGE AI Virtual Office"
        class="relative flex h-[calc(100dvh-3.5rem)] min-h-[540px] w-full flex-col overflow-hidden bg-[#09090B]"
    >
        <h1 class="sr-only">DEVFORGE AI Dark Isometric Virtual Office</h1>

        <div class="df-hud-surface z-10 m-3 flex flex-wrap items-center justify-between gap-2 rounded-[10px] px-3 py-2 sm:absolute sm:top-0 sm:left-0 sm:right-0">
            <div class="flex flex-wrap items-center gap-1.5">
                <button
                    type="button"
                    id="mode-3d-btn"
                    aria-pressed="true"
                    class="min-h-[38px] rounded-lg bg-[#FFFFFF] px-3 text-xs font-semibold text-[#09090B]"
                >3D Office</button>
                <button
                    type="button"
                    id="mode-2d-btn"
                    aria-pressed="false"
                    class="min-h-[38px] rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs font-medium text-[#F4F4F5] hover:bg-[#222530]"
                >2D Map</button>
                <button
                    type="button"
                    id="reset-camera-btn"
                    class="min-h-[38px] rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs font-medium text-[#F4F4F5] hover:bg-[#222530]"
                >Reset Camera</button>
                <button
                    type="button"
                    id="toggle-labels-btn"
                    aria-pressed="true"
                    class="min-h-[38px] rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs font-medium text-[#F4F4F5] hover:bg-[#222530]"
                >Hide Labels</button>
            </div>

            <div class="flex items-center gap-1 overflow-x-auto pb-0.5 sm:pb-0" role="group" aria-label="Filter by department">
                <button type="button" data-zone="all" aria-pressed="true" class="dept-filter-btn min-h-[36px] shrink-0 rounded-md bg-[#FB923C] px-2.5 text-xs font-semibold text-[#09090B]">All</button>
                @foreach ($departments as $dept)
                    <button
                        type="button"
                        data-zone="{{ $dept->slug }}"
                        aria-pressed="false"
                        class="dept-filter-btn min-h-[36px] shrink-0 rounded-md border border-[#272A34] bg-[#121318] px-2.5 text-xs font-medium text-[#CBD5E1] hover:bg-[#1E2028]"
                    >{{ $dept->name }}</button>
                @endforeach
            </div>
        </div>

        <div id="office-3d-wrap" class="relative flex-1 min-h-0">
            <div id="office-canvas" class="h-full w-full" role="img" aria-label="Interactive 3D dark isometric office containing 12 retro-robot AI employee rooms and 9 shared facilities"></div>
            <div
                id="office-hover-tooltip"
                class="pointer-events-none fixed z-30 hidden rounded-md border border-[#343846] bg-[#181A22] px-2.5 py-1.5 text-xs font-medium text-[#F4F4F5] shadow-lg"
            ></div>
        </div>

        <div id="office-2d-fallback" class="hidden flex-1 overflow-y-auto px-4 py-4 sm:pt-20 sm:pb-16">
            <p id="office-fallback-reason" class="mb-4 hidden rounded-lg border border-[#78350F] bg-[#271705] px-3 py-2 text-xs text-[#FBBF24]"></p>

            <div class="mb-6">
                <h2 class="mb-2.5 text-xs font-semibold tracking-wide text-[#A1A1AA]">12 AI Employee Workstations</h2>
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

        <aside
            id="office-inspector"
            aria-label="Selected office item details"
            class="df-hud-surface fixed inset-x-0 bottom-0 z-20 hidden max-h-[68dvh] overflow-y-auto rounded-t-[12px] p-5 sm:inset-x-auto sm:top-20 sm:right-3 sm:bottom-14 sm:w-[340px] sm:max-h-none sm:rounded-[10px]"
        >
            <div class="flex items-start justify-between gap-2 border-b border-[#272A34] pb-3">
                <div class="min-w-0">
                    <p id="inspector-eyebrow" class="text-[11px] font-semibold text-[#A1A1AA]"></p>
                    <h2 id="inspector-title" class="truncate text-base font-bold text-[#F4F4F5]"></h2>
                </div>
                <button
                    type="button"
                    id="inspector-close-btn"
                    aria-label="Close details panel"
                    class="inline-flex min-h-[38px] min-w-[38px] items-center justify-center rounded-lg border border-[#343846] bg-[#181A22] text-[#A1A1AA] hover:text-white"
                >
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
                </button>
            </div>
            <div id="inspector-body" class="mt-4 space-y-3 text-sm"></div>
        </aside>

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
            let labelsVisible = true;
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
            const labelsBtn = document.getElementById('toggle-labels-btn');

            function escapeHtml(str) {
                const div = document.createElement('div');
                div.textContent = str == null ? '' : String(str);
                return div.innerHTML;
            }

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
                            <p class="mt-0.5 font-semibold text-[#F4F4F5]">${escapeHtml(agent.status_label || agent.status)}</p>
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
                    <div class="pt-2">
                        <a href="${escapeHtml(agent.profile_url)}" class="inline-flex min-h-[42px] w-full items-center justify-center rounded-lg bg-[#FFFFFF] px-4 text-xs font-semibold text-[#09090B] hover:bg-[#E4E4E7]">Open Employee Profile</a>
                    </div>
                `;
                inspector.classList.remove('hidden');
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
                inspector.classList.remove('hidden');
            }

            function setMode(mode, reason = null) {
                const use3d = mode === '3d';
                wrap3d.classList.toggle('hidden', !use3d);
                fallback2d.classList.toggle('hidden', use3d);
                mode3dBtn.setAttribute('aria-pressed', use3d ? 'true' : 'false');
                mode2dBtn.setAttribute('aria-pressed', use3d ? 'false' : 'true');
                mode3dBtn.className = use3d
                    ? 'min-h-[38px] rounded-lg bg-[#FFFFFF] px-3 text-xs font-semibold text-[#09090B]'
                    : 'min-h-[38px] rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs font-medium text-[#F4F4F5] hover:bg-[#222530]';
                mode2dBtn.className = !use3d
                    ? 'min-h-[38px] rounded-lg bg-[#FFFFFF] px-3 text-xs font-semibold text-[#09090B]'
                    : 'min-h-[38px] rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs font-medium text-[#F4F4F5] hover:bg-[#222530]';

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
                    sceneHandle?.applyStateUpdate(next);
                    syncStatus.textContent = next.active_meeting
                        ? `Active meeting: ${next.active_meeting.title} (${(next.active_meeting.participant_slugs || []).length} agents)`
                        : `Synced ${new Date(next.timestamp).toLocaleTimeString()}`;
                } catch {
                    syncStatus.textContent = 'Sync delayed: unable to refresh status';
                }
            }

            mode3dBtn.addEventListener('click', () => {
                if (!sceneHandle) mount3D();
                else setMode('3d');
            });
            mode2dBtn.addEventListener('click', () => setMode('2d'));
            resetBtn.addEventListener('click', () => sceneHandle?.resetCamera());
            labelsBtn.addEventListener('click', () => {
                labelsVisible = !labelsVisible;
                labelsBtn.setAttribute('aria-pressed', labelsVisible ? 'true' : 'false');
                labelsBtn.textContent = labelsVisible ? 'Hide Labels' : 'Show Labels';
                sceneHandle?.setLabelsVisible(labelsVisible);
            });

            document.getElementById('inspector-close-btn').addEventListener('click', () => inspector.classList.add('hidden'));
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') inspector.classList.add('hidden');
            });

            document.querySelectorAll('.dept-filter-btn').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const zone = btn.dataset.zone;
                    document.querySelectorAll('.dept-filter-btn').forEach((b) => {
                        const active = b === btn;
                        b.setAttribute('aria-pressed', active ? 'true' : 'false');
                        b.className = active
                            ? 'dept-filter-btn min-h-[36px] shrink-0 rounded-md bg-[#FB923C] px-2.5 text-xs font-semibold text-[#09090B]'
                            : 'dept-filter-btn min-h-[36px] shrink-0 rounded-md border border-[#272A34] bg-[#121318] px-2.5 text-xs font-medium text-[#CBD5E1] hover:bg-[#1E2028]';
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

            pollTimer = setInterval(pollState, 15000);
            window.addEventListener('beforeunload', () => {
                if (pollTimer) clearInterval(pollTimer);
                sceneHandle?.dispose();
            });
        })();
    </script>
    @endpush
</x-layouts.app>
