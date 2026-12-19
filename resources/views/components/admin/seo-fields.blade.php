@props(['record', 'titleHint' => null])

<div {{ $attributes->class('grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4') }}>
    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
            >Meta title (SEO)</x-admin.label>
        <x-admin.input
            type="text"
            name="meta_title"
            value="{{ old('meta_title', $record->meta_title ?? '') }}"
            class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            :placeholder="$titleHint"
        />
        @error ('meta_title')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>
    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
            >Meta description (SEO)</x-admin.label>
        <x-admin.input
            type="text"
            name="meta_description"
            value="{{ old('meta_description', $record->meta_description ?? '') }}"
            class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            placeholder="Tối đa 500 ký tự"
        />
        @error ('meta_description')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>
</div>
