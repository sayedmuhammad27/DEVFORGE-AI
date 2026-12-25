@props(['title', 'description'])

<div class="df-panel df-fluted px-6 py-10 text-center">
    <p class="text-sm font-semibold text-[#F4F4F5]">{{ $title }}</p>
    <p class="mx-auto mt-1 max-w-md text-sm text-[#A1A1AA]">{{ $description }}</p>
    @if (isset($action))
        <div class="mt-4 flex justify-center">{{ $action }}</div>
    @endif
</div>
