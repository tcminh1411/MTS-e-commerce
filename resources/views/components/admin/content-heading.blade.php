@props(['record', 'prefix', 'titleExample', 'slugExample'])

<div>
    <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm">
        Tiêu đề <span class="text-red-500">*</span>
    </x-admin.label>
    <x-admin.input
        type="text"
        name="title"
        value="{{ old('title', $record->title ?? '') }}"
        class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
        placeholder="{{ $titleExample }}"
    />
    @error ('title')
        <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
    @enderror
</div>

<div>
    <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm">
        Slug (URL)
        <span class="text-gray-400 font-normal text-xs sm:text-sm"
            >- để trống sẽ tự sinh từ tiêu đề</span
        >
    </x-admin.label>
    <div class="flex items-center gap-2">
        <span class="text-gray-500 text-xs sm:text-sm">{{ $prefix }}</span>
        <x-admin.input
            type="text"
            name="slug"
            value="{{ old('slug', $record->slug ?? '') }}"
            class="flex-1 rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 font-mono text-sm"
            placeholder="{{ $slugExample }}"
        />
    </div>
    @error ('slug')
        <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
    @enderror
</div>
