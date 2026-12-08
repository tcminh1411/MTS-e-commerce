{{-- Mẫu giao diện danh sách nhà cung cấp trong trang quản trị. --}}
@extends('layouts.admin')
@section ('page_title', 'Nhà cung cấp')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <div class="flex gap-2 sm:gap-4 flex-col sm:flex-row sm:items-center sm:justify-between">
        <h2 class="font-semibold text-gray-800 text-base sm:text-xl">
            Danh sách nhà cung cấp
            <span class="text-gray-500">({{ $suppliers->total() }})</span>
        </h2>
        <x-admin.create-button :href="route('admin.suppliers.create')" label="Thêm nhà cung cấp" />
    </div>

    <form method="GET" action="{{ route('admin.suppliers.index') }}"
        class="flex flex-col items-stretch gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow md:flex-row md:items-end md:flex-wrap">
        <div class="w-full flex-1 md:min-w-[220px]">
            <x-admin.label for="supplier-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input id="supplier-search" name="q" value="{{ request('q') }}" placeholder="Tên, MST, SĐT hoặc email"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
        </div>
        <div>
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Trạng thái</x-admin.label>
            <x-admin.select name="status" class="rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 w-full md:w-60 text-sm">
                <option value="">Tất cả</option>
                <option value="active" @selected(request('status')==='active' )>Đang hoạt động</option>
                <option value="inactive" @selected(request('status')==='inactive' )>Ngừng hoạt động</option>
            </x-admin.select>
        </div>
        <button type="submit" class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
            Lọc
        </button>
        @if (request()->hasAny(['q', 'status']))
        <a href="{{ route('admin.suppliers.index') }}"
            class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto">Xoá lọc</a>
        @endif
    </form>

    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Tên nhà cung cấp" :column="0" /></th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="MST" :column="1" /></th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Liên hệ" :column="2" /></th>
                    <th class="px-4 py-3 text-left">Địa chỉ</th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Trạng thái" :column="4" /></th>
                    <th class="px-4 py-3 text-right">Hành động</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                @forelse ($suppliers as $supplier)
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên nhà cung cấp</span>
                        <div class="font-medium">{{ $supplier->name }}</div>
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">MST</span>
                        <div class="text-gray-500 text-xs sm:text-sm">{{ $supplier->tax_code ?: '-' }}</div>
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Liên hệ</span>
                        @if ($supplier->phone)
                        <div>{{ $supplier->phone }}</div>
                        @endif
                        @if ($supplier->email)
                        <div class="text-gray-500 text-xs sm:text-sm">{{ $supplier->email }}</div>
                        @endif
                        @if (! $supplier->phone && ! $supplier->email)
                        <span class="text-gray-400">-</span>
                        @endif
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Địa chỉ</span>
                        {{ $supplier->address ?: '-' }}
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        @if ($supplier->is_active)
                        <x-admin.badge class="bg-orange-100 text-orange-800">Hoạt động</x-admin.badge>
                        @else
                        <x-admin.badge class="bg-gray-200 text-gray-700">Ngừng hoạt động</x-admin.badge>
                        @endif
                    </td>
                    <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                        <x-admin.edit-link :href="route('admin.suppliers.edit', $supplier)" icon-only />
                        <form method="POST" action="{{ route('admin.suppliers.destroy', $supplier) }}" class="inline"
                            data-confirm="Bạn có chắc muốn xoá nhà cung cấp này?" data-confirm-tone="danger" data-confirm-ok="Xoá">
                            @csrf
                            @method ('DELETE')
                            <x-admin.delete-button icon-only />
                        </form>
                    </div></td>
                </tr>
                @empty
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td colspan="6" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-400">
                        Chưa có nhà cung cấp nào.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </x-admin.table>
    </div>

    @if ($suppliers->hasPages())
    <div><div class="max-w-full overflow-x-auto">{{ $suppliers->links() }}</div></div>
    @endif
</div>
@endsection