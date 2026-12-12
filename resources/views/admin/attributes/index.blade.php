{{-- Danh sách thuộc tính sản phẩm trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Thuộc tính sản phẩm')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    @if ($errors->any())
    <div class="rounded-lg sm:rounded-xl bg-red-100 p-3 text-red-800 text-xs sm:text-sm">
        <ul class="list-inside list-disc">
            @foreach ($errors->all() as $error)
            <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <x-admin.list-page-header title="Danh sách thuộc tính" :count="$attributes->total()"
        :create-href="route('admin.attributes.create')" create-label="Thêm thuộc tính" />

    <form method="GET" action="{{ route('admin.attributes.index') }}"
        class="grid grid-cols-2 items-end gap-2 sm:gap-3 lg:grid-cols-4 rounded-lg bg-white p-3 shadow sm:rounded-xl sm:p-4">
        <div class="min-w-0 lg:col-span-3">
            <x-admin.label for="attribute-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">
                Tìm kiếm
            </x-admin.label>
            <x-admin.input id="attribute-search" type="text" name="q" value="{{ $keyword }}"
                placeholder="Tên hoặc slug..."
                class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-2" />
        </div>
        <div class="grid min-w-0 grid-flow-col auto-cols-fr gap-2">
            <button type="submit"
                class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm bg-indigo-600 text-white hover:bg-indigo-700">
                Tìm
            </button>
            @if (request()->anyFilled(['q']))
                <a href="{{ route('admin.attributes.index') }}"
                    class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
                    Xóa lọc
                </a>
            @endif
        </div>
    </form>

    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left">#</th>
                    <th class="px-4 py-3 text-left">
                        <x-admin.sort-button label="Tên" :column="1" />
                    </th>
                    <th class="px-4 py-3 text-left">Slug</th>
                    <th class="px-4 py-3 text-center">
                        <x-admin.sort-button label="Kiểu" :column="3" />
                    </th>
                    <th class="px-4 py-3 text-center">
                        <x-admin.sort-button label="Giá trị" :column="4" />
                    </th>
                    <th class="px-4 py-3 text-center">
                        <x-admin.sort-button label="Sản phẩm" :column="5" />
                    </th>
                    <th class="px-4 py-3 text-right">Hành động</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                @forelse ($attributes as $attribute)
                <tr data-mobile-card="attributes"
                    class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td data-card-field="id" data-card-line="" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span
                            class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">#</span>{{ $attribute->id }}
                    </td>
                    <td data-card-field="title"
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium">
                        <span
                            class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên</span>{{ $attribute->name }}
                    </td>
                    <td data-card-field="slug" data-card-line=""
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500">
                        <span
                            class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Slug</span>{{ $attribute->slug }}
                    </td>
                    <td data-card-field="kind"
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Kiểu</span>
                        {{ $attribute->type === 'color' ? 'Màu sắc' : 'Danh sách' }}
                    </td>
                    <td data-card-field="values"
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Giá
                            trị</span>{{ $attribute->values_count }}</td>
                    <td data-card-field="count"
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản
                            phẩm</span>{{ $attribute->product_attributes_count }}</td>
                    <td data-card-field="actions" data-card-line=""
                        class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:whitespace-nowrap md:text-right">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span>
                        <div class="flex justify-end gap-1">
                            <span class="mobile-action-text"><x-admin.edit-link :href="route('admin.attributes.edit', $attribute)" /></span><span class="desktop-action-icon"><x-admin.edit-link :href="route('admin.attributes.edit', $attribute)" icon-only /></span>
                            <form method="POST" action="{{ route('admin.attributes.destroy', $attribute) }}"
                                class="inline" data-confirm="Xoá thuộc tính này?" data-confirm-tone="danger"
                                data-confirm-ok="Xoá">
                                @csrf
                                @method ('DELETE')
                                <span class="mobile-action-text"><x-admin.delete-button /></span><span class="desktop-action-icon"><x-admin.delete-button icon-only /></span>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr
                    class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td colspan="7"
                        class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-400">
                        Chưa có thuộc tính.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </x-admin.table>
    </div>

    @if ($attributes->hasPages())
    <x-admin.pagination :paginator="$attributes" />
    @endif
</div>
@endsection