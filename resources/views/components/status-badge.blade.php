@props([
    'variant' => 'idle',
    'dot' => false,
])

@php
    $styles = [
        'working' => 'bg-[#052E16] text-[#4ADE80] border-[#166534]',
        'thinking' => 'bg-[#271705] text-[#FBBF24] border-[#78350F]',
        'error' => 'bg-[#2B0B0E] text-[#F87171] border-[#7F1D1D]',
        'idle' => 'bg-[#1E2028] text-[#CBD5E1] border-[#343846]',
        'accent' => 'bg-[#0C192C] text-[#93C5FD] border-[#1E3A8A]',
    ];
    $dotColors = [
        'working' => 'bg-[#4ADE80]',
        'thinking' => 'bg-[#FBBF24]',
        'error' => 'bg-[#F87171]',
        'idle' => 'bg-[#94A3B8]',
        'accent' => 'bg-[#60A5FA]',
    ];
    $cls = $styles[$variant] ?? $styles['idle'];
    $dotCls = $dotColors[$variant] ?? $dotColors['idle'];
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-md border px-2 py-0.5 text-xs font-medium whitespace-nowrap {$cls}"]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 rounded-full {{ $dotCls }}" aria-hidden="true"></span>
    @endif
    {{ $slot }}
</span>
