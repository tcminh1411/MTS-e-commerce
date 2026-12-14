@props(['fields', 'placeholder', 'searchName' => 'q', 'inputId' => 'admin-search', 'accountType' => null])

@php
    $activeCount = count(array_filter($fields, fn ($field) => request()->filled($field)));
    $resetUrl = $accountType === null ? request()->url() : route('admin.users.index', ['type' => $accountType]);
@endphp

<form action="{{ request()->url() }}" method="GET" class="min-w-0">
    <x-admin.sort-fields />
    @if ($accountType !== null)
        <input type="hidden" name="type" value="{{ $accountType }}">
    @endif

    <div class="grid min-w-0 grid-cols-2 items-center gap-2 md:grid-cols-[minmax(0,1fr)_7rem_7rem] md:gap-3">
        <label class="col-span-2 block min-w-0 md:col-span-1">
            <span class="sr-only">Tìm kiếm</span>
            <x-admin.input type="search" :id="$inputId" :name="$searchName"
                :value="is_scalar(request($searchName)) ? request($searchName) : ''"
                :placeholder="$placeholder"
                class="h-10 w-full min-w-0 rounded-lg border border-gray-300 px-3 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl" />
        </label>
        <button type="submit"
            class="inline-flex h-10 w-full items-center justify-center rounded-lg bg-indigo-600 px-2 text-sm font-semibold text-white hover:bg-indigo-700 sm:rounded-xl">
            Lọc
        </button>
        <a href="{{ $resetUrl }}"
            class="inline-flex h-10 w-full items-center justify-center rounded-lg border border-gray-300 bg-white px-2 text-sm font-medium text-gray-700 hover:bg-gray-50 sm:rounded-xl">
            Xóa lọc
        </a>
    </div>
    @error($searchName)
        <p role="alert" class="mt-1 text-xs text-red-700">{{ $message }}</p>
    @enderror

    <details class="mt-3 border-t border-gray-100" @if ($activeCount || $errors->hasAny($fields)) open @endif>
        <summary class="cursor-pointer select-none pt-3 text-sm font-semibold text-indigo-700 hover:text-indigo-900">
            Bộ lọc
            @if ($activeCount)
                <span class="ml-1 text-xs">({{ $activeCount }})</span>
            @endif
        </summary>
        <div class="mt-3 grid min-w-0 grid-cols-2 items-start gap-3 md:grid-cols-[repeat(auto-fit,minmax(10rem,1fr))]">
            {{ $slot }}
        </div>
    </details>
</form>
