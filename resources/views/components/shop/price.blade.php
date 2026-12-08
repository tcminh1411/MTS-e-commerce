@props (['tone' => 'default'])

@php
    $tones = [
        'default' => 'text-gray-900',
        'sale' => 'text-indigo-600',
        'muted' => 'text-gray-400',
        'success' => 'text-green-700',
        'brand' => 'text-indigo-700',
    ];
@endphp

<span {{ $attributes->class([
    'whitespace-nowrap',
    $tones[$tone],
]) }}>
    {{ $slot }}
</span>