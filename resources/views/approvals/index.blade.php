<x-layouts.app title="Approval Center">
    <x-page-header
        title="Approval Center (Security Gate)"
        description="Explicit Human Director authorization queue for Level 2 (approval required) and Level 3 (human controlled) actions."
    />

    <section class="mb-8">
        <h2 class="mb-3 text-base font-bold text-[#F4F4F5]">Pending Requests ({{ $pending->count() }})</h2>
        @if ($pending->isEmpty())
            <x-empty-state title="No pending approvals" description="All requested Level 2 and Level 3 operations have been decided or none have been raised yet." />
        @else
            <div class="space-y-4">
                @foreach ($pending as $approval)
                    <article class="df-panel df-oak-rule df-fluted p-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p class="font-mono text-[11px] text-[#A1A1AA]">#{{ $approval->id }} / {{ $approval->action_type }} / {{ $approval->project?->code ?? 'Global' }}</p>
                                <h3 class="mt-0.5 text-base font-bold text-[#F4F4F5]">{{ $approval->title }}</h3>
                                <p class="mt-1 text-xs text-[#CBD5E1]">{{ $approval->description }}</p>
                                <p class="mt-2 text-[11px] text-[#A1A1AA]">Requested by {{ $approval->requestedByAgent?->name ?? 'System' }} / Expires {{ $approval->expires_at?->diffForHumans() ?? 'No expiry' }}</p>
                            </div>
                            <x-status-badge :variant="$approval->authorization_level === 3 ? 'error' : 'thinking'">Level {{ $approval->authorization_level }}</x-status-badge>
                        </div>

                        <form method="POST" action="{{ route('approvals.decide', $approval) }}" class="mt-4 grid gap-3 border-t border-[#272A34] pt-4 sm:grid-cols-4 sm:items-end">
                            @csrf
                            <div class="sm:col-span-2">
                                <label for="note_{{ $approval->id }}" class="block text-xs font-medium text-[#F4F4F5]">Decision rationale (required)</label>
                                <input id="note_{{ $approval->id }}" name="decision_note" type="text" required minlength="5" placeholder="Record why you approved or rejected this action" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5] placeholder:text-[#71717A]">
                            </div>
                            <x-button type="submit" name="decision" value="approved" size="md">Approve</x-button>
                            <x-button type="submit" name="decision" value="rejected" variant="danger" size="md">Reject</x-button>
                        </form>
                    </article>
                @endforeach
            </div>
        @endif
    </section>

    <section>
        <h2 class="mb-3 text-base font-bold text-[#F4F4F5]">Decision History</h2>
        @if ($history->isEmpty())
            <p class="text-xs text-[#A1A1AA]">No past approval decisions recorded yet.</p>
        @else
            <x-panel class="overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[600px] text-left text-xs">
                        <thead class="border-b border-[#272A34] bg-[#0D0E12] font-semibold text-[#A1A1AA]">
                            <tr>
                                <th class="px-4 py-2.5">Request</th>
                                <th class="px-3 py-2.5">Level</th>
                                <th class="px-3 py-2.5">Decision</th>
                                <th class="px-3 py-2.5">Decided By</th>
                                <th class="px-4 py-2.5">Rationale</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#272A34]">
                            @foreach ($history as $item)
                                <tr>
                                    <td class="px-4 py-2.5 font-medium text-[#F4F4F5]">{{ $item->title }}</td>
                                    <td class="px-3 py-2.5 text-[#CBD5E1]">L{{ $item->authorization_level }}</td>
                                    <td class="px-3 py-2.5"><x-status-badge :variant="$item->status === 'approved' ? 'working' : 'error'">{{ $item->status }}</x-status-badge></td>
                                    <td class="px-3 py-2.5 text-[#CBD5E1]">{{ $item->decidedByUser?->name ?? 'System' }}</td>
                                    <td class="px-4 py-2.5 text-[#A1A1AA]">{{ $item->decision_note }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-panel>
        @endif
    </section>
</x-layouts.app>
