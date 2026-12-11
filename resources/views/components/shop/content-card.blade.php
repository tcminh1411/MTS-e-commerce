@props([
    'title',
    'level' => 'h2',
])

<div {{ $attributes->class('rounded-xl bg-white p-4 shadow sm:p-6') }}>
    <x-shop.section-title :title="$title" :level="$level" class="mb-3" />
    {{ $slot }}
</div>
