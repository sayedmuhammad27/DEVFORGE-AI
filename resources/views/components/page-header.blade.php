@props(['title', 'description' => null])

<div class="mb-6 flex flex-col gap-3 border-b border-[#272A34] pb-4 sm:flex-row sm:items-end sm:justify-between">
    <div class="min-w-0">
        <h1 class="text-xl font-bold tracking-tight text-[#F4F4F5] sm:text-2xl">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1 text-sm text-[#A1A1AA]">{{ $description }}</p>
        @endif
    </div>
    @if (isset($actions))
        <div class="flex flex-wrap items-center gap-2 shrink-0">{{ $actions }}</div>
    @endif
</div>
