@props (['variant' => 'neutral'])

@php
    $variants = [
        'neutral' => 'bg-gray-100 text-gray-800',
        'info' => 'bg-indigo-100 text-indigo-800',
        'success' => 'bg-green-100 text-green-800',
        'warning' => 'bg-yellow-100 text-yellow-800',
        'danger' => 'bg-red-100 text-red-800',
    ];
    // Khi nơi gọi tự truyền màu nền (ví dụ badge trạng thái đơn), bỏ màu của variant để hai bộ màu không đè nhau.
    $hasOwnColor = str_contains((string) $attributes->get('class'), 'bg-');
@endphp

<span {{ $attributes->class([
    'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium',
    $variants[$variant] => ! $hasOwnColor,
]) }}>
    {{ $slot }}
</span>