{{-- Mẫu giao diện form trang tĩnh trong trang quản trị. --}}
@php
    $isEdit = isset($page) && $page->exists;
    $action = $isEdit ? route('admin.pages.update', $page) : route('admin.pages.store');
    $method = $isEdit ? 'PUT' : 'POST';
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @method ($method)

    {{-- Title --}}
    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm">
            Tiêu đề <span class="text-red-500">*</span>
        </x-admin.label>
        <x-admin.input
            type="text"
            name="title"
            value="{{ old('title', $page->title ?? '') }}"
            class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            placeholder="VD: Giới thiệu"
        />
        @error ('title')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Slug --}}
    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm">
            Slug (URL)
            <span class="text-gray-400 font-normal text-xs sm:text-sm"
                >- để trống sẽ tự sinh từ tiêu đề</span
            >
        </x-admin.label>
        <div class="flex items-center gap-2">
            <span class="text-gray-500 text-xs sm:text-sm">/page/</span>
            <x-admin.input
                type="text"
                name="slug"
                value="{{ old('slug', $page->slug ?? '') }}"
                class="flex-1 rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 font-mono text-sm"
                placeholder="gioi-thieu"
            />
        </div>
        @error ('slug')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Body --}}
    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm">
            Nội dung (HTML) <span class="text-red-500">*</span>
        </x-admin.label>
        <p class="text-gray-500 mb-2 text-xs sm:text-sm">Được phép dùng HTML cơ bản: <code class="bg-gray-100 px-1 rounded-lg sm:rounded-xl">&lt;h2&gt;</code>, <code class="bg-gray-100 px-1 rounded-lg sm:rounded-xl">&lt;p&gt;</code>, <code class="bg-gray-100 px-1 rounded-lg sm:rounded-xl">&lt;ul&gt;&lt;li&gt;</code>, <code class="bg-gray-100 px-1 rounded-lg sm:rounded-xl">&lt;strong&gt;</code>, <code class="bg-gray-100 px-1 rounded-lg sm:rounded-xl">&lt;a href="..."&gt;</code>.</p>
        <textarea
            name="body"
            rows="16"
            class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 font-mono text-sm"
            placeholder="<h2>Tiêu đề</h2>&#10;<p>Nội dung...</p>"
            >{{ old('body', $page->body ?? '') }}</textarea
        >
        @error ('body')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Meta --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
                >Meta title (SEO)</x-admin.label>
            <x-admin.input
                type="text"
                name="meta_title"
                value="{{ old('meta_title', $page->meta_title ?? '') }}"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                placeholder="Để trống sẽ dùng tiêu đề"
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
                value="{{ old('meta_description', $page->meta_description ?? '') }}"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                placeholder="Tối đa 500 ký tự"
            />
            @error ('meta_description')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    {{-- is_active --}}
    <div>
        <x-admin.label class="inline-flex items-center gap-2 cursor-pointer">
            <x-admin.input
                type="checkbox"
                name="is_active"
                value="1"
                :checked="old('is_active', $page->is_active ?? true)"
                class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600 focus:ring-indigo-500"
            />
            <span class="text-gray-700 text-xs sm:text-sm">Hiển thị (active)</span>
        </x-admin.label>
    </div>

    {{-- Footer --}}
    <div class="border-t pt-4">
        <x-admin.label class="inline-flex items-center gap-2 cursor-pointer">
            <x-admin.input
                type="checkbox"
                name="show_in_footer"
                value="1"
                :checked="old('show_in_footer', $page->show_in_footer ?? false)"
                class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600 focus:ring-indigo-500"
            />
            <span class="text-gray-700 text-xs sm:text-sm">Hiện ở footer storefront</span>
        </x-admin.label>
        <p class="text-gray-500 mt-1 ml-6 text-xs sm:text-sm">Nếu tick, link đến trang này sẽ xuất hiện ở footer (chỉ khi trang đang active).</p>

        <div class="mt-3 ml-6">
            <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm"
                >Thứ tự hiển thị ở footer</x-admin.label>
            <x-admin.input
                type="number"
                name="footer_sort"
                min="0"
                max="9999"
                value="{{ old('footer_sort', $page->footer_sort ?? 0) }}"
                class="w-full md:w-32 rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            />
            <span class="text-gray-400 ml-2 text-xs sm:text-sm">(số nhỏ hiện trước)</span>
            @error ('footer_sort')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>
    {{-- Actions --}}
    <div class="pt-3 border-t flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
        <button
            type="submit"
            class="px-4 py-2 rounded-lg sm:rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto"
        >
            {{ $isEdit ? 'Cập nhật' : 'Thêm trang' }}
        </button>
        <a
            href="{{ route('admin.pages.index') }}"
            class="px-4 py-2 rounded-lg sm:rounded-xl border border-gray-300 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto"
        >
            Huỷ
        </a>
    </div>
</form>
