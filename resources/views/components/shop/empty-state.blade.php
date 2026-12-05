@props (['title' => null, 'description' => null])

<div {{ $attributes->class('rounded-xl bg-white p-4 text-center shadow-sm sm:p-8') }}>
    @if ($title)
        <h2 class="text-lg font-semibold text-gray-900">{{ $title }}</h2>
    @endif

    @if ($description)
        <p class="mt-1 text-sm text-gray-600">{{ $description }}</p>
    @endif

    @if ($slot->isNotEmpty())
        <div class="mt-3">{{ $slot }}</div>
    @endif
</div>