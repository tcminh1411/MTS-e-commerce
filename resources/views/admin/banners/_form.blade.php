{{-- Mẫu giao diện form banner trong trang quản trị. --}}
@php
    $isEdit = $banner->exists;
    $action = $isEdit ? route('admin.banners.update', $banner) : route('admin.banners.store');
    $positions = \App\Models\Banner::POSITIONS;
@endphp

<form
    method="POST"
    action="{{ $action }}"
    enctype="multipart/form-data"
    class="space-y-5"
>
    @csrf
    @if ($isEdit)
        @method ('PUT')
    @endif

    {{-- Title --}}
    <div>
        <x-admin.label class="block font-medium mb-1">Tiêu đề</x-admin.label>
        <x-admin.input
            type="text"
            name="title"
            value="{{ old('title', $banner->title) }}"
            class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            placeholder="VD: Khuyến mãi iPhone 15 Pro Max"
        />
        @error ('title')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Image current --}}
    @if ($isEdit && $banner->image)
        <div>
            <x-admin.label class="block font-medium mb-1">Ảnh hiện tại</x-admin.label>
            <img
                src="{{ $banner->image_url }}"
                alt="banner"
                class="rounded-lg sm:rounded-xl border max-h-40 object-cover"
            />
            <p class="text-gray-500 mt-1 break-all text-xs sm:text-sm">Path: <code>{{ $banner->image }}</code></p>
        </div>
    @endif

    {{-- Upload file --}}
    <div>
        <x-admin.label class="block font-medium mb-1">
            Upload ảnh {{ $isEdit ? '(để trống nếu không đổi)' : '' }}
        </x-admin.label>
        <x-admin.input
            type="file"
            name="image_file"
            accept="image/*"
            data-image-preview-target="#banner-file-preview"
            class="w-full border rounded-lg sm:rounded-xl px-3 py-2 file:mr-3 file:py-1 file:px-3 file:rounded file:border-0 file:bg-indigo-50 file:text-indigo-700 text-sm"
        />
        <div id="banner-file-preview" class="mt-2 flex flex-wrap gap-2 hidden" aria-live="polite"></div>
        <p class="text-gray-500 mt-1 text-xs sm:text-sm">JPG/PNG/WEBP, tối đa 2MB. Kích thước gợi ý: 1200×400.</p>
        @error ('image_file')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Hoặc URL --}}
    <div>
        <x-admin.label class="block font-medium mb-1"
            >Hoặc nhập URL ảnh (external)</x-admin.label>
        <x-admin.input
            type="text"
            name="image_url"
            id="banner-image-url-input"
            value="{{ old('image_url') }}"
            data-image-preview-url-target="#banner-url-preview-image"
            class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            placeholder="https://example.com/image.jpg"
        />
        <div data-image-preview-container @class (['mt-2 hidden' => ! old('image_url')])>
            <div class="flex items-start gap-2">
                <img id="banner-url-preview-image" @if (old('image_url')) src="{{ old('image_url') }}" @endif
                    alt="Xem trước ảnh banner" class="max-h-40 rounded-lg border object-cover" />
                <button type="button" data-image-preview-url-clear="#banner-image-url-input"
                    class="rounded-lg bg-red-600 px-2 py-1 text-xs font-medium text-white hover:bg-red-700">
                    Gỡ ảnh
                </button>
            </div>
        </div>
        <p class="text-gray-500 mt-1 text-xs sm:text-sm">Nếu vừa upload vừa nhập URL thì ưu tiên file upload.</p>
        @error ('image_url')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Link --}}
    <div>
        <x-admin.label class="block font-medium mb-1">Link khi click</x-admin.label>
        <x-admin.input
            type="text"
            name="link"
            value="{{ old('link', $banner->link) }}"
            class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            placeholder="VD: /products?q=iPhone hoặc https://..."
        />
        @error ('link')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Position + Sort --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium mb-1"
                >Vị trí <span class="text-red-500">*</span></x-admin.label>
            <x-admin.select
                name="position"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
                @foreach ($positions as $key => $label)
                    <option
                        value="{{ $key }}"
                        @selected (old('position', $banner->position) === $key)
                    >
                        {{ $label }}
                    </option>
                @endforeach
            </x-admin.select>
            @error ('position')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div>
            <x-admin.label class="block font-medium mb-1">Thứ tự hiển thị</x-admin.label>
            <x-admin.input
                type="number"
                name="sort_order"
                min="0"
                max="65535"
                value="{{ old('sort_order', $banner->sort_order) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
            <p class="text-gray-500 mt-1 text-xs sm:text-sm">Số nhỏ hiển thị trước.</p>
            @error ('sort_order')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    {{-- Active --}}
    <div>
        <x-admin.label class="inline-flex items-center gap-2 cursor-pointer">
            <x-admin.input type="hidden" name="is_active" value="0" />
            <x-admin.input
                type="checkbox"
                name="is_active"
                value="1"
                :checked="old('is_active', $banner->is_active ?? true)"
                class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600"
            />
            <span class="text-xs sm:text-sm">Hiển thị banner</span>
        </x-admin.label>
    </div>

    {{-- Actions --}}
    <div class="pt-3 border-t flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
        <button
            type="submit"
            class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg sm:rounded-xl font-medium min-h-10 w-full sm:w-auto"
        >
            {{ $isEdit ? 'Cập nhật' : 'Thêm banner' }}
        </button>
        <a
            href="{{ route('admin.banners.index') }}"
            class="px-5 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg sm:rounded-xl"
        >
            Hủy
        </a>
    </div>
</form>
