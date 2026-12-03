{{-- Mẫu giao diện danh sách phiếu nhập kho trong trang quản trị. --}}
@extends('layouts.admin')
@section ('page_title', 'Phiếu nhập kho')

@section ('content')
<div class="space-y-4">
    <div class="flex items-center justify-between gap-4">
        <h2 class="text-2xl font-semibold text-gray-800">
            Danh sách phiếu nhập kho
            <span class="text-gray-500">({{ $receipts->total() }})</span>
        </h2>
        <a href="{{ route('admin.import_receipts.create') }}"
            class="shrink-0 rounded bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">
            + Tạo phiếu
        </a>
    </div>

    <form method="GET" action="{{ route('admin.import_receipts.index') }}"
        class="flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow">
        <div class="min-w- flex-1">
            <label for="receipt-search" class="mb-1 block text-xs font-medium text-gray-600">Tìm kiếm</label>
            <input id="receipt-search" name="q" value="{{ request('q') }}" placeholder="Mã phiếu / số hoá đơn"
                class="w-full rounded border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-600">Trạng thái</label>
            <select name="status" class="rounded border-gray-300 px-3 py-2 text-sm w-60">
                <option value="">Tất cả</option>
                @foreach (\App\Models\ImportReceipt::STATUSES as $k => $label)
                <option value="{{ $k }}" @selected(request('status')===$k)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-600">Nhà cung cấp</label>
            <select name="supplier" class="rounded border-gray-300 px-3 py-2 text-sm w-60">
                <option value="">Tất cả</option>
                @foreach ($suppliers as $s)
                <option value="{{ $s->id }}" @selected((string) request('supplier')===(string) $s->id)>
                    {{ $s->name }}
                </option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="rounded bg-gray-800 px-4 py-2 text-sm text-white hover:bg-gray-900">
            Lọc
        </button>
        @if (request()->hasAny(['q', 'status', 'supplier']))
        <a href="{{ route('admin.import_receipts.index') }}"
            class="rounded border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Xoá lọc</a>
        @endif
    </form>

    <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left">Mã</th>
                    <th class="px-4 py-3 text-left">NCC</th>
                    <th class="px-4 py-3 text-left">Kho</th>
                    <th class="px-4 py-3 text-right">Tổng</th>
                    <th class="px-4 py-3 text-center">Trạng thái</th>
                    <th class="px-4 py-3 text-center">Ngày tạo</th>
                    <th class="px-4 py-3 text-right">Hành động</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($receipts as $r)
                <tr>
                    <td class="px-4 py-3">
                        <div class="font-medium">{{ $r->code }}</div>
                    </td>
                    <td class="px-4 py-3">
                        {{ $r->supplier?->name ?? '-' }}
                    </td>
                    <td class="px-4 py-3">
                        {{ $r->warehouse?->name ?? '-' }}
                    </td>
                    <td class="px-4 py-3 text-right">
                        <div class="font-semibold">{{ vnd($r->total) }}</div>
                    </td>
                    <td class="px-4 py-3 text-center">
                        @php
                        $map = ['completed' => 'bg-green-100 text-green-700', 'cancelled' => 'bg-red-100 text-red-700'];
                        @endphp
                        <span
                            class="px-2 py-0.5 rounded text-xs {{ $map[$r->status] ?? 'bg-gray-200 text-gray-700' }}">{{ \App\Models\ImportReceipt::STATUSES[$r->status] }}</span>
                    </td>
                    <td class="px-4 py-3 text-center">
                        {{ $r->created_at?->format('d/m/Y H:i') }}
                    </td>
                    <td class="px-4 py-3 text-right space-x-2 whitespace-nowrap">
                        <a href="{{ route('admin.import_receipts.show', $r) }}"
                            class="text-indigo-600 hover:underline">Xem</a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-4 py-8 text-center text-gray-400">
                        Không có phiếu nhập kho.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($receipts->hasPages())
    <div>{{ $receipts->links() }}</div>
    @endif
</div>
@endsection