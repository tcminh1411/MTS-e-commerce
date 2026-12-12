{{-- Mẫu giao diện danh sách nhà cung cấp trong trang quản trị. --}}
@extends('layouts.admin')
@section ('page_title', 'Nhà cung cấp')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách nhà cung cấp" :count="$suppliers->total()"
        :create-href="route('admin.suppliers.create')" create-label="Thêm nhà cung cấp" />

    <form method="GET" action="{{ route('admin.suppliers.index') }}"
        class="grid grid-cols-2 items-end gap-2 sm:gap-3 lg:grid-cols-12 rounded-lg bg-white p-3 shadow sm:rounded-xl sm:p-4">
        <div class="min-w-0 lg:col-span-5">
            <x-admin.label for="supplier-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input id="supplier-search" name="q" value="{{ request('q') }}" placeholder="Tên, MST, SĐT hoặc email"
                class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-2" />
        </div>
        <div class="min-w-0 lg:col-span-3">
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Trạng thái</x-admin.label>
            <x-admin.select name="status" class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-7">
                <option value="">Tất cả</option>
                <option value="active" @selected(request('status')==='active' )>Đang hoạt động</option>
                <option value="inactive" @selected(request('status')==='inactive' )>Ngừng hoạt động</option>
            </x-admin.select>
        </div>
        <div class="grid min-w-0 grid-flow-col auto-cols-fr gap-2 col-span-2 lg:col-span-4">
            <button type="submit"
                class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm bg-indigo-600 text-white hover:bg-indigo-700">
                Lọc
            </button>
            @if (request()->anyFilled(['q', 'status']))
                <a href="{{ route('admin.suppliers.index') }}"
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
                <tr data-mobile-card="suppliers" class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td data-card-field="title" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên nhà cung cấp</span>
                        <div class="font-medium">{{ $supplier->name }}</div>
                    </td>
                    <td data-card-field="tax" data-card-line="" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">MST</span>
                        <div class="text-gray-500 text-xs sm:text-sm">{{ $supplier->tax_code ?: '-' }}</div>
                    </td>
                    <td data-card-field="contact" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Liên hệ</span>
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
                    <td data-card-field="address" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Địa chỉ</span>
                        {{ $supplier->address ?: '-' }}
                    </td>
                    <td data-card-field="state" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        @if ($supplier->is_active)
                        <x-admin.badge class="bg-orange-100 text-orange-800">Hoạt động</x-admin.badge>
                        @else
                        <x-admin.badge class="bg-gray-200 text-gray-700">Ngừng hoạt động</x-admin.badge>
                        @endif
                    </td>
                    <td data-card-field="actions" data-card-line="" class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                        <span class="mobile-action-text"><x-admin.edit-link :href="route('admin.suppliers.edit', $supplier)" /></span><span class="desktop-action-icon"><x-admin.edit-link :href="route('admin.suppliers.edit', $supplier)" icon-only /></span>
                        <form method="POST" action="{{ route('admin.suppliers.destroy', $supplier) }}" class="inline"
                            data-confirm="Bạn có chắc muốn xoá nhà cung cấp này?" data-confirm-tone="danger" data-confirm-ok="Xoá">
                            @csrf
                            @method ('DELETE')
                            <span class="mobile-action-text"><x-admin.delete-button /></span><span class="desktop-action-icon"><x-admin.delete-button icon-only /></span>
                        </form>
                    </div></td>
                </tr>
                @empty
                <x-admin.table-empty-row colspan="6" message="Chưa có nhà cung cấp nào." />
                @endforelse
            </tbody>
        </x-admin.table>
    </div>

    @if ($suppliers->hasPages())
    <x-admin.pagination :paginator="$suppliers" />
    @endif
</div>
@endsection