@props(['value', 'labels', 'href' => null, 'layout' => 'badge'])

@php
    $color = match ($value) {
        'pending' => 'bg-yellow-300 text-ink',
        'confirmed' => 'bg-orange-100 text-orange-800',
        'shipping' => 'bg-orange-400 text-ink',
        'completed' => 'bg-neutral-800 text-white',
        'cancelled' => 'bg-red-600 text-white',
        'unpaid' => 'bg-white text-gray-600 ring-1 ring-inset ring-gray-300',
        'paid' => 'bg-white text-indigo-700 ring-1 ring-inset ring-indigo-600',
        'partially_refunded', 'refunded' => 'bg-yellow-50 text-ink ring-1 ring-inset ring-yellow-500',
        default => 'bg-gray-100 text-gray-700',
    };
    $label = $labels[$value] ?? $value;
@endphp

@if ($href)
    <a href="{{ $href }}" class="flex min-h-14 min-w-0 flex-col items-center justify-center rounded-lg border px-2 py-2 text-center text-xs font-semibold shadow-sm {{ $color }}">
        <span class="max-w-full break-words">{{ $label }}</span>
    </a>
@elseif ($layout === 'table')
    <span class="admin-status px-2 py-0.5 text-center rounded-lg sm:rounded-xl {{ $color }} text-xs sm:text-sm">
        {{ $label }}
    </span>
@elseif ($layout === 'compact')
    <span class="admin-status shrink-0 rounded-full px-2 py-1 text-center text-xs font-semibold {{ $color }}"
        title="{{ $label }}">{{ $label }}</span>
@else
    <x-admin.badge :class="'admin-status '.$color">{{ $label }}</x-admin.badge>
@endif
