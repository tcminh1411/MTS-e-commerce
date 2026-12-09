@props([
'title',
'value',
'description' => null,
'accentColor' => 'bg-gray-500',
'valueColor' => 'text-gray-900'
])

<div class="flex overflow-hidden rounded-lg border border-gray-200 sm:rounded-xl bg-white shadow-sm">
    <!-- Thanh màu dọc bên trái -->
    <div class="w-1.5 shrink-0 {{ $accentColor }}"></div>

    <!-- Nội dung -->
    <div class="p-3 sm:p-4 flex-1">
        <div class="text-gray-700 text-xs sm:text-sm font-medium">{{ $title }}</div>
        <div class="mt-1 font-bold {{ $valueColor }} text-lg sm:text-2xl">{{ $value }}</div>
        @if($description)
        <div class="mt-1 text-gray-600 text-xs sm:text-sm">{{ $description }}</div>
        @endif
    </div>
</div>