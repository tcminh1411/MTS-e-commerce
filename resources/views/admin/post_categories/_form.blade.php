{{-- Mẫu giao diện form danh mục bài viết trong trang quản trị. --}}
@php
    $isEdit = isset($category) && $category->exists;
    $action = $isEdit ? route('admin.post_categories.update', $category) : route('admin.post_categories.store');
    $method = $isEdit ? 'PUT' : 'POST';
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @method ($method)

    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm">
            Tên danh mục <span class="text-red-500">*</span>
        </x-admin.label>
        <x-admin.input
            type="text"
            name="name"
            value="{{ old('name', $category->name ?? '') }}"
            class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            placeholder="VD: Tin công nghệ"
        />
        @error ('name')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm">
            Slug
            <span class="text-gray-400 font-normal text-xs sm:text-sm"
                >- để trống sẽ tự sinh từ tên</span
            >
        </x-admin.label>
        <x-admin.input
            type="text"
            name="slug"
            value="{{ old('slug', $category->slug ?? '') }}"
            class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 font-mono text-sm"
            placeholder="tin-cong-nghe"
        />
        @error ('slug')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
            >Mô tả</x-admin.label>
        <textarea
            name="description"
            rows="3"
            class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            placeholder="Mô tả ngắn về danh mục (tối đa 500 ký tự)"
            >{{ old('description', $category->description ?? '') }}</textarea
        >
        @error ('description')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
                >Thứ tự</x-admin.label>
            <x-admin.input
                type="number"
                name="sort_order"
                min="0"
                max="9999"
                value="{{ old('sort_order', $category->sort_order ?? 0) }}"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            />
            <p class="text-gray-400 mt-1 text-xs sm:text-sm">Số nhỏ hiện trước.</p>
            @error ('sort_order')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div class="flex items-end">
            <x-admin.label class="inline-flex items-center gap-2 cursor-pointer">
                <x-admin.input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    :checked="old('is_active', $category->is_active ?? true)"
                    class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600 focus:ring-indigo-500"
                />
                <span class="text-gray-700 text-xs sm:text-sm">Hiển thị</span>
            </x-admin.label>
        </div>
    </div>

    <div class="pt-3 border-t flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
        <button
            type="submit"
            class="px-4 py-2 rounded-lg sm:rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto"
        >
            {{ $isEdit ? 'Cập nhật' : 'Thêm danh mục' }}
        </button>
        <a
            href="{{ route('admin.post_categories.index') }}"
            class="px-4 py-2 rounded-lg sm:rounded-xl border border-gray-300 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto"
        >
            Huỷ
        </a>
    </div>
</form>
