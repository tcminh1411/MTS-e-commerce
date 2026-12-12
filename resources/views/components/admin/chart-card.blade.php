@props(['title', 'height' => '280px'])

<div class="rounded-lg sm:rounded-xl bg-white p-3 shadow-sm sm:p-4">
    <h2 class="mb-3 font-semibold text-gray-900 text-base sm:text-xl">{{ $title }}</h2>
    <div style="height: {{ $height }}">
        {{ $slot }}
    </div>
</div>