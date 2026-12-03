@extends('layouts.admin')
@section('title', 'Phiếu ' . $receipt->code)

@section('content')
<div x-data="{ showConfirm: false, showCancel: false }">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">Phiếu {{ $receipt->code }}</h1>
            <p class="text-sm text-gray-500">
                <a href="{{ route('admin.import_receipts.index') }}"
                    class="inline-flex items-center gap-1 text-sm text-indigo-600 hover:underline">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                    </svg>
                    Quay lại danh sách
                </a>
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.import-receipts.print', $receipt->id) }}" target="_blank"
                class="shrink-0 rounded bg-gray-900 px-4 py-2 text-sm text-white hover:bg-black">
                🖨 In phiếu nhập
            </a>

            @if ($receipt->isDraft())
            <button type="button" @click="showConfirm = true"
                class="shrink-0 rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">
                Xác nhận nhập kho
            </button>
            @endif

            @if ($receipt->isCompleted())
            <button type="button" @click="showCancel = true"
                class="shrink-0 rounded bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">
                Huỷ phiếu
            </button>
            @endif

            @if ($receipt->isDraft())
            <a href="{{ route('admin.import_receipts.edit', $receipt) }}"
                class="shrink-0 rounded bg-indigo-600 px-4 py-2 text-sm text-white hover:bg-indigo-700">
                Sửa phiếu
            </a>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 bg-white p-4 rounded border">
        <div>NCC: <strong>{{ $receipt->supplier?->name }}</strong></div>
        <div>Kho: <strong>{{ $receipt->warehouse?->name }}</strong></div>
        <div>Trạng thái: <strong>{{ \App\Models\ImportReceipt::STATUSES[$receipt->status] }}</strong></div>
        <div>Ngày HĐ: {{ $receipt->invoice_date?->format('d/m/Y') ?? '—' }}</div>
        <div>Ký hiệu / số HĐ: {{ $receipt->invoice_symbol ?? '—' }} / {{ $receipt->invoice_number ?? '—' }}</div>
        <div>Tạo bởi: {{ $receipt->creator?->full_name ?? '—' }}</div>
        @if ($receipt->confirmed_at)
        <div>Xác nhận bởi: <strong>{{ $receipt->confirmer?->full_name }}</strong> lúc
            {{ $receipt->confirmed_at->format('d/m/Y H:i') }}
        </div>
        @endif
        @if ($receipt->note)
        <div>Ghi chú: {{ $receipt->note }}</div>
        @endif
    </div>

    <table class="w-full bg-white border mt-4">
        <thead class="bg-gray-50">
            <tr>
                <th class="p-2 text-left">Sản phẩm</th>
                <th class="p-2 text-left">SKU</th>
                <th class="p-2 text-right">SL</th>
                <th class="p-2 text-right">Đơn giá</th>
                <th class="p-2 text-right">Giảm</th>
                <th class="p-2 text-right">VAT</th>
                <th class="p-2 text-right">Thành tiền</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($receipt->details as $d)
            <tr class="border-t">
                <td class="p-2">{{ $d->product_name }}</td>
                <td class="p-2">{{ $d->sku }}</td>
                <td class="p-2 text-right">{{ number_format($d->quantity) }}</td>
                <td class="p-2 text-right">{{ vnd($d->unit_cost) }}</td>
                <td class="p-2 text-right">{{ vnd($d->discount_amount) }}</td>
                <td class="p-2 text-right">{{ $d->tax_rate === null ? 'KCT' : $d->tax_rate . '%' }}
                    ({{ vnd($d->tax_amount) }})</td>
                <td class="p-2 text-right">{{ vnd($d->line_total) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="border-t font-semibold">
                <td colspan="6" class="p-2 text-right">Subtotal</td>
                <td class="p-2 text-right">{{ vnd($receipt->subtotal) }}</td>
            </tr>
            <tr>
                <td colspan="6" class="p-2 text-right">Giảm giá phiếu</td>
                <td class="p-2 text-right">-{{ vnd($receipt->discount_amount) }}</td>
            </tr>
            <tr>
                <td colspan="6" class="p-2 text-right">Phí VC</td>
                <td class="p-2 text-right">+{{ vnd($receipt->shipping_fee) }}</td>
            </tr>
            <tr>
                <td colspan="6" class="p-2 text-right">VAT</td>
                <td class="p-2 text-right">+{{ vnd($receipt->tax_amount) }}</td>
            </tr>
            <tr class="border-t font-semibold">
                <td colspan="6" class="p-2 text-right">Tổng cộng</td>
                <td class="p-2 text-right">{{ vnd($receipt->total) }}</td>
            </tr>
        </tfoot>
    </table>

    {{-- Modal Xác nhận nhập kho --}}
    <div x-show="showConfirm" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        style="display: none;">
        <div @click.away="showConfirm = false" class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
            <h3 class="text-lg font-semibold text-gray-900">Xác nhận nhập kho?</h3>
            <p class="mt-2 text-sm text-gray-600">
                Xác nhận phiếu <span class="font-semibold">{{ $receipt->code }}</span> sẽ cộng tồn kho.
            </p>
            <form method="POST" action="{{ route('admin.import_receipts.confirm', $receipt) }}">
                @csrf
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" @click="showConfirm = false"
                        class="rounded border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                        Huỷ
                    </button>
                    <button type="submit" class="rounded bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700">
                        Đồng ý xác nhận
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Huỷ phiếu --}}
    <div x-show="showCancel" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        style="display: none;">
        <div @click.away="showCancel = false" class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
            <h3 class="text-lg font-semibold text-gray-900">Huỷ phiếu nhập?</h3>
            <p class="mt-2 text-sm text-gray-600">
                Huỷ phiếu <span class="font-semibold">{{ $receipt->code }}</span> sẽ đảo tồn kho về như trước khi nhập.
            </p>
            <form method="POST" action="{{ route('admin.import_receipts.cancel', $receipt) }}">
                @csrf
                <input name="reason" placeholder="Lý do huỷ (bắt buộc)" required
                    class="mt-4 w-full rounded border-gray-300 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" @click="showCancel = false"
                        class="rounded border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                        Hủy
                    </button>
                    <button type="submit" class="rounded bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700">
                        Đồng ý huỷ
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection