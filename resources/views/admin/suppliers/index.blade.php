{{-- Mẫu giao diện danh sách nhà cung cấp trong trang quản trị. --}}
@extends('layouts.admin')
@section ('page_title', 'Nhà cung cấp')

@section ('content')
<div class="space-y-4">
    <div class="flex items-center justify-between gap-4">
        <h2 class="text-2xl font-semibold text-gray-800">
            Danh sách nhà cung cấp
            <span class="text-gray-500">({{ $suppliers->total() }})</span>
        </h2>
        <a href="{{ route('admin.suppliers.create') }}"
            class="shrink-0 rounded bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">
            + Thêm nhà cung cấp
        </a>
    </div>

    <form method="GET" action="{{ route('admin.suppliers.index') }}"
        class="flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow">
        <div class="min-w- flex-1">
            <label for="supplier-search" class="mb-1 block text-xs font-medium text-gray-600">Tìm kiếm</label>
            <input id="supplier-search" name="q" value="{{ request('q') }}" placeholder="Tên, MST, SĐT hoặc email"
                class="w-full rounded border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-600">Trạng thái</label>
            <select name="status" class="rounded border-gray-300 px-3 py-2 text-sm w-60">
                <option value="">Tất cả</option>
                <option value="active" @selected(request('status')==='active' )>Đang hoạt động</option>
                <option value="inactive" @selected(request('status')==='inactive' )>Ngừng hoạt động</option>
            </select>
        </div>
        <button type="submit" class="rounded bg-gray-800 px-4 py-2 text-sm text-white hover:bg-gray-900">
            Lọc
        </button>
        @if (request()->hasAny(['q', 'status']))
        <a href="{{ route('admin.suppliers.index') }}"
            class="rounded border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Xoá lọc</a>
        @endif
    </form>

    <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left">Tên nhà cung cấp</th>
                    <th class="px-4 py-3 text-left">MST</th>
                    <th class="px-4 py-3 text-left">Liên hệ</th>
                    <th class="px-4 py-3 text-left">Địa chỉ</th>
                    <th class="px-4 py-3 text-left">Trạng thái</th>
                    <th class="px-4 py-3 text-right">Thao tác</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($suppliers as $supplier)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-medium">{{ $supplier->name }}</div>
                    </td>
                    <td class="px-4 py-3">
                        <div class="text-xs text-gray-500">{{ $supplier->tax_code ?: '—' }}</div>
                    </td>
                    <td class="px-4 py-3">
                        @if ($supplier->phone)
                        <div>{{ $supplier->phone }}</div>
                        @endif
                        @if ($supplier->email)
                        <div class="text-xs text-gray-500">{{ $supplier->email }}</div>
                        @endif
                        @if (! $supplier->phone && ! $supplier->email)
                        <span class="text-gray-400">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">
                        {{ $supplier->address ?: '—' }}
                    </td>
                    <td class="px-4 py-3">
                        @if ($supplier->is_active)
                        <span class="px-2 py-0.5 rounded text-xs bg-green-100 text-green-700">Hoạt động</span>
                        @else
                        <span class="px-2 py-0.5 rounded text-xs bg-gray-200 text-gray-700">Ngừng hoạt động</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                        <a href="{{ route('admin.suppliers.edit', $supplier) }}"
                            class="text-indigo-600 hover:underline">Sửa</a>
                        <form method="POST" action="{{ route('admin.suppliers.destroy', $supplier) }}" class="inline"
                            onsubmit="return confirm('Bạn có chắc muốn xoá nhà cung cấp này?');">
                            @csrf
                            @method ('DELETE')
                            <button class="text-red-600 hover:underline">
                                Xoá
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-4 py-8 text-center text-gray-400">
                        Chưa có nhà cung cấp nào.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($suppliers->hasPages())
    <div>{{ $suppliers->links() }}</div>
    @endif
</div>
@endsection