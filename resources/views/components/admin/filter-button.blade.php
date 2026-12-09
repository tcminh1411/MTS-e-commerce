@props(['href', 'active' => false])

<a href="{{ $href }}"
    class="inline-flex w-full items-center justify-center whitespace-nowrap rounded-lg sm:rounded-xl px-6 py-2.5 font-medium md:w-auto text-xs sm:text-sm transition-colors {{ $active ? 'bg-indigo-600 text-white' : 'border border-gray-300 text-gray-700 hover:bg-gray-50' }}">
    {{ $slot }}
</a>