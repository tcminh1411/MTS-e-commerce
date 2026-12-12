@props([
    'title',
    'count',
    'createHref' => null,
    'createLabel' => null,
])

<div {{ $attributes->class('flex gap-2 sm:gap-4 flex-col sm:flex-row sm:items-center sm:justify-between') }}>
    <h2 class="font-semibold text-gray-800 text-base sm:text-xl">
        {{ $title }}
        <span class="text-gray-500">({{ $count }})</span>
    </h2>
    @if ($createHref)
        <x-admin.create-button :href="$createHref" :label="$createLabel" />
    @endif
</div>
