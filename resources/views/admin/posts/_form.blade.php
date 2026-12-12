{{-- Mẫu giao diện form bài viết trong trang quản trị. --}}
@php
    $isEdit = isset($post) && $post->exists;
    $action = $isEdit ? route('admin.posts.update', $post) : route('admin.posts.store');
    $method = $isEdit ? 'PUT' : 'POST';
@endphp

<form
    method="POST"
    action="{{ $action }}"
    enctype="multipart/form-data"
    class="space-y-5"
>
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
            value="{{ old('title', $post->title ?? '') }}"
            class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            placeholder="VD: Top 5 smartphone đáng mua nhất 2026"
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
            <span class="text-gray-500 text-xs sm:text-sm">/blog/</span>
            <x-admin.input
                type="text"
                name="slug"
                value="{{ old('slug', $post->slug ?? '') }}"
                class="flex-1 rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 font-mono text-sm"
                placeholder="top-5-smartphone-2026"
            />
        </div>
        @error ('slug')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Row: category + status --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
                >Danh mục</x-admin.label>
            <x-admin.select
                name="post_category_id"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            >
                <option value="">- Chưa phân loại -</option>
                @foreach ($categories as $cat)
                    <option
                        value="{{ $cat->id }}"
                        {{ (int) old('post_category_id', $post->post_category_id ?? 0) === $cat->id ? 'selected' : '' }}
                    >
                        {{ $cat->name }}
                    </option>
                @endforeach
            </x-admin.select>
            @error ('post_category_id')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div>
            <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
                >Trạng thái</x-admin.label>
            <x-admin.select
                name="status"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            >
                @foreach (\App\Models\Post::STATUSES as $value => $label)
                    <option
                        value="{{ $value }}"
                        {{ old('status', $post->status ?? 'draft') === $value ? 'selected' : '' }}
                    >
                        {{ $label }}
                    </option>
                @endforeach
            </x-admin.select>
            @error ('status')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    {{-- published_at --}}
    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm">
            Ngày đăng
            <span class="text-gray-400 font-normal text-xs sm:text-sm"
                >- để trống sẽ tự lấy thời điểm hiện tại khi đăng</span
            >
        </x-admin.label>
        <x-admin.input
            type="datetime-local"
            name="published_at"
            value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i') ?? '') }}"
            class="rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
        />
        @error ('published_at')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Excerpt --}}
    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
            >Tóm tắt</x-admin.label>
        <textarea
            name="excerpt"
            rows="2"
            class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            placeholder="Tối đa 500 ký tự"
            >{{ old('excerpt', $post->excerpt ?? '') }}</textarea
        >
        @error ('excerpt')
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
            rows="14"
            class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 font-mono text-sm"
            placeholder="<p>Nội dung bài viết...</p>"
            >{{ old('body', $post->body ?? '') }}</textarea
        >
        @error ('body')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Thumbnail --}}
    <div class="border-t pt-4">
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
            >Thumbnail</x-admin.label>
        <p class="text-gray-500 mb-2 text-xs sm:text-sm">Upload file ảnh <strong>HOẶC</strong> dán URL external. Nếu cả 2 trống và đang edit thì giữ ảnh cũ.</p>

        @if ($isEdit && $post->thumbnail)
            <div class="mb-3 p-2 bg-gray-50 rounded-lg sm:rounded-xl inline-block">
                <img
                    src="{{ $post->thumbnail_url }}"
                    alt="thumbnail"
                    class="h-20 w-20 object-cover rounded-lg sm:h-32 sm:w-32 sm:rounded-xl border"
                />
                <p class="text-gray-500 mt-1 font-mono break-all text-xs sm:text-sm">
                    Hiện tại: {{ $post->thumbnail }}
                </p>
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
            <div>
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm"
                    >Upload file (max 2MB)</x-admin.label>
                <x-admin.input
                    type="file"
                    name="thumbnail_file"
                    accept="image/*"
                    data-image-preview-target="#post-thumbnail-file-preview"
                    class="w-full text-sm"
                />
                <div id="post-thumbnail-file-preview" class="mt-2 flex flex-wrap gap-2 hidden"
                    aria-live="polite"></div>
                @error ('thumbnail_file')
                    <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>
            <div>
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm"
                    >Hoặc URL external</x-admin.label>
                <x-admin.input
                    type="text"
                    name="thumbnail_url"
                    id="post-thumbnail-url-input"
                    value="{{ old('thumbnail_url') }}"
                    data-image-preview-url-target="#post-thumbnail-url-preview-image"
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 font-mono text-sm"
                    placeholder="https://picsum.photos/..."
                />
                <div data-image-preview-container @class (['mt-2 hidden' => ! old('thumbnail_url')])>
                    <div class="flex items-start gap-2">
                        <img id="post-thumbnail-url-preview-image" @if (old('thumbnail_url')) src="{{ old('thumbnail_url') }}" @endif
                            alt="Xem trước ảnh thumbnail" class="h-20 w-20 rounded-lg border object-cover" />
                        <button type="button" data-image-preview-url-clear="#post-thumbnail-url-input"
                            class="rounded-lg bg-red-600 px-2 py-1 text-xs font-medium text-white hover:bg-red-700">
                            Gỡ ảnh
                        </button>
                    </div>
                </div>
                @error ('thumbnail_url')
                    <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>
        </div>
    </div>

    {{-- Meta --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4 border-t pt-4">
        <div>
            <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
                >Meta title (SEO)</x-admin.label>
            <x-admin.input
                type="text"
                name="meta_title"
                value="{{ old('meta_title', $post->meta_title ?? '') }}"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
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
                value="{{ old('meta_description', $post->meta_description ?? '') }}"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                placeholder="Tối đa 500 ký tự"
            />
            @error ('meta_description')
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
            {{ $isEdit ? 'Cập nhật' : 'Thêm bài viết' }}
        </button>
        <a
            href="{{ route('admin.posts.index') }}"
            class="px-4 py-2 rounded-lg sm:rounded-xl border border-gray-300 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto"
        >
            Huỷ
        </a>
    </div>
</form>
