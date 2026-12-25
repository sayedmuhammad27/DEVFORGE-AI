@props([
    'variant' => 'primary',
    'type' => 'button',
    'href' => null,
    'size' => 'md',
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-lg font-semibold transition-colors duration-150 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#FB923C] disabled:opacity-50';
    $sizes = [
        'sm' => 'min-h-[38px] px-3 py-1.5 text-xs',
        'md' => 'min-h-[42px] px-4 py-2 text-sm',
        'touch' => 'min-h-[44px] px-4 py-2.5 text-sm',
    ];
    $variants = [
        'primary' => 'bg-[#FFFFFF] text-[#09090B] hover:bg-[#E4E4E7] active:bg-[#D4D4D8]',
        'secondary' => 'bg-[#181A22] text-[#F4F4F5] border border-[#343846] hover:bg-[#222530] hover:border-[#4B5063] active:bg-[#121318]',
        'dark' => 'bg-[#FB923C] text-[#09090B] hover:bg-[#F97316] active:bg-[#EA580C]',
        'danger' => 'bg-[#B91C1C] text-white hover:bg-[#991B1B] active:bg-[#7F1D1D]',
        'ghost' => 'bg-transparent text-[#A1A1AA] hover:text-[#F4F4F5] hover:bg-[#181A22]',
    ];
    $classes = $base.' '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
