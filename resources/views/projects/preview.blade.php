<x-layouts.app :title="'Live Preview: '.$project->name" :full-bleed="true">
    <section class="flex h-[calc(100dvh-3.5rem)] min-h-[560px] flex-col bg-[#09090B]">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-[#272A34] bg-[#0D0E12] px-4 py-2.5">
            <div class="min-w-0">
                <p class="text-[11px] font-mono text-[#A1A1AA]">{{ $project->code }} / Sandboxed Live Preview</p>
                <h1 class="truncate text-sm font-bold text-[#F4F4F5]">{{ $project->name }}</h1>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <x-button variant="secondary" size="sm" :href="route('projects.show', $project)">Back to Project &amp; Code</x-button>
                <x-button variant="secondary" size="sm" :href="route('projects.download-zip', $project)">Download ZIP</x-button>
                @if ($repo?->remote_url)
                    <a href="{{ $repo->remote_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-[34px] items-center rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs font-semibold text-[#F4F4F5] hover:border-[#FB923C]">GitHub Repo</a>
                @endif
                @if ($project->target_url)
                    <a href="{{ $project->target_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-[34px] items-center rounded-lg bg-[#FB923C] px-3 text-xs font-semibold text-[#09090B] hover:bg-[#F97316]">Open Online URL</a>
                @endif
                <button type="button" onclick="window.location.reload()" class="inline-flex min-h-[34px] items-center rounded-lg bg-[#FFFFFF] px-3 text-xs font-semibold text-[#09090B] hover:bg-[#E4E4E7]">Reload</button>
            </div>
        </header>

        @if ($html === null)
            <div class="flex flex-1 items-center justify-center p-8 text-center">
                <div class="max-w-md rounded-xl border border-[#272A34] bg-[#121318] p-6">
                    <h2 class="text-sm font-bold text-[#F4F4F5]">No Runnable HTML Entrypoint Yet</h2>
                    <p class="mt-2 text-xs text-[#A1A1AA]">
                        The Frontend Developer Agent has not generated <span class="font-mono text-[#CBD5E1]">index.html</span> yet for {{ $project->code }}.
                        Run the next workflow step or inspect generated backend/database files on the project page.
                    </p>
                    <div class="mt-4">
                        <x-button size="sm" :href="route('projects.show', $project)">Return to Project</x-button>
                    </div>
                </div>
            </div>
        @else
            <iframe
                title="Sandboxed live preview for {{ $project->name }}"
                sandbox="allow-scripts allow-forms allow-modals"
                srcdoc="{{ $html }}"
                class="flex-1 w-full border-0 bg-white"
            ></iframe>
        @endif
    </section>
</x-layouts.app>
