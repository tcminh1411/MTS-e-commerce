@props(['direction' => 'left'])

@php
$path = match ($direction) {
    'left' => 'M19 12H5m7 7-7-7 7-7',
    'right' => 'M5 12h14m-7-7 7 7-7 7',
    'refresh' => 'M20 11a8 8 0 0 0-14.9-4M4 4v4h4m-4 5a8 8 0 0 0 14.9 4M20 20v-4h-4',
    'external' => 'M7 17 17 7M7 7h10v10',
    default => throw new \InvalidArgumentException("Unsupported arrow direction [{$direction}]."),
};
@endphp

<svg {{ $attributes->merge(['class' => 'h-4 w-4']) }} fill="none" stroke="currentColor" stroke-width="2"
    viewBox="0 0 24 24" aria-hidden="true">
    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}" />
</svg>