{{-- Hàng 5 sao theo điểm đánh giá nguyên (1-5), dùng cùng bộ icon với toàn trang. --}}
@props (['rating', 'size' => 'h-4 w-4'])

@php
$filled = max(0, min(5, (int) $rating));
@endphp

<span role="img" aria-label="{{ $filled }} trên 5 sao" {{ $attributes->class('inline-flex items-center gap-0.5') }}>
    @for ($i = 1; $i <= 5; $i++)
        <x-icon name="star" solid :class="$size.' '.($i <= $filled ? 'text-yellow-400' : 'text-gray-300')" />
    @endfor
</span>
