{{-- Mẫu giao diện danh sách bài viết trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Bài viết')
@section ('page_title', 'Quản lý bài viết')

@section ('content')
    <div class="space-y-3 sm:space-y-6">
        <div class="flex gap-2 sm:gap-4 flex-col sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-gray-800 text-base sm:text-xl">
                Danh sách bài viết blog
                <span class="text-gray-500">({{ $posts->total() }})</span>
            </h2>
            <x-admin.create-button :href="route('admin.posts.create')" label="Thêm bài viết" />
        </div>

        <form
            method="GET"
            class="bg-white rounded-lg sm:rounded-xl shadow p-3 sm:p-4 flex items-end gap-2 sm:gap-3 flex-col md:flex-row md:flex-wrap"
        >
            <div class="flex-1 md:min-w-[200px] w-full">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm"
                    >Tìm kiếm</x-admin.label>
                <x-admin.input
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Tiêu đề hoặc slug..."
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                />
            </div>
            <div>
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm"
                    >Danh mục</x-admin.label>
                <x-admin.select
                    name="category"
                    class="rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                >
                    <option value="">Tất cả</option>
                    @foreach ($categories as $cat)
                        <option
                            value="{{ $cat->id }}"
                            {{ (int) request('category') === $cat->id ? 'selected' : '' }}
                        >
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </x-admin.select>
            </div>
            <div>
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm"
                    >Trạng thái</x-admin.label>
                <x-admin.select
                    name="status"
                    class="rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                >
                    <option value="">Tất cả</option>
                    @foreach (\App\Models\Post::STATUSES as $value => $label)
                        <option
                            value="{{ $value }}"
                            {{ request('status') === $value ? 'selected' : '' }}
                        >
                            {{ $label }}
                        </option>
                    @endforeach
                </x-admin.select>
            </div>
            <button
                type="submit"
                class="px-4 py-2 rounded-lg sm:rounded-xl bg-gray-800 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto"
            >
                Lọc
            </button>
            @if (request()->hasAny(['q', 'category', 'status']))
                <a
                    href="{{ route('admin.posts.index') }}"
                    class="px-4 py-2 rounded-lg sm:rounded-xl border border-gray-300 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto"
                >
                    Xoá lọc
                </a>
            @endif
        </form>

        <div class="overflow-visible bg-transparent">
            <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-gray-600 uppercase text-xs sm:text-sm">
                    <tr>
                        <th class="px-4 py-3 text-left">ID</th>
                        <th class="px-4 py-3 text-left">Thumbnail</th>
                        <th class="px-4 py-3 text-left"><x-admin.sort-button label="Tiêu đề" :column="2" /></th>
                        <th class="px-4 py-3 text-left">Danh mục</th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Trạng thái" :column="4" /></th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Views" :column="5" /></th>
                        <th class="px-4 py-3 text-left"><x-admin.sort-button label="Ngày đăng" :column="6" /></th>
                        <th class="px-4 py-3 text-right">Hành động</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 divide-gray-100 md:table-row-group">
                    @forelse ($posts as $post)
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 hover:bg-gray-50">
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">ID</span>
                                #{{ $post->id }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thumbnail</span>
                                @if ($post->thumbnail)
                                    <img
                                        src="{{ $post->thumbnail_url }}"
                                        alt=""
                                        class="w-16 h-10 object-cover rounded-lg sm:rounded-xl border"
                                    />
                                @else
                                    <span class="text-gray-300 text-xs sm:text-sm">-</span>
                                @endif
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tiêu đề</span>
                                <div
                                    class="font-medium text-gray-800 max-w-xs truncate"
                                    title="{{ $post->title }}"
                                >
                                    {{ $post->title }}
                                </div>
                                <div
                                    class="font-mono text-gray-500 truncate text-xs sm:text-sm"
                                    title="{{ $post->slug }}"
                                >
                                    /blog/{{ $post->slug }}
                                </div>
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600 text-xs sm:text-sm"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Danh mục</span>
                                {{ $post->category->name ?? '-' }}
                            </td>
                            <td data-sort-value="{{ $post->status }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                                @if ($post->status === \App\Models\Post::STATUS_PUBLISHED)
                                    <x-admin.badge
                                        class="bg-orange-100 text-orange-800"
                                    >
                                        Đã đăng
                                    </x-admin.badge>
                                @else
                                    <x-admin.badge
                                        class="bg-gray-200 text-gray-600"
                                    >
                                        Nháp
                                    </x-admin.badge>
                                @endif
                            </td>
                            <td data-sort-value="{{ $post->view_count }}"
                                class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-600 text-xs sm:text-sm"
                            ><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Views</span>
                                {{ number_format($post->view_count) }}
                            </td>
                            <td data-sort-value="{{ $post->published_at?->format('Y-m-d H:i:s') ?? '' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500 text-xs sm:text-sm"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Ngày đăng</span>
                                {{ $post->published_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                            <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                                <div class="inline-flex items-center gap-2">
                                    @if ($post->status === \App\Models\Post::STATUS_PUBLISHED)
                                        <x-admin.action-button :href="route('blog.show', $post)" target="_blank"
                                            label="Xem" icon="view" icon-only />
                                    @endif
                                    <x-admin.edit-link :href="route('admin.posts.edit', $post)" icon-only />
                                    <form
                                        method="POST"
                                        action="{{ route('admin.posts.destroy', $post) }}"
                                        data-confirm="Xoá bài viết &quot;{{ $post->title }}&quot;?"
                                        data-confirm-tone="danger"
                                        data-confirm-ok="Xoá"
                                        class="inline"
                                    >
                                        @csrf
                                        @method ('DELETE')
                                        <x-admin.delete-button icon-only />
                                    </form>
                                </div>
                            </div></td>
                        </tr>
                    @empty
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                            <td
                                colspan="8"
                                class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-500 text-xs sm:text-sm"
                            >
                                Chưa có bài viết nào.
                                <div class="mt-2">
                                    <x-admin.create-button :href="route('admin.posts.create')"
                                        label="Thêm bài viết đầu tiên" />
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </x-admin.table>
        </div>

        @if ($posts->hasPages())
            <div><div class="max-w-full overflow-x-auto">{{ $posts->links() }}</div></div>
        @endif
    </div>
@endsection
