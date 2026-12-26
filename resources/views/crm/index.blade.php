<x-layouts.app title="Front Office (CRM)">
    <x-page-header
        title="Front Office (AI Customer Relations Manager)"
        description="Single primary door for natural-language customer chats (ID/EN). Workflow: Customer -> CRM -> CEO -> PM -> Specialists."
    >
        <x-slot:actions>
            @if ($crmAgent)
                <x-status-badge :variant="$crmAgent->status->badgeVariant()" :dot="true">{{ $crmAgent->name }}: {{ $crmAgent->status->label() }}</x-status-badge>
            @endif
            <form method="POST" action="{{ route('crm.new') }}">
                @csrf
                <x-button type="submit" variant="secondary" size="sm">New Conversation</x-button>
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-12">
        <aside class="space-y-2 lg:col-span-3" aria-label="Customer conversations">
            <h2 class="text-xs font-semibold tracking-wide text-[#A1A1AA]">Conversations ({{ $conversations->count() }})</h2>
            <div class="space-y-2">
                @foreach ($conversations as $conv)
                    @php $selected = $active && $active->id === $conv->id; @endphp
                    <a
                        href="{{ route('crm.index', ['conversation' => $conv->id]) }}"
                        class="block rounded-[10px] border p-3 transition-colors {{ $selected ? 'border-[#FB923C] bg-[#181A22]' : 'border-[#272A34] bg-[#121318] hover:border-[#363A48]' }}"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <span class="truncate text-xs font-bold text-[#F4F4F5]">{{ $conv->customer_name ?: 'Customer' }}</span>
                            <span class="rounded bg-[#0D0E12] px-1.5 py-0.5 font-mono text-[10px] uppercase text-[#FB923C]">{{ $conv->channel }}</span>
                        </div>
                        <p class="mt-1 text-[11px] text-[#A1A1AA]">{{ str_replace('_', ' ', $conv->status) }} / {{ $conv->messages_count }} msg</p>
                        @if ($conv->project)
                            <p class="mt-1 font-mono text-[10px] text-[#4ADE80]">{{ $conv->project->code }}</p>
                        @endif
                    </a>
                @endforeach
            </div>
        </aside>

        <section class="flex flex-col gap-4 lg:col-span-6 min-w-0" aria-label="Active CRM chat">
            <x-panel :accent="true" class="flex min-h-[460px] flex-col overflow-hidden">
                <div class="flex items-center justify-between border-b border-[#272A34] px-4 py-3">
                    <div>
                        <p class="text-sm font-bold text-[#F4F4F5]">{{ $active->customer_name ?: 'Customer' }}</p>
                        <p class="font-mono text-[11px] text-[#A1A1AA]">{{ $active->channel }} / {{ $active->external_chat_id }} / lang: {{ strtoupper($active->language) }}</p>
                    </div>
                    <x-status-badge variant="accent">{{ str_replace('_', ' ', $active->status) }}</x-status-badge>
                </div>

                <div class="flex-1 space-y-3 overflow-y-auto p-4 max-h-[420px]">
                    @forelse ($active->messages as $msg)
                        @php
                            $isCustomer = $msg->sender_type === 'customer';
                            $isSystem = $msg->sender_type === 'system';
                        @endphp
                        <div class="flex {{ $isCustomer ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-[85%] rounded-xl border px-3.5 py-2.5 text-xs leading-relaxed {{ $isCustomer ? 'border-[#FB923C]/50 bg-[#271705] text-[#F4F4F5]' : ($isSystem ? 'border-[#343846] bg-[#0D0E12] text-[#A1A1AA]' : 'border-[#272A34] bg-[#181A22] text-[#F4F4F5]') }}">
                                <p class="mb-1 text-[10px] font-semibold uppercase tracking-wide {{ $isCustomer ? 'text-[#FB923C]' : 'text-[#A1A1AA]' }}">
                                    {{ $isCustomer ? 'Customer' : ($isSystem ? 'System' : 'CRM Agent') }}
                                </p>
                                <p class="whitespace-pre-line">{{ $msg->body }}</p>
                            </div>
                        </div>
                    @empty
                        <p class="py-12 text-center text-xs text-[#A1A1AA]">No messages yet. Say hello in Bahasa Indonesia or English below to test the CRM agent directly.</p>
                    @endforelse
                </div>

                <form method="POST" action="{{ route('crm.send', $active) }}" class="border-t border-[#272A34] bg-[#0D0E12] p-3">
                    @csrf
                    <label for="crm-message" class="sr-only">Message to CRM Agent</label>
                    <div class="flex flex-col gap-2 sm:flex-row">
                        <textarea id="crm-message" name="message" rows="2" required placeholder="Halo, saya ingin buat aplikasi kasir untuk toko..." class="flex-1 rounded-lg border border-[#343846] bg-[#181A22] px-3 py-2 text-xs text-[#F4F4F5] placeholder:text-[#71717A]"></textarea>
                        <x-button type="submit" size="touch" class="shrink-0">Send</x-button>
                    </div>
                </form>
            </x-panel>
        </section>

        <aside class="space-y-4 lg:col-span-3 min-w-0" aria-label="Collected requirements and brief">
            <x-panel class="p-4">
                <h2 class="text-xs font-bold text-[#F4F4F5]">Collected Requirements</h2>
                @php $reqs = $active->collected_requirements ?? []; @endphp
                @if ($reqs === [])
                    <p class="mt-2 text-xs text-[#A1A1AA]">CRM extracts goals, features, users, budget, priority, deadline, and constraints automatically during chat.</p>
                @else
                    <dl class="mt-3 space-y-2 text-xs">
                        @foreach ($reqs as $k => $v)
                            <div class="border-b border-[#272A34] pb-1.5 last:border-0">
                                <dt class="font-mono text-[10px] uppercase text-[#FB923C]">{{ str_replace('_', ' ', $k) }}</dt>
                                <dd class="mt-0.5 text-[#CBD5E1]">{{ $v }}</dd>
                            </div>
                        @endforeach
                    </dl>
                @endif
            </x-panel>

            <x-panel class="p-4">
                <h2 class="text-xs font-bold text-[#F4F4F5]">Project Brief Handoff (to CEO)</h2>
                @if ($active->project)
                    <p class="mt-2 text-xs text-[#4ADE80]">Submitted as <a href="{{ route('projects.show', $active->project) }}" class="font-mono underline">{{ $active->project->code }}</a></p>
                @else
                    @if ($active->draft_brief)
                        <pre class="mt-2 max-h-40 overflow-y-auto rounded-lg border border-[#272A34] bg-[#0D0E12] p-2.5 text-[11px] text-[#CBD5E1] whitespace-pre-wrap">{{ $active->draft_brief }}</pre>
                    @else
                        <p class="mt-2 text-xs text-[#A1A1AA]">Draft brief appears here as CRM gathers enough details.</p>
                    @endif
                    <form method="POST" action="{{ route('crm.submit-brief', $active) }}" class="mt-3">
                        @csrf
                        <x-button type="submit" size="sm" class="w-full">Submit Brief to CEO</x-button>
                    </form>
                @endif
            </x-panel>

            @if ($crmAgent)
                <x-panel class="p-4 text-xs">
                    <h2 class="font-bold text-[#F4F4F5]">CRM Agent Config</h2>
                    <p class="mt-1 font-mono text-[11px] text-[#FB923C]">{{ $crmAgent->modelConfig?->model_name ?? 'Unassigned' }}</p>
                    <p class="text-[11px] text-[#A1A1AA]">{{ $crmAgent->modelConfig?->provider?->name ?? 'No provider' }}</p>
                    <p class="mt-2 text-[11px] text-[#CBD5E1]">Permissions: {{ $crmAgent->permissions->where('is_allowed', true)->pluck('tool.slug')->filter()->implode(', ') }}</p>
                </x-panel>
            @endif
        </aside>
    </div>
</x-layouts.app>
