<x-layouts.app title="AI Communication Center">
    <x-page-header
        title="AI Communication & Meeting Room"
        description="Call team meetings (robots gather around the 3D Meeting Room table), dispatch structured messages, and audit Telegram bot traffic."
    />

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-1">
            <x-panel :accent="true" class="p-5">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-[#F4F4F5]">Meeting Room Control</h2>
                    <x-status-badge :variant="$activeMeeting ? 'working' : 'idle'">{{ $activeMeeting ? 'Active' : 'Idle' }}</x-status-badge>
                </div>

                @if ($activeMeeting)
                    <div class="mt-3 rounded-lg border border-[#166534] bg-[#052E16] p-3 text-xs text-[#4ADE80]">
                        <p class="font-semibold">{{ $activeMeeting->title }}</p>
                        <p class="mt-1 text-[11px] text-[#BBF7D0]">Gathered: {{ implode(', ', $activeMeeting->participant_slugs) }}</p>
                    </div>
                    <form method="POST" action="{{ route('meetings.end') }}" class="mt-3">
                        @csrf
                        <x-button type="submit" variant="secondary" size="touch" class="w-full">End Meeting (Return to Desks)</x-button>
                    </form>
                @else
                    <form method="POST" action="{{ route('meetings.start') }}" class="mt-3 space-y-3">
                        @csrf
                        <div>
                            <label for="meeting_title" class="block text-xs font-medium text-[#F4F4F5]">Meeting title</label>
                            <input id="meeting_title" name="title" type="text" required placeholder="Sprint Kickoff" class="mt-1 block min-h-[40px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5] placeholder:text-[#71717A]">
                        </div>
                        <div>
                            <label for="meeting_project_id" class="block text-xs font-medium text-[#F4F4F5]">Project (optional)</label>
                            <select id="meeting_project_id" name="project_id" class="mt-1 block min-h-[40px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5]">
                                <option value="">Company-wide</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}">{{ $project->code }}: {{ $project->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <fieldset>
                            <legend class="block text-xs font-medium text-[#F4F4F5]">Required agents</legend>
                            <div class="mt-1.5 grid max-h-40 grid-cols-2 gap-1.5 overflow-y-auto rounded-lg border border-[#272A34] bg-[#0D0E12] p-2">
                                @foreach ($agents as $agent)
                                    <label class="flex items-center gap-1.5 text-[11px] text-[#CBD5E1]">
                                        <input type="checkbox" name="participants[]" value="{{ $agent->slug }}" @checked(in_array($agent->slug, ['ceo', 'project-manager', 'ui-ux-designer', 'backend-developer'], true)) class="h-3.5 w-3.5 accent-[#FB923C]">
                                        <span class="truncate">{{ str_replace(' Agent', '', $agent->name) }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        <x-button type="submit" size="touch" class="w-full">Call Meeting</x-button>
                    </form>
                @endif
            </x-panel>

            <x-panel class="p-5">
                <h2 class="text-sm font-bold text-[#F4F4F5]">Send Structured Message</h2>
                <div class="mt-3"><x-error-summary :errors="$errors" /></div>

                <form method="POST" action="{{ route('communication.store') }}" class="mt-3 space-y-3">
                    @csrf
                    <div>
                        <label for="recipient_agent_id" class="block text-xs font-medium text-[#F4F4F5]">Recipient Agent</label>
                        <select id="recipient_agent_id" name="recipient_agent_id" required class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5]">
                            @foreach ($agents as $agent)
                                <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="project_id" class="block text-xs font-medium text-[#F4F4F5]">Project (optional)</label>
                        <select id="project_id" name="project_id" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5]">
                            <option value="">Company-wide</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}">{{ $project->code }}: {{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label for="event_type" class="block text-xs font-medium text-[#F4F4F5]">Event Type</label>
                            <select id="event_type" name="event_type" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-2 text-xs text-[#F4F4F5]">
                                <option value="directive">directive</option>
                                <option value="request_clarification">request_clarification</option>
                                <option value="request_review">request_review</option>
                                <option value="status_check">status_check</option>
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
                        <label for="message" class="block text-xs font-medium text-[#F4F4F5]">Payload message</label>
                        <textarea id="message" name="message" rows="3" required placeholder="Write clear instructions or clarification questions..." class="mt-1 block w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 py-2 text-sm text-[#F4F4F5] placeholder:text-[#71717A]"></textarea>
                    </div>
                    <x-button type="submit" variant="secondary" size="touch" class="w-full">Dispatch Message</x-button>
                </form>
            </x-panel>
        </div>

        <div class="space-y-6 lg:col-span-2 min-w-0">
            @if ($telegramLogs->isNotEmpty())
                <x-panel class="p-4">
                    <h2 class="text-sm font-bold text-[#F4F4F5]">Recent Telegram Bot Commands ({{ $telegramLogs->count() }})</h2>
                    <div class="mt-3 space-y-2">
                        @foreach ($telegramLogs as $tg)
                            <div class="rounded-lg border border-[#272A34] bg-[#0D0E12] p-3 text-xs">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-mono text-[#FB923C]">Chat {{ $tg->chat_id }}</span>
                                    <x-status-badge :variant="$tg->status === 'rejected' ? 'error' : 'working'">{{ $tg->status }}</x-status-badge>
                                </div>
                                <p class="mt-1 text-[#F4F4F5]">{{ $tg->raw_text }}</p>
                                @if ($tg->reply_text)
                                    <p class="mt-1 border-t border-[#272A34] pt-1 font-mono text-[11px] text-[#A1A1AA] whitespace-pre-wrap">{{ $tg->reply_text }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </x-panel>
            @endif

            @if ($messages->isEmpty())
                <x-empty-state title="No messages exchanged yet" description="Submit a project brief, call a meeting, or message an AI employee to inspect structured bus traffic." />
            @else
                <div class="space-y-3">
                    @foreach ($messages as $msg)
                        <article class="df-panel p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-semibold text-[#F4F4F5]">
                                    {{ $msg->senderLabel() }} to {{ $msg->recipientLabel() }}
                                </p>
                                <div class="flex items-center gap-1.5">
                                    <x-status-badge variant="accent">{{ $msg->event_type }}</x-status-badge>
                                    <x-status-badge :variant="$msg->status === 'dead_letter' || $msg->status === 'failed' ? 'error' : ($msg->status === 'processed' ? 'working' : 'idle')">{{ $msg->status }}</x-status-badge>
                                </div>
                            </div>
                            <pre class="mt-2 overflow-x-auto rounded-md border border-[#272A34] bg-[#09090B] p-2.5 font-mono text-[11px] text-[#CBD5E1]">{{ json_encode($msg->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#A1A1AA]">
                                <span class="font-mono">UUID: {{ $msg->message_uuid }} / Hop {{ $msg->hop_count }}</span>
                                <div class="flex items-center gap-2">
                                    <time>{{ $msg->created_at->diffForHumans() }}</time>
                                    @if (in_array($msg->status, ['failed', 'dead_letter'], true))
                                        <form method="POST" action="{{ route('communication.retry', $msg) }}">
                                            @csrf
                                            <x-button type="submit" variant="secondary" size="sm">Retry</x-button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
