@props (['title', 'backUrl', 'wide' => false])

<div class="mx-auto w-full space-y-4 {{ $wide ? 'max-w-7xl' : 'max-w-4xl' }}">
    <header class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-gray-800">{{ $title }}</h1>
        <div class="flex flex-wrap items-center gap-2">
            @if (isset($actions))
            {{ $actions }}
            @endif
            <x-admin.back-button :href="$backUrl" />
        </div>
    </header>

    <div class="space-y-4">
        {{ $slot }}
    </div>
</div>
