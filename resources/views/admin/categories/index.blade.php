{{-- Mẫu giao diện danh sách danh mục trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Danh mục')
@section ('title', 'Danh mục')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách danh mục" :count="$categories->total()"
        :create-href="route('admin.categories.create')" create-label="Thêm danh mục" />

    <div class="min-w-0 rounded-lg bg-white p-3 shadow sm:rounded-xl sm:p-4">
        <x-admin.filter-panel :fields="['parent', 'active_state']" placeholder="Tên hoặc slug..." input-id="category-search">
            <x-admin.list-filter name="parent" label="Danh mục cha" :options="$parentOptions" />
            <x-admin.list-filter name="active_state" label="Hiển thị" :options="['active' => 'Đang hiện', 'inactive' => 'Đang ẩn']" />
        </x-admin.filter-panel>
    </div>

    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left">#</th>
                    <th class="px-4 py-3 text-left">
                        <x-admin.sort-button label="Tên" :column="1" />
                    </th>
                    <th class="px-4 py-3 text-left">Danh mục cha</th>
                    <th class="px-4 py-3 text-center">
                        <x-admin.sort-button label="Sản phẩm" :column="3" />
                    </th>
                    <th class="px-4 py-3 text-center">
                        <x-admin.sort-button label="Thứ tự" :column="4" />
                    </th>
                    <th class="px-4 py-3 text-center">
                        Trạng thái
                    </th>
                    <th class="px-4 py-3 text-right">Hành động</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                @forelse ($categories as $c)
                <tr data-mobile-card="categories"
                    class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td data-card-field="id" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span
                            class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">#</span>{{ $c->id }}</td>
                    <td data-card-field="title"
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên</span>
                        {{ $c->name }}
                    </td>
                    <td data-card-field="parent" data-card-line=""
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Danh mục cha</span>
                        {{ $c->parent?->name ?? '-' }}
                    </td>
                    <td data-card-field="count"
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm</span>
                        {{ $c->products_count }}
                    </td>
                    <td data-card-field="sort"
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thứ tự</span>
                        {{ $c->sort_order }}
                    </td>
                    <td data-card-field="state"
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        <span
                            class="px-2 py-0.5 rounded-lg sm:rounded-xl {{ $c->is_active ? 'bg-orange-100 text-orange-800' : 'bg-gray-200 text-gray-600' }} text-xs sm:text-sm">
                            {{ $c->is_active ? 'Hoạt động' : 'Ẩn' }}
                        </span>
                    </td>
                    <td data-card-field="actions" data-card-line=""
                        class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span>
                        <div class="flex justify-end gap-1">
                            <span class="mobile-action-text"><x-admin.edit-link :href="route('admin.categories.edit', $c)" /></span><span class="desktop-action-icon"><x-admin.edit-link :href="route('admin.categories.edit', $c)" icon-only /></span>
                            <form method="POST" action="{{ route('admin.categories.destroy', $c) }}" class="inline"
                                data-confirm="Xoá danh mục này?" data-confirm-tone="danger" data-confirm-ok="Xoá">
                                @csrf
                                @method ('DELETE')
                                <span class="mobile-action-text"><x-admin.delete-button /></span><span class="desktop-action-icon"><x-admin.delete-button icon-only /></span>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <x-admin.table-empty-row colspan="7" message="Chưa có danh mục." />
                @endforelse
            </tbody>
        </x-admin.table>
    </div>

    @if ($categories->hasPages())
    <x-admin.pagination :paginator="$categories" />
    @endif
</div>
@endsection