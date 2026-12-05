@props (['title', 'description' => null, 'level' => 'h2'])

<header {{ $attributes }}>
    @if ($level === 'h1')
        <h1 class="text-2xl font-bold text-gray-900">{{ $title }}</h1>
    @else
        <h2 class="text-xl font-semibold text-gray-900">{{ $title }}</h2>
    @endif

    @if ($description)
        <p class="mt-1 text-sm text-gray-600">{{ $description }}</p>
    @endif
</header>