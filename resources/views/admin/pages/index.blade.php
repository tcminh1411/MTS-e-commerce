{{-- Mẫu giao diện danh sách trang tĩnh trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Trang tĩnh')
@section ('page_title', 'Quản lý trang tĩnh')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    {{-- Header + nút thêm --}}
    <x-admin.list-page-header title="Danh sách trang tĩnh" :count="$pages->total()"
        :create-href="route('admin.pages.create')" create-label="Thêm trang" />

    {{-- Filter --}}
    <form method="GET"
        class="grid grid-cols-2 items-end gap-2 sm:gap-3 lg:grid-cols-12 rounded-lg bg-white p-3 shadow sm:rounded-xl sm:p-4">
        <div class="min-w-0 lg:col-span-5">
            <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input type="text" name="q" value="{{ request('q') }}" placeholder="Tiêu đề hoặc slug..."
                class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-2" />
        </div>
        <div class="min-w-0 lg:col-span-3">
            <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Trạng thái</x-admin.label>
            <x-admin.select name="status"
                class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-7">
                <option value="">Tất cả</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>
                    Đang hiển thị
                </option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>
                    Đang ẩn
                </option>
            </x-admin.select>
        </div>
        <div class="grid min-w-0 grid-flow-col auto-cols-fr gap-2 col-span-2 lg:col-span-4">
            <button type="submit"
                class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm bg-indigo-600 text-white hover:bg-indigo-700">
                Lọc
            </button>
            @if (request()->anyFilled(['q', 'status']))
                <a href="{{ route('admin.pages.index') }}"
                    class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
                    Xóa lọc
                </a>
            @endif
        </div>
    </form>

    {{-- Table --}}
    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 text-gray-600 uppercase text-xs sm:text-sm">
                <tr>
                    <th class="px-4 py-3 text-left">ID</th>
                    <th class="px-4 py-3 text-left">
                        <x-admin.sort-button label="Tiêu đề" :column="1" />
                    </th>
                    <th class="px-4 py-3 text-left">Slug</th>
                    <th class="px-4 py-3 text-center">
                        <x-admin.sort-button label="Trạng thái" :column="3" />
                    </th>
                    <th class="px-4 py-3 text-center">
                        <x-admin.sort-button label="Footer" :column="4" />
                    </th>
                    <th class="px-4 py-3 text-left">
                        <x-admin.sort-button label="Cập nhật" :column="5" />
                    </th>
                    <th class="px-4 py-3 text-right">Hành động</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 divide-gray-100 md:table-row-group">
                @forelse ($pages as $page)
                <tr data-mobile-card="pages"
                    class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 hover:bg-gray-50">
                    <td data-card-field="id"
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">ID</span>
                        #{{ $page->id }}
                    </td>
                    <td data-card-field="title"
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium text-gray-800">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tiêu đề</span>
                        {{ $page->title }}
                    </td>
                    <td data-card-field="slug" data-card-line=""
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-600 text-xs sm:text-sm">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Slug</span>
                        /page/{{ $page->slug }}
                    </td>
                    <td data-card-field="state"
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        @if ($page->is_active)
                        <x-admin.badge class="bg-orange-100 text-orange-800">
                            Hiển thị
                        </x-admin.badge>
                        @else
                        <x-admin.badge class="bg-gray-200 text-gray-600">
                            Đang ẩn
                        </x-admin.badge>
                        @endif
                    </td>
                    <td data-card-field="footer"
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Footer</span>
                        @if ($page->show_in_footer)
                        <x-admin.badge class="bg-yellow-300 text-ink">
                            Footer #{{ $page->footer_sort }}
                        </x-admin.badge>
                        @else
                        <span class="text-gray-300 text-xs sm:text-sm">-</span>
                        @endif
                    </td>
                    <td data-card-field="date"
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500 text-xs sm:text-sm">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Cập nhật</span>
                        {{ $page->updated_at->format('d/m/Y H:i') }}
                    </td>
                    <td data-card-field="actions" data-card-line=""
                        class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span>
                        <div class="flex justify-end gap-1">
                            <div class="inline-flex items-center gap-2">
                                <span class="mobile-action-text"><x-admin.action-button :href="route('page.show', $page)" target="_blank" label="Xem"
                                    icon="view" /></span><span class="desktop-action-icon"><x-admin.action-button :href="route('page.show', $page)" target="_blank" label="Xem"
                                    icon="view" icon-only /></span>
                                <span class="mobile-action-text"><x-admin.edit-link :href="route('admin.pages.edit', $page)" /></span><span class="desktop-action-icon"><x-admin.edit-link :href="route('admin.pages.edit', $page)" icon-only /></span>
                                <form method="POST" action="{{ route('admin.pages.destroy', $page) }}"
                                    data-confirm="Xoá trang &quot;{{ $page->title }}&quot;?" data-confirm-tone="danger"
                                    data-confirm-ok="Xoá" class="inline">
                                    @csrf
                                    @method ('DELETE')
                                    <span class="mobile-action-text"><x-admin.delete-button /></span><span class="desktop-action-icon"><x-admin.delete-button icon-only /></span>
                                </form>
                            </div>
                        </div>
                    </td>
                </tr>
                @empty
                <tr
                    class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td colspan="7"
                        class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-500 text-xs sm:text-sm">
                        Chưa có trang nào.
                        <div class="mt-2">
                            <x-admin.create-button :href="route('admin.pages.create')" label="Thêm trang đầu tiên" />
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </x-admin.table>
    </div>

    {{-- Pagination --}}
    @if ($pages->hasPages())
    <x-admin.pagination :paginator="$pages" />
    @endif
</div>
@endsection