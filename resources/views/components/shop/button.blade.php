@props (['variant' => 'primary', 'size' => 'md', 'href' => null, 'type' => 'submit'])

@php
    $variants = [
        'primary' => 'bg-indigo-600 text-white hover:bg-indigo-700 focus-visible:ring-indigo-500',
        'secondary' => 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 focus-visible:ring-indigo-500',
        'ghost' => 'text-gray-700 hover:bg-gray-100 focus-visible:ring-indigo-500',
    ];
    $sizes = [
        'sm' => 'px-3 py-1.5 text-xs sm:text-sm',
        'md' => 'px-4 py-2 text-sm',
        'lg' => 'px-5 py-3 text-sm',
        'icon' => 'h-10 w-10 p-0 text-sm',
        'none' => '',
    ];
    $buttonClasses = 'inline-flex min-h-10 items-center justify-center gap-2 rounded-lg font-medium transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class([$buttonClasses, $variants[$variant], $sizes[$size]]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->only('disabled') }}
        {{ $attributes->except('disabled')->class([$buttonClasses, $variants[$variant], $sizes[$size]]) }}>
        {{ $slot }}
    </button>
@endif