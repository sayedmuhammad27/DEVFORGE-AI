@props(['accent' => false])

<div {{ $attributes->merge(['class' => 'df-panel '.($accent ? 'df-oak-rule df-fluted' : '')]) }}>
    {{ $slot }}
</div>
