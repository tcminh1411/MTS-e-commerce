@props([
    'label',
    'name',
    'value',
])

<div class="flex w-full flex-col items-start gap-1 md:w-auto md:flex-row md:items-center md:gap-2">
    <x-admin.label class="whitespace-nowrap font-medium text-gray-700 text-xs sm:text-sm">{{ $label }}</x-admin.label>
    <x-admin.input type="date" name="{{ $name }}" value="{{ $value }}"
        class="h-10 w-full rounded-lg sm:rounded-xl border border-gray-300 px-3 md:w-44 text-sm focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500" />
</div>
