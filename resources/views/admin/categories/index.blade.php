{{-- Mẫu giao diện danh sách danh mục trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Danh mục')
@section ('title', 'Danh mục')

@section ('content')
    <div class="space-y-3 sm:space-y-6">
        <div class="flex gap-2 sm:gap-4 flex-col sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-gray-800 text-base sm:text-xl">
                Danh sách danh mục
                <span class="text-gray-500">({{ $categories->total() }})</span>
            </h2>
            <x-admin.create-button :href="route('admin.categories.create')" label="Thêm danh mục" />
        </div>

        <form
            method="GET"
            action="{{ route('admin.categories.index') }}"
            class="flex items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow flex-col md:flex-row md:flex-wrap"
        >
            <div class="md:min-w-[220px] w-full flex-1">
                <x-admin.label
                    for="category-search"
                    class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm"
                    >Tìm kiếm</x-admin.label>
                <x-admin.input
                    id="category-search"
                    type="text"
                    name="q"
                    value="{{ $keyword }}"
                    placeholder="Tên hoặc slug..."
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                />
            </div>
            <button
                type="submit"
                class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto"
            >
                Tìm
            </button>
            @if ($keyword !== '')
                <a
                    href="{{ route('admin.categories.index') }}"
                    class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto"
                >
                    Xoá lọc
                </a>
            @endif
        </form>

        <div class="overflow-visible bg-transparent">
            <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 text-left">#</th>
                        <th class="px-4 py-3 text-left"><x-admin.sort-button label="Tên" :column="1" /></th>
                        <th class="px-4 py-3 text-left">Danh mục cha</th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Sản phẩm" :column="3" /></th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Thứ tự" :column="4" /></th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Trạng thái" :column="5" /></th>
                        <th class="px-4 py-3 text-right">Hành động</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    @forelse ($categories as $c)
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">#</span>{{ $c->id }}</td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên</span>
                                {{ $c->name }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Danh mục cha</span>
                                {{ $c->parent?->name ?? '-' }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm</span>
                                {{ $c->products_count }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thứ tự</span>
                                {{ $c->sort_order }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                                <span
                                    class="px-2 py-0.5 rounded-lg sm:rounded-xl {{ $c->is_active ? 'bg-orange-100 text-orange-800' : 'bg-gray-200 text-gray-600' }} text-xs sm:text-sm"
                                >
                                    {{ $c->is_active ? 'Hoạt động' : 'Ẩn' }}
                                </span>
                            </td>
                            <td
                                class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"
                            ><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                                <x-admin.edit-link :href="route('admin.categories.edit', $c)" icon-only />
                                <form
                                    method="POST"
                                    action="{{ route('admin.categories.destroy', $c) }}"
                                    class="inline"
                                    data-confirm="Xoá danh mục này?"
                                    data-confirm-tone="danger"
                                    data-confirm-ok="Xoá"
                                >
                                    @csrf
                                    @method ('DELETE')
                                    <x-admin.delete-button icon-only />
                                </form>
                            </div></td>
                        </tr>
                    @empty
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                            <td
                                colspan="7"
                                class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-400"
                            >
                                Chưa có danh mục.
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
