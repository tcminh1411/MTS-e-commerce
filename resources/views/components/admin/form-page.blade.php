@props (['title', 'backUrl', 'wide' => false])

<div class="mx-auto w-full space-y-3 sm:space-y-6 {{ $wide ? 'max-w-7xl' : 'max-w-4xl' }}">
    <header class="flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
        <h1 class="text-base font-semibold text-gray-800 sm:text-xl">{{ $title }}</h1>
        <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:flex-wrap">
            @if (isset($actions))
            {{ $actions }}
            @endif
            <x-admin.back-button :href="$backUrl" />
        </div>
    </header>

    <div class="space-y-3 sm:space-y-6">
        {{ $slot }}
    </div>
</div>
