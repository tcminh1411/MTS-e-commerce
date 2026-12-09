@props([
    'id',
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'autofocus' => false,
    'autocomplete' => null,
])

<div>
    <label for="{{ $id }}" class="block text-sm font-medium mb-1">{{ $label }}</label>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}"
            @required($required) @if ($autofocus) autofocus @endif
            @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
            {{ $attributes->merge(['class' => 'w-full border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:border-sage focus:ring-sage']) }} />
    @endif
</div>
