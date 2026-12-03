@props (['href', 'label'])

<a href="{{ $href }}"
    {{ $attributes->merge(['class' => 'shrink-0 rounded bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700']) }}>
    {{ $label }}
</a>
