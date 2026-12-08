{{-- Mẫu giao diện danh sách danh mục bài viết trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Danh mục blog')
@section ('page_title', 'Quản lý danh mục blog')

@section ('content')
    <div class="space-y-3 sm:space-y-6">
        <div class="flex gap-2 sm:gap-4 flex-col sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-gray-800 text-base sm:text-xl">
                Danh sách danh mục blog
                <span class="text-gray-500">({{ $categories->total() }})</span>
            </h2>
            <x-admin.create-button :href="route('admin.post_categories.create')" label="Thêm danh mục blog" />
        </div>

        <form
            method="GET"
            class="bg-white rounded-lg sm:rounded-xl shadow p-3 sm:p-4 flex items-end gap-2 sm:gap-3 flex-col md:flex-row md:flex-wrap"
        >
            <div class="flex-1 md:min-w-[220px] w-full">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm"
                    >Tìm kiếm</x-admin.label>
                <x-admin.input
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Tên hoặc slug..."
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                />
            </div>
            <div>
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm"
                    >Trạng thái</x-admin.label>
                <x-admin.select
                    name="status"
                    class="rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                >
                    <option value="">Tất cả</option>
                    <option
                        value="active"
                        {{ request('status') === 'active' ? 'selected' : '' }}
                    >
                        Đang hiển thị
                    </option>
                    <option
                        value="inactive"
                        {{ request('status') === 'inactive' ? 'selected' : '' }}
                    >
                        Đang ẩn
                    </option>
                </x-admin.select>
            </div>
            <button
                type="submit"
                class="px-4 py-2 rounded-lg sm:rounded-xl bg-gray-800 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto"
            >
                Lọc
            </button>
            @if (request()->hasAny(['q', 'status']))
                <a
                    href="{{ route('admin.post_categories.index') }}"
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
                        <th class="px-4 py-3 text-left"><x-admin.sort-button label="Tên" :column="1" /></th>
                        <th class="px-4 py-3 text-left">Slug</th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Số bài" :column="3" /></th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Thứ tự" :column="4" /></th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Trạng thái" :column="5" /></th>
                        <th class="px-4 py-3 text-right">Hành động</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 divide-gray-100 md:table-row-group">
                    @forelse ($categories as $category)
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 hover:bg-gray-50">
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">ID</span>
                                #{{ $category->id }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium text-gray-800"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên</span>
                                {{ $category->name }}
                            </td>
                            <td
                                class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-600 text-xs sm:text-sm"
                            ><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Slug</span>
                                {{ $category->slug }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-700"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Số bài</span>
                                {{ $category->posts_count }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-700"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thứ tự</span>
                                {{ $category->sort_order }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                                @if ($category->is_active)
                                    <x-admin.badge class="bg-orange-100 text-orange-800">Hiển thị</x-admin.badge>
                                @else
                                    <x-admin.badge class="bg-gray-200 text-gray-600">Đang ẩn</x-admin.badge>
                                @endif
                            </td>
                            <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                                <div class="inline-flex items-center gap-2">
                                    <x-admin.edit-link :href="route('admin.post_categories.edit', $category)" icon-only />
                                    <form
                                        method="POST"
                                        action="{{ route('admin.post_categories.destroy', $category) }}"
                                        data-confirm="Xoá danh mục &quot;{{ $category->name }}&quot;? Các bài viết sẽ chuyển sang &quot;Chưa phân loại&quot;."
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
                                colspan="7"
                                class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-500 text-xs sm:text-sm"
                            >
                                Chưa có danh mục nào.
                                <div class="mt-2">
                                    <x-admin.create-button :href="route('admin.post_categories.create')"
                                        label="Thêm danh mục đầu tiên" />
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </x-admin.table>
        </div>

        @if ($categories->hasPages())
            <div><div class="max-w-full overflow-x-auto">{{ $categories->links() }}</div></div>
        @endif
    </div>
@endsection
