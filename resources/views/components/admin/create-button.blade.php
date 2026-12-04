@props (['href', 'label'])

<a href="{{ $href }}"
    {{ $attributes->merge(['class' => 'inline-flex min-h-10 w-full items-center justify-center rounded-lg bg-indigo-600 px-3 py-2 text-xs text-white hover:bg-indigo-700 sm:w-auto sm:rounded-xl sm:px-4 sm:text-sm']) }}>
    {{ $label }}
</a>
