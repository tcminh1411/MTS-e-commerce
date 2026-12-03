@props (['label' => 'Xoá'])

<button type="submit" {{ $attributes->merge(['class' => 'text-red-600 hover:underline']) }}>
    {{ $label }}
</button>
