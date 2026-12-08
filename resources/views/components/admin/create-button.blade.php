@props (['href', 'label'])

<a href="{{ $href }}"
    {{ $attributes->merge(['class' => 'inline-flex min-h-10 w-full items-center justify-center gap-1.5 rounded-lg bg-indigo-600 px-3 py-2 text-xs text-white hover:bg-indigo-700 sm:w-auto sm:rounded-xl sm:px-4 sm:text-sm']) }}>
    <x-icon name="plus" class="h-4 w-4 shrink-0" />
    <span>{{ $label }}</span>
</a>
