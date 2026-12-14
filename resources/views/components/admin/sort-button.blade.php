@props(['label', 'column'])

@php
    $currentSort = is_scalar(request('sort')) ? (string) request('sort') : '';
    $currentDir = request('direction') === 'asc' ? 'asc' : 'desc';
    $isActive = $currentSort === (string) $column;
    $nextDir = $isActive && $currentDir === 'asc' ? 'desc' : 'asc';
    $iconState = $isActive ? $currentDir : 'neutral';
    $url = route(request()->route()->getName(), array_merge(request()->except('page'), ['sort' => $column, 'direction' => $nextDir]));
@endphp

<a href="{{ $url }}"
   aria-sort="{{ $isActive ? ($currentDir === 'asc' ? 'ascending' : 'descending') : 'none' }}"
   class="inline-flex items-center gap-1 rounded-md px-1.5 py-1 text-left font-medium text-gray-600 transition hover:bg-orange-100 hover:text-orange-800 focus:outline-none focus:ring-2 focus:ring-orange-300">
    <span>{{ $label }}</span>
    <span class="inline-flex h-4 w-4 items-center justify-center" aria-hidden="true">
        <svg class="h-3.5 w-3.5 {{ $iconState === 'neutral' ? '' : 'hidden' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4M16 15l-4 4-4-4" />
        </svg>
        <svg class="h-3.5 w-3.5 {{ $iconState === 'asc' ? '' : 'hidden' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 19V5m0 0l-5 5m5-5l5 5" />
        </svg>
        <svg class="h-3.5 w-3.5 {{ $iconState === 'desc' ? '' : 'hidden' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v14m0 0l-5-5m5 5l5-5" />
        </svg>
    </span>
</a>