{{-- Mẫu giao diện form danh mục trong trang quản trị. --}}
<div class="space-y-5">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium mb-1">Tên danh mục <span class="text-red-500">*</span></x-admin.label>
            <x-admin.input type="text" name="name" value="{{ old('name', $category->name) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                required />
            @error ('name')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div>
            <x-admin.label class="block font-medium mb-1">Slug
                <span class="text-gray-500 text-xs sm:text-sm">(để trống tự sinh)</span></x-admin.label>
            <x-admin.input type="text" name="slug" value="{{ old('slug', $category->slug) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
            @error ('slug')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium mb-1">Danh mục cha</x-admin.label>
            <x-admin.select name="parent_id" id="parent_id"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">Không có (danh mục gốc)</option>
                @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected (old('parent_id', $category->parent_id) == $cat->id)
                    >
                    {{ $cat->display_name }}
                </option>
                @endforeach
            </x-admin.select>
            @error ('parent_id')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div>
            <x-admin.label class="block font-medium mb-1">Thứ tự</x-admin.label>
            <x-admin.input type="number" name="sort_order" min="0" value="{{ old('sort_order', $category->sort_order ?? 0) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
            @error ('sort_order')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    <div>
        <x-admin.label class="block font-medium mb-1">Mô tả</x-admin.label>
        <textarea name="description" rows="3"
            class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">{{ old('description', $category->description) }}</textarea>
        @error ('description')
        <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium mb-1">Ảnh</x-admin.label>
            <x-admin.input type="file" name="image" accept="image/*"
                data-image-preview-target="#category-image-preview"
                class="w-full file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 text-sm" />
            <div id="category-image-preview" class="mt-2 flex flex-wrap gap-2 hidden"
                aria-live="polite"></div>
            @if ($category->image_url)
            <div class="mt-2 flex items-center gap-2">
                <img src="{{ asset('storage/' . $category->image_url) }}" class="h-20 w-20 object-cover rounded-lg sm:h-32 sm:w-32 sm:rounded-xl border" />
                <span class="text-gray-500 text-xs sm:text-sm">Ảnh hiện tại</span>
            </div>
            @endif
            @error ('image')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div class="flex items-end pb-2">
            <x-admin.label class="inline-flex items-center gap-2 cursor-pointer">
                <x-admin.input type="hidden" name="is_active" value="0" />
                <x-admin.input type="checkbox" name="is_active" value="1" :checked="old('is_active', $category->is_active ??
                true)"
                class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600"
                />
                <span class="text-xs sm:text-sm">Đang hoạt động</span>
            </x-admin.label>
        </div>
    </div>

    <div class="pt-3 border-t flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
        <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg sm:rounded-xl font-medium min-h-10 w-full sm:w-auto">
            Lưu
        </button>
        <a href="{{ route('admin.categories.index') }}"
            class="px-5 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg sm:rounded-xl">Huỷ</a>
    </div>
</div>