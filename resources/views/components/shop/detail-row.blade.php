@props([
    'label',
    'value' => null,
])

<div>
    <span class="text-gray-500">{{ $label }}</span>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @elseif (! is_null($value))
        <span class="font-medium">{{ $value }}</span>
    @endif
</div>
