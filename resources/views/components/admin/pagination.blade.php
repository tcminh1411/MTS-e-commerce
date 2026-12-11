@props([
    'paginator',
    'bordered' => false,
])

<div {{ $attributes->class($bordered ? 'p-3 sm:p-4 border-t' : '') }}>
    <div class="max-w-full overflow-x-auto">{{ $paginator->links() }}</div>
</div>
