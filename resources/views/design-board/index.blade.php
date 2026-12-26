<x-layouts.app title="Design Board">
    <x-page-header
        title="Design Board (UI UX Pro Max + FigCraft)"
        description="Initial wireframe sketches drafted by the UI/UX Designer with direct Human Director revision feedback and UI UX Pro Max intelligence."
    >
        <x-slot:actions>
            <div class="flex flex-wrap items-center gap-2">
                <x-status-badge :variant="$installed ? 'working' : 'error'" :dot="true">{{ $installed ? 'UI UX Pro Max Ready' : 'UI UX Pro Max Missing' }}</x-status-badge>
                <x-status-badge :variant="($figcraftBinary || $figcraftMcpUrl !== '' || ($figcraftStatus['rpc_live'] ?? false)) ? 'working' : 'thinking'">
                    {{ ($figcraftStatus['rpc_live'] ?? false) ? 'FigCraft Live RPC (8765)' : ($figcraftBinary ? 'FigCraft CLI Ready (Local)' : ($figcraftMcpUrl !== '' ? 'FigCraft MCP Configured' : 'FigCraft External App Not Connected')) }}
                </x-status-badge>
            </div>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-1">
            <x-panel :accent="true" class="p-5">
                <h2 class="text-sm font-bold text-[#F4F4F5]">Draft Initial Sketch on Board</h2>
                <p class="mt-1 text-xs text-[#A1A1AA]">Moves the UI/UX Designer robot to the 3D Design Board and renders a live wireframe preview.</p>

                <form method="POST" action="{{ route('design-board.sketches.store') }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label for="sketch_project_id" class="block text-xs font-medium text-[#F4F4F5]">Project (optional)</label>
                        <select id="sketch_project_id" name="project_id" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5]">
                            <option value="">Standalone Draft</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}">{{ $project->code }}: {{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="sketch_title" class="block text-xs font-medium text-[#F4F4F5]">Sketch title</label>
                        <input id="sketch_title" name="title" type="text" placeholder="POS Checkout Wireframe" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5] placeholder:text-[#71717A]">
                    </div>
                    <div>
                        <label for="sketch_summary" class="block text-xs font-medium text-[#F4F4F5]">Layout notes</label>
                        <textarea id="sketch_summary" name="summary" rows="2" placeholder="Target flow, key screens, constraints..." class="mt-1 block w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 py-2 text-xs text-[#F4F4F5] placeholder:text-[#71717A]"></textarea>
                    </div>
                    <div>
                        <label for="figcraft_ref" class="block text-xs font-medium text-[#F4F4F5]">FigCraft file / link (optional)</label>
                        <input id="figcraft_ref" name="figcraft_ref" type="text" placeholder="designs/checkout.figcraft or MCP ref" class="mt-1 block min-h-[40px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 font-mono text-xs text-[#F4F4F5] placeholder:text-[#71717A]">
                    </div>
                    <label for="use_ai" class="flex min-h-[36px] items-center gap-2 text-xs text-[#F4F4F5]">
                        <input id="use_ai" name="use_ai" type="checkbox" value="1" class="h-4 w-4 accent-[#FB923C]">
                        <span>Generate project-specific wireframe with AI (follows UI UX Pro Max rules)</span>
                    </label>
                    <x-button type="submit" size="touch" class="w-full">Draw Initial Sketch</x-button>
                </form>

                <div class="mt-4 rounded-lg border border-[#272A34] bg-[#0D0E12] p-3 text-[11px] text-[#A1A1AA]">
                    <p class="font-semibold text-[#F4F4F5]">FigCraft Integration</p>
                    <p class="mt-1">UI/UX Designer uses FigCraft (<span class="font-mono text-[#CBD5E1]">storytold/figcraft</span> / <span class="font-mono text-[#CBD5E1]">getartcraft.com</span>) via MCP when installed locally. Configure <span class="font-mono text-[#FB923C]">FigCraft MCP URL</span> in <a href="{{ route('settings.index') }}" class="underline hover:text-white">Settings</a> or attach a <span class="font-mono">.figcraft</span> reference above.</p>
                </div>
            </x-panel>

            <x-panel class="p-5">
                <h2 class="text-sm font-bold text-[#F4F4F5]">Query UI UX Pro Max</h2>
                <p class="mt-1 text-xs text-[#A1A1AA]">Runs `scripts/search.py` locally with safe array arguments.</p>

                <form method="POST" action="{{ route('design-board.search') }}" class="mt-4 space-y-3">
                    @csrf
                    <div>
                        <label for="query" class="block text-xs font-medium text-[#F4F4F5]">Design query</label>
                        <input id="query" name="query" type="text" required value="{{ $searchQuery ?? '' }}" placeholder="dark obsidian dashboard" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5] placeholder:text-[#71717A]">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="domain" class="block text-xs font-medium text-[#F4F4F5]">Domain</label>
                            <select id="domain" name="domain" class="mt-1 block min-h-[40px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-2 text-xs text-[#F4F4F5]">
                                <option value="">Any</option>
                                @foreach (['style','color','typography','ux','chart','landing','product','icons'] as $d)
                                    <option value="{{ $d }}">{{ $d }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="stack" class="block text-xs font-medium text-[#F4F4F5]">Stack</label>
                            <select id="stack" name="stack" class="mt-1 block min-h-[40px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-2 text-xs text-[#F4F4F5]">
                                <option value="">Any</option>
                                @foreach (['laravel','threejs','html-tailwind','react','vue'] as $s)
                                    <option value="{{ $s }}">{{ $s }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <x-button type="submit" variant="secondary" size="touch" class="w-full">Run Skill Search</x-button>
                </form>
            </x-panel>
        </div>

        <div class="space-y-6 lg:col-span-2 min-w-0">
            <x-panel class="p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-[#F4F4F5]">Sketches &amp; Director Feedback ({{ $sketches->count() }})</h2>
                    <a href="{{ route('office.index') }}" class="text-xs font-medium text-[#FB923C] hover:underline">View live on 3D Design Board</a>
                </div>

                @if ($sketches->isEmpty())
                    <p class="mt-3 text-xs text-[#A1A1AA]">No sketches drafted yet. Submit the form on the left or tag <span class="font-mono text-[#F4F4F5]">@uiux wireframe ...</span> on Telegram.</p>
                @else
                    <div class="mt-4 space-y-5">
                        @foreach ($sketches as $sketch)
                            @php
                                $canvas = $sketch->canvas_data ?? [];
                                $cw = (int) data_get($canvas, 'canvas.w', 640);
                                $ch = (int) data_get($canvas, 'canvas.h', 360);
                                $blocks = (array) data_get($canvas, 'blocks', []);
                                $palBg = (string) data_get($canvas, 'palette.bg', '#0B0C10');
                                $palSurface = (string) data_get($canvas, 'palette.surface', '#161922');
                                $palText = (string) data_get($canvas, 'palette.text', '#E4E4E7');
                                $palAccent = (string) data_get($canvas, 'palette.accent', '#FB923C');
                                $palette = (array) data_get($canvas, 'palette', []);
                                $typography = (array) data_get($canvas, 'typography', []);
                                $components = (array) data_get($canvas, 'components', []);
                                $badgeVariant = match ($sketch->status) {
                                    'approved' => 'working',
                                    'revision_requested' => 'thinking',
                                    default => 'accent',
                                };
                            @endphp
                            <article class="rounded-xl border border-[#272A34] bg-[#0D0E12] p-4">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-bold text-[#F4F4F5]">{{ $sketch->title }} <span class="font-mono text-xs font-normal text-[#A1A1AA]">v{{ $sketch->version }}</span></p>
                                        <p class="mt-0.5 text-xs text-[#A1A1AA]">
                                            {{ $sketch->project ? $sketch->project->code.' / ' : '' }}{{ $sketch->source_mode === 'figcraft_local' ? 'Local FigCraft (.figcraft + PNG)' : ($sketch->source_mode === 'llm_ui_ux_pro_max' ? 'AI Wireframe (UI UX Pro Max rules)' : ($sketch->source_mode === 'wireframe_draft' ? 'Structural wireframe draft' : $sketch->source_mode)) }}
                                            @if ($sketch->figcraft_ref)
                                                / <span class="font-mono text-[#CBD5E1]">{{ $sketch->figcraft_ref }}</span>
                                            @endif
                                        </p>
                                    </div>
                                    <x-status-badge :variant="$badgeVariant">{{ str_replace('_', ' ', $sketch->status) }}</x-status-badge>
                                </div>

                                <div class="mt-3 overflow-hidden rounded-lg border border-[#272A34] bg-[#09090B]">
                                    @if (! empty($canvas['figcraft_png']))
                                        <img src="{{ route('design-board.sketches.png', $sketch) }}" width="{{ $cw }}" height="{{ $ch }}" alt="FigCraft rendered preview for {{ $sketch->title }}" class="h-auto w-full">
                                    @else
                                        <svg viewBox="0 0 {{ $cw }} {{ $ch }}" width="{{ $cw }}" height="{{ $ch }}" class="h-auto w-full" role="img" aria-label="Wireframe sketch for {{ $sketch->title }}">
                                            <rect x="0" y="0" width="{{ $cw }}" height="{{ $ch }}" fill="{{ $palBg }}"/>
                                            @foreach ($blocks as $b)
                                                @php
                                                    $fill = ($b['tone'] ?? 'panel') === 'accent' ? '#1E1B2E' : (($b['tone'] ?? 'panel') === 'dark' ? '#121318' : $palSurface);
                                                    $stroke = ($b['tone'] ?? 'panel') === 'accent' ? $palAccent : '#343846';
                                                @endphp
                                                <rect x="{{ (int) $b['x'] }}" y="{{ (int) $b['y'] }}" width="{{ (int) $b['w'] }}" height="{{ (int) $b['h'] }}" rx="8" fill="{{ $fill }}" stroke="{{ $stroke }}" stroke-width="1.5"/>
                                                <text x="{{ (int) $b['x'] + 12 }}" y="{{ (int) $b['y'] + 24 }}" fill="{{ $palText }}" font-size="12" font-family="Plus Jakarta Sans, system-ui, sans-serif">{{ $b['label'] ?? '' }}</text>
                                            @endforeach
                                        </svg>
                                    @endif
                                </div>

                                @if ($palette !== [] || $typography !== [] || $components !== [])
                                    <div class="mt-2.5 flex flex-wrap items-center gap-3 text-[11px] text-[#A1A1AA]">
                                        @foreach ($palette as $role => $hex)
                                            @php $safeHex = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $hex) ? $hex : '#161922'; @endphp
                                            <span class="inline-flex items-center gap-1 font-mono">
                                                <span class="inline-block h-3 w-3 rounded border border-[#343846]" style="background-color: {{ $safeHex }}" aria-hidden="true"></span>
                                                {{ $role }}: {{ $safeHex }}
                                            </span>
                                        @endforeach
                                        @if (! empty($typography['heading']))
                                            <span>Font: <strong class="text-[#CBD5E1]">{{ $typography['heading'] }}</strong></span>
                                        @endif
                                    </div>
                                    @if ($components !== [])
                                        <div class="mt-2 flex flex-wrap gap-1.5">
                                            @foreach ($components as $comp)
                                                <span class="rounded border border-[#272A34] bg-[#121318] px-2 py-0.5 text-[10px] text-[#CBD5E1]">{{ $comp }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                @endif

                                <p class="mt-2.5 text-xs text-[#CBD5E1]">{{ $sketch->summary }}</p>

                                @if ($sketch->feedback->isNotEmpty())
                                    <div class="mt-3 space-y-2 border-t border-[#272A34] pt-3">
                                        @foreach ($sketch->feedback as $fb)
                                            <div class="rounded-lg border border-[#272A34] bg-[#121318] px-3 py-2 text-xs">
                                                <div class="flex items-center justify-between gap-2">
                                                    <span class="font-semibold text-[#F4F4F5]">{{ $fb->author_name }}</span>
                                                    <span class="font-mono text-[10px] uppercase text-[#FB923C]">{{ $fb->action_requested }}</span>
                                                </div>
                                                <p class="mt-1 text-[#CBD5E1]">{{ $fb->comment }}</p>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif

                                <form method="POST" action="{{ route('design-board.sketches.feedback', $sketch) }}" class="mt-3 border-t border-[#272A34] pt-3 space-y-2">
                                    @csrf
                                    <label for="feedback-{{ $sketch->id }}" class="block text-xs font-medium text-[#F4F4F5]">Give Design Revision Suggestion or Approval</label>
                                    <textarea id="feedback-{{ $sketch->id }}" name="comment" rows="2" required placeholder="Example: tighten sidebar spacing, increase button contrast, add search bar..." class="block w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 py-2 text-xs text-[#F4F4F5] placeholder:text-[#71717A]"></textarea>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="submit" name="action_requested" value="revise" class="min-h-[38px] rounded-lg bg-[#FB923C] px-3 text-xs font-semibold text-[#09090B] hover:bg-[#F97316]">Request Revision</button>
                                        <button type="submit" name="action_requested" value="approve" class="min-h-[38px] rounded-lg bg-[#FFFFFF] px-3 text-xs font-semibold text-[#09090B] hover:bg-[#E4E4E7]">Approve Sketch</button>
                                        <button type="submit" name="action_requested" value="note" class="min-h-[38px] rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs font-medium text-[#F4F4F5] hover:bg-[#222530]">Add Note</button>
                                    </div>
                                </form>
                            </article>
                        @endforeach
                    </div>
                @endif
            </x-panel>

            @if ($searchOutput)
                <x-panel class="p-5">
                    <h2 class="text-sm font-bold text-[#F4F4F5]">Search Output: {{ $searchQuery }}</h2>
                    <pre class="mt-3 max-h-[360px] overflow-auto rounded-lg border border-[#272A34] bg-[#09090B] p-3 font-mono text-[11px] text-[#CBD5E1] whitespace-pre-wrap">{{ $searchOutput }}</pre>
                </x-panel>
            @endif

            <x-panel class="p-5">
                <h2 class="text-sm font-bold text-[#F4F4F5]">Persisted Design System Files ({{ count($masterFiles) }})</h2>
                @if ($masterFiles === [])
                    <p class="mt-2 text-xs text-[#A1A1AA]">No design-system markdown files found yet.</p>
                @else
                    <div class="mt-3 space-y-3">
                        @foreach ($masterFiles as $file)
                            <details class="rounded-lg border border-[#272A34] bg-[#181A22] p-3">
                                <summary class="flex items-center justify-between gap-2 text-xs font-semibold text-[#F4F4F5]">
                                    <span class="font-mono">{{ $file['path'] }}</span>
                                    <span class="font-normal text-[#A1A1AA]">{{ $file['modified_at'] }} / {{ number_format($file['size']) }} B</span>
                                </summary>
                                <pre class="mt-3 overflow-x-auto rounded border border-[#272A34] bg-[#09090B] p-3 font-mono text-[11px] text-[#CBD5E1] whitespace-pre-wrap">{{ $file['preview'] }}</pre>
                            </details>
                        @endforeach
                    </div>
                @endif
            </x-panel>
        </div>
    </div>
</x-layouts.app>
