@props (['href' => null, 'type' => 'button', 'label', 'icon', 'iconOnly' => false])

@php
    $buttonClasses = 'inline-flex h-8 items-center justify-center gap-1.5 rounded-lg bg-indigo-50 px-3 text-sm font-medium text-indigo-700 transition hover:bg-indigo-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600 disabled:pointer-events-none disabled:cursor-not-allowed disabled:opacity-50 sm:rounded-xl';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $buttonClasses]) }}>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $buttonClasses]) }}>
@endif
    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"
        aria-hidden="true">
        @switch ($icon)
            @case ('view')
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M2.25 12s3.5-6.75 9.75-6.75S21.75 12 21.75 12s-3.5 6.75-9.75 6.75S2.25 12 2.25 12Z" />
                <circle cx="12" cy="12" r="3" />
                @break
            @case ('edit')
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="m16.862 4.487 2.651 2.651M4.5 19.5l4.5-.9L19.513 8.087a1.875 1.875 0 0 0-2.65-2.65L6.35 15.95l-1.85 3.55Z" />
                @break
            @case ('delete')
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M3.75 6.75h16.5m-14.25 0 .75 13.5h8.5l.75-13.5M9 6.75V4.5h6v2.25m-5.25 3.75v6m3.75-6v6" />
                @break
        @endswitch
    </svg>
    <span class="{{ $iconOnly ? 'sr-only md:not-sr-only' : '' }}">{{ $label }}</span>
@if ($href)
    </a>
@else
    </button>
@endif
