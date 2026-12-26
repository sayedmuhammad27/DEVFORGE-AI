<x-layouts.app :title="$agent->name">
    <x-page-header :title="$agent->name" :description="$agent->code.' / '.$agent->role_title.' / '.$agent->department?->name.' Department'">
        <x-slot:actions>
            <x-status-badge :variant="$agent->status->badgeVariant()" :dot="true">{{ $agent->status->label() }}</x-status-badge>
            <x-button variant="secondary" :href="route('employees.index')">All Employees</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2 min-w-0">
            <x-panel :accent="true" class="p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold text-[#F4F4F5]">Live Work View</h2>
                        <p id="live-status-line" class="mt-0.5 text-xs text-[#A1A1AA]">Connecting to live agent runtime...</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span id="live-badge" class="inline-flex items-center gap-1.5 rounded-full border border-[#343846] bg-[#181A22] px-2.5 py-1 font-mono text-[10px] font-semibold text-[#CBD5E1]">
                            <span id="live-dot" class="h-2 w-2 rounded-full bg-[#A1A1AA]" aria-hidden="true"></span>
                            <span id="live-badge-text">{{ $agent->status->label() }}</span>
                        </span>
                        <button type="button" id="live-copy-btn" class="min-h-[32px] rounded-md border border-[#343846] bg-[#181A22] px-2.5 text-[11px] font-medium text-[#F4F4F5] hover:border-[#FB923C]">Copy Output</button>
                    </div>
                </div>

                @if ($agent->slug === 'ui-ux-designer')
                    <div id="live-design-box" class="mt-3 hidden rounded-lg border border-[#272A34] bg-[#0D0E12] p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                            <p id="live-design-title" class="text-xs font-semibold text-[#F4F4F5]"></p>
                            <a id="live-design-link" href="{{ route('design-board.index') }}" class="text-[11px] font-medium text-[#FB923C] hover:underline">Open Design Board</a>
                        </div>
                        <div id="live-design-media" class="overflow-hidden rounded border border-[#272A34] bg-[#09090B]"></div>
                        <p id="live-design-summary" class="mt-2 text-xs text-[#CBD5E1]"></p>
                    </div>
                @endif

                <div class="mt-3 rounded-lg border border-[#272A34] bg-[#09090B]">
                    <div class="flex items-center justify-between border-b border-[#272A34] px-3 py-1.5 font-mono text-[10px] text-[#A1A1AA]">
                        <span id="live-run-meta">Waiting for execution run...</span>
                        <span id="live-project-links" class="flex items-center gap-2"></span>
                    </div>
                    <pre id="live-output-pre" aria-live="polite" class="max-h-[400px] overflow-auto p-3.5 font-mono text-xs leading-relaxed text-[#E4E4E7] whitespace-pre-wrap">No live output yet. Assign a task or send a request in Telegram to watch this agent work in real time.</pre>
                </div>

                <div id="live-files-wrap" class="mt-3 hidden">
                    <p class="mb-1.5 text-xs font-semibold text-[#F4F4F5]">Project Code Files (click to inspect)</p>
                    <div id="live-files-list" class="flex flex-wrap gap-1.5"></div>
                    <pre id="live-file-viewer" class="mt-2 hidden max-h-[320px] overflow-auto rounded-lg border border-[#272A34] bg-[#09090B] p-3 font-mono text-[11px] text-[#CBD5E1] whitespace-pre-wrap"></pre>
                </div>

                <div class="mt-3 border-t border-[#272A34] pt-3">
                    <p class="mb-1.5 text-xs font-semibold text-[#F4F4F5]">Recent Team Handoffs &amp; Messages</p>
                    <ul id="live-messages-list" class="space-y-1.5 text-xs text-[#A1A1AA]">
                        <li>Loading message feed...</li>
                    </ul>
                </div>
            </x-panel>

            <x-panel class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">Role & Deliverables</h2>
                <p class="mt-2 text-sm text-[#CBD5E1]">{{ $agent->responsibilities }}</p>
                <p class="mt-3 text-xs text-[#A1A1AA]"><strong class="text-[#F4F4F5]">Deliverables:</strong> {{ $agent->deliverables }}</p>

                <div class="mt-4 border-t border-[#272A34] pt-4">
                    <h3 class="text-xs font-semibold text-[#A1A1AA]">System Instructions</h3>
                    <pre class="mt-1.5 overflow-x-auto rounded-lg border border-[#272A34] bg-[#09090B] p-3 font-mono text-xs text-[#CBD5E1] whitespace-pre-wrap">{{ $agent->system_prompt }}</pre>
                </div>
            </x-panel>

            <x-panel class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">Assigned Tools & Authorization Levels</h2>
                <div class="mt-3 overflow-x-auto">
                    <table class="w-full min-w-[420px] text-left text-xs">
                        <thead class="border-b border-[#272A34] text-[#A1A1AA]">
                            <tr>
                                <th class="py-2 pr-3">Tool</th>
                                <th class="py-2 pr-3">Category</th>
                                <th class="py-2 pr-3">Level</th>
                                <th class="py-2">Sandbox</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#272A34]">
                            @foreach ($agent->permissions as $permission)
                                <tr>
                                    <td class="py-2.5 pr-3 font-medium text-[#F4F4F5]">{{ $permission->tool?->name }}</td>
                                    <td class="py-2.5 pr-3 text-[#A1A1AA]">{{ $permission->tool?->category }}</td>
                                    <td class="py-2.5 pr-3">
                                        <x-status-badge :variant="$permission->authorization_level === 3 ? 'error' : ($permission->authorization_level === 2 ? 'thinking' : 'idle')">Level {{ $permission->authorization_level }}</x-status-badge>
                                    </td>
                                    <td class="py-2.5 text-[#A1A1AA]">{{ $permission->tool?->requires_sandbox ? 'Required' : 'Control plane' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-panel>

            <x-panel class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">Execution Logs</h2>
                @if ($agent->runs->isEmpty())
                    <p class="mt-2 text-xs text-[#A1A1AA]">No execution runs recorded yet. Trigger a project evaluation to see live logs.</p>
                @else
                    <div class="mt-3 overflow-x-auto">
                        <table class="w-full min-w-[480px] text-left text-xs">
                            <thead class="border-b border-[#272A34] text-[#A1A1AA]">
                                <tr>
                                    <th class="py-2 pr-3">Run</th>
                                    <th class="py-2 pr-3">Status</th>
                                    <th class="py-2 pr-3">Tokens</th>
                                    <th class="py-2 pr-3">Duration</th>
                                    <th class="py-2">Details</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#272A34]">
                                @foreach ($agent->runs as $run)
                                    <tr>
                                        <td class="py-2.5 pr-3 font-mono text-[#F4F4F5]">#{{ $run->id }}</td>
                                        <td class="py-2.5 pr-3">
                                            <x-status-badge :variant="$run->status === 'completed' ? 'working' : ($run->status === 'failed' ? 'error' : 'thinking')">{{ $run->status }}</x-status-badge>
                                        </td>
                                        <td class="py-2.5 pr-3 font-mono text-[#CBD5E1]">{{ number_format($run->tokens_used) }}</td>
                                        <td class="py-2.5 pr-3 font-mono text-[#CBD5E1]">{{ $run->duration_ms ? $run->duration_ms.' ms' : 'N/A' }}</td>
                                        <td class="py-2.5 text-[#A1A1AA]">{{ $run->error_message ?: mb_substr((string) $run->input_summary, 0, 80) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-panel>
        </div>

        <div class="space-y-6 min-w-0">
            <x-panel class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">Workspace & Status Control</h2>
                <dl class="mt-3 space-y-2 text-xs">
                    <div>
                        <dt class="text-[#A1A1AA]">Office Room</dt>
                        <dd class="font-medium text-[#F4F4F5]">{{ $agent->room_label }}</dd>
                    </div>
                    <div>
                        <dt class="text-[#A1A1AA]">Isolated Disk Path</dt>
                        <dd class="break-all font-mono text-[11px] text-[#CBD5E1]">{{ $agent->primaryWorkspace?->disk_path ?? 'Unassigned' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[#A1A1AA]">Active Task</dt>
                        <dd class="text-[#F4F4F5]">{{ $agent->activeTask ? $agent->activeTask->code.': '.$agent->activeTask->title : 'None' }}</dd>
                    </div>
                </dl>

                <form method="POST" action="{{ route('employees.status', $agent->slug) }}" class="mt-4 space-y-2 border-t border-[#272A34] pt-4">
                    @csrf
                    @method('PATCH')
                    <label for="agent-status" class="block text-xs font-medium text-[#F4F4F5]">Update runtime status</label>
                    <select id="agent-status" name="status" class="block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5]">
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected($agent->status === $status)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                    <x-button type="submit" variant="secondary" size="sm" class="w-full">Apply Status</x-button>
                </form>
            </x-panel>

            <x-panel class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">Model Assignment</h2>
                <form method="POST" action="{{ route('employees.model', $agent->slug) }}" class="mt-3 space-y-3">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="model_config_id" class="block text-xs font-medium text-[#F4F4F5]">Primary model</label>
                        <select id="model_config_id" name="model_config_id" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs text-[#F4F4F5]">
                            @foreach ($models as $m)
                                <option value="{{ $m->id }}" @selected($agent->model_config_id === $m->id)>{{ $m->name }} ({{ $m->provider?->name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="fallback_model_config_id" class="block text-xs font-medium text-[#F4F4F5]">Fallback model</label>
                        <select id="fallback_model_config_id" name="fallback_model_config_id" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs text-[#F4F4F5]">
                            <option value="">None</option>
                            @foreach ($models as $m)
                                <option value="{{ $m->id }}" @selected($agent->fallback_model_config_id === $m->id)>{{ $m->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-button type="submit" size="sm" class="w-full">Save Assignment</x-button>
                </form>
            </x-panel>

            <x-panel class="p-5">
                <h2 class="text-sm font-semibold text-[#F4F4F5]">Assigned Skills</h2>
                @if ($agent->skills->isEmpty())
                    <p class="mt-2 text-xs text-[#A1A1AA]">No specialized skills linked yet.</p>
                @else
                    <ul class="mt-2 space-y-2 text-xs">
                        @foreach ($agent->skills as $skill)
                            <li class="rounded-lg border border-[#272A34] bg-[#181A22] p-2.5">
                                <p class="font-semibold text-[#F4F4F5]">{{ $skill->name }}</p>
                                <p class="mt-0.5 text-[#A1A1AA]">{{ $skill->is_verified ? 'Verified locally' : 'Unverified' }}{{ $skill->is_mandatory ? ' / Mandatory' : '' }}</p>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </x-panel>
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const liveUrl = '{{ route('api.employees.live', $agent->slug) }}';
            const outputPre = document.getElementById('live-output-pre');
            const statusLine = document.getElementById('live-status-line');
            const badgeText = document.getElementById('live-badge-text');
            const dot = document.getElementById('live-dot');
            const runMeta = document.getElementById('live-run-meta');
            const projLinks = document.getElementById('live-project-links');
            const msgList = document.getElementById('live-messages-list');
            const filesWrap = document.getElementById('live-files-wrap');
            const filesList = document.getElementById('live-files-list');
            const fileViewer = document.getElementById('live-file-viewer');
            const copyBtn = document.getElementById('live-copy-btn');
            const designBox = document.getElementById('live-design-box');
            const designTitle = document.getElementById('live-design-title');
            const designMedia = document.getElementById('live-design-media');
            const designSummary = document.getElementById('live-design-summary');

            let activeProjectId = null;
            let timer = null;

            function esc(str) {
                const d = document.createElement('div');
                d.textContent = str == null ? '' : String(str);
                return d.innerHTML;
            }

            async function openProjectFile(projId, path) {
                fileViewer.classList.remove('hidden');
                fileViewer.textContent = `Loading ${path}...`;
                try {
                    const res = await fetch(`/api/projects/${projId}/files/content?path=${encodeURIComponent(path)}`, { headers: { Accept: 'application/json' } });
                    const data = await res.json();
                    fileViewer.textContent = data.ok ? `// FILE: ${data.path}\n\n${data.content}` : (data.error || 'Unable to load file.');
                } catch {
                    fileViewer.textContent = 'Failed to fetch file content.';
                }
            }

            function renderSvgWireframe(canvasData, title) {
                const cw = Number(canvasData?.canvas?.w || 640);
                const ch = Number(canvasData?.canvas?.h || 360);
                const palBg = canvasData?.palette?.bg || '#0B0C10';
                const palSurface = canvasData?.palette?.surface || '#161922';
                const palText = canvasData?.palette?.text || '#F4F4F5';
                const palAccent = canvasData?.palette?.accent || '#FB923C';
                const blocks = (canvasData?.blocks || []).map((b) => {
                    const fill = b.tone === 'accent' ? '#1E1B2E' : (b.tone === 'dark' ? '#121318' : palSurface);
                    const stroke = b.tone === 'accent' ? palAccent : '#343846';
                    return `<rect x="${Number(b.x)}" y="${Number(b.y)}" width="${Number(b.w)}" height="${Number(b.h)}" rx="8" fill="${esc(fill)}" stroke="${esc(stroke)}" stroke-width="1.5"/><text x="${Number(b.x) + 12}" y="${Number(b.y) + 24}" fill="${esc(palText)}" font-size="12" font-family="Plus Jakarta Sans, system-ui, sans-serif">${esc(b.label || '')}</text>`;
                }).join('');
                return `<svg viewBox="0 0 ${cw} ${ch}" width="${cw}" height="${ch}" class="h-auto w-full" role="img" aria-label="Wireframe ${esc(title)}"><rect x="0" y="0" width="${cw}" height="${ch}" fill="${esc(palBg)}"/>${blocks}</svg>`;
            }

            async function pollLive() {
                try {
                    const res = await fetch(liveUrl, { headers: { Accept: 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    const a = data.agent;
                    const r = data.latest_run;

                    badgeText.textContent = r?.is_streaming ? 'Streaming Live' : a.status_label;
                    const dotColor = r?.is_streaming || a.status === 'WORKING' ? '#4ADE80' : (a.status === 'THINKING' ? '#FBBF24' : (a.status === 'ERROR' ? '#F87171' : '#A1A1AA'));
                    dot.style.backgroundColor = dotColor;

                    const taskText = a.active_task ? `${a.active_task.code}: ${a.active_task.title}` : (a.activity_note || 'Standing by at desk');
                    const etaTxt = a.is_over_avg ? `over avg (${a.elapsed_seconds}s)` : `ETA ~${a.eta_label || '25s'}`;
                    statusLine.textContent = `${taskText} (${a.model || 'unassigned'}) | ${a.progress_pct || 0}% | ${etaTxt}`;

                    if (r) {
                        runMeta.textContent = `Run #${r.id} | ${r.status}${r.project_code ? ' | ' + r.project_code : ''} | ${r.tokens_used || 0} tok | ${r.duration_ms ? r.duration_ms + ' ms' : 'running...'}`;
                        const nextText = r.error ? `Error: ${r.error}` : (r.output || 'Waiting for first tokens...');
                        if (outputPre.textContent !== nextText) {
                            const nearBottom = outputPre.scrollTop + outputPre.clientHeight >= outputPre.scrollHeight - 40;
                            outputPre.textContent = nextText;
                            if (nearBottom || r.is_streaming) outputPre.scrollTop = outputPre.scrollHeight;
                        }
                    }

                    activeProjectId = data.active_project?.id || null;
                    if (data.active_project) {
                        const links = [`<a href="${esc(data.active_project.url)}" class="text-[#FB923C] hover:underline">${esc(data.active_project.code)}</a>`];
                        if (data.active_project.preview_url) {
                            links.push(`<a href="${esc(data.active_project.preview_url)}" class="rounded bg-[#FB923C] px-2 py-0.5 text-[10px] font-bold text-[#09090B]">Open Live Preview</a>`);
                        }
                        projLinks.innerHTML = links.join('');
                    } else {
                        projLinks.innerHTML = '';
                    }

                    if (designBox && data.latest_sketch) {
                        designBox.classList.remove('hidden');
                        designTitle.textContent = `${data.latest_sketch.title} v${data.latest_sketch.version} (${data.latest_sketch.source_mode})`;
                        designSummary.textContent = data.latest_sketch.summary || '';
                        designMedia.innerHTML = data.latest_sketch.png_url
                            ? `<img src="${esc(data.latest_sketch.png_url)}" alt="${esc(data.latest_sketch.title)}" class="h-auto w-full">`
                            : renderSvgWireframe(data.latest_sketch.canvas_data, data.latest_sketch.title);
                    }

                    const files = data.project_files || [];
                    if (activeProjectId && files.length > 0) {
                        filesWrap.classList.remove('hidden');
                        filesList.innerHTML = files.slice(0, 18).map((f) =>
                            `<button type="button" data-code-path="${esc(f.path)}" class="min-h-[30px] rounded-md border border-[#343846] bg-[#181A22] px-2.5 font-mono text-[11px] text-[#F4F4F5] hover:border-[#FB923C]">${esc(f.path)}</button>`
                        ).join('');
                        filesList.querySelectorAll('[data-code-path]').forEach((btn) => {
                            btn.addEventListener('click', () => openProjectFile(activeProjectId, btn.dataset.codePath));
                        });
                    } else {
                        filesWrap.classList.add('hidden');
                    }

                    const msgs = data.messages || [];
                    if (msgs.length === 0) {
                        msgList.innerHTML = '<li>No messages exchanged yet.</li>';
                    } else {
                        msgList.innerHTML = msgs.map((m) =>
                            `<li class="rounded-md border border-[#272A34] bg-[#121318] px-2.5 py-2"><div class="flex justify-between gap-2 text-[11px]"><strong class="text-[#F4F4F5]">${m.direction === 'out' ? 'To' : 'From'} ${esc(m.peer)}</strong><span class="font-mono text-[10px] text-[#A1A1AA]">${esc(m.event_type)} | ${esc(m.at || '')}</span></div><p class="mt-0.5 text-[11px] text-[#CBD5E1]">${esc(m.summary)}</p></li>`
                        ).join('');
                    }

                    const nextDelay = (r?.is_streaming || ['WORKING', 'THINKING', 'REVIEWING'].includes(a.status)) ? 2500 : 7500;
                    clearTimeout(timer);
                    timer = setTimeout(pollLive, nextDelay);
                } catch {
                    clearTimeout(timer);
                    timer = setTimeout(pollLive, 8000);
                }
            }

            copyBtn?.addEventListener('click', async () => {
                try {
                    await navigator.clipboard.writeText(outputPre.textContent || '');
                    copyBtn.textContent = 'Copied!';
                    setTimeout(() => { copyBtn.textContent = 'Copy Output'; }, 1400);
                } catch {
                    copyBtn.textContent = 'Select & copy';
                }
            });

            pollLive();
            window.addEventListener('beforeunload', () => clearTimeout(timer));
        })();
    </script>
    @endpush
</x-layouts.app>
