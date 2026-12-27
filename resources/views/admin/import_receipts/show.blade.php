@extends('layouts.admin')
@section('title', 'Phiếu ' . $receipt->code)

@section('content')
<div x-data="{ showConfirm: false, action: 'confirm' }">
    <div class="mb-3 sm:mb-6 flex gap-2 sm:gap-4 flex-col sm:flex-row sm:items-center sm:justify-between">
        <h1 class="font-bold text-base sm:text-xl">Phiếu {{ $receipt->code }}</h1>

        <div class="flex flex-wrap items-center justify-end gap-2 flex-col sm:flex-row sm:justify-end">
                <a href="{{ route('admin.import-receipts.print', $receipt->id) }}" target="_blank"
                    class="shrink-0 rounded-lg sm:rounded-xl bg-gray-900 px-4 py-2 text-white hover:bg-black text-xs sm:text-sm">
                    🖨 In phiếu nhập
                </a>

                @if ($receipt->isDraft() && auth()->user()->can('import-receipt.approve'))
                <button type="button" @click="action = 'confirm'; showConfirm = true"
                    class="shrink-0 rounded-lg sm:rounded-xl bg-green-600 px-4 py-2 text-white hover:bg-green-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                    Xác nhận nhập kho
                </button>
                @endif

                @if ($canCancel)
                <button type="button" @click="action = 'cancel'; showConfirm = true"
                    class="shrink-0 rounded-lg sm:rounded-xl bg-red-600 px-4 py-2 text-white hover:bg-red-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                    Huỷ phiếu
                </button>
                @elseif ($receipt->isCompleted() && auth()->user()->can('import-receipt.cancel'))
                    <p class="text-sm text-amber-700">Cần đối soát tồn kho và giá vốn trước khi hủy phiếu này.</p>
                @endif

                @if ($receipt->isDraft() && auth()->user()->can('import-receipt.update'))
                <x-admin.edit-link :href="route('admin.import_receipts.edit', $receipt)" />
                @endif
                <x-admin.back-button :href="route('admin.import_receipts.index')" />
        </div>
    </div>

    @foreach ($errors->all() as $error)
        <p role="alert" class="mb-2 text-sm text-red-600">{{ $error }}</p>
    @endforeach
    <div class="grid grid-cols-1 md:grid-cols-3 gap-2 sm:gap-4 bg-white p-3 sm:p-4 rounded-lg sm:rounded-xl border">
        <div>NCC: <strong>{{ $receipt->supplier?->name }}</strong></div>
        <div>Kho: <strong>{{ $receipt->warehouse?->name }}</strong></div>
        <div>Trạng thái: <strong>{{ \App\Models\ImportReceipt::STATUSES[$receipt->status] }}</strong></div>
        <div>Ngày HĐ: {{ $receipt->invoice_date?->format('d/m/Y') ?? '-' }}</div>
        <div>Ký hiệu / số HĐ: {{ $receipt->invoice_symbol ?? '-' }} / {{ $receipt->invoice_number ?? '-' }}</div>
        <div>Tạo bởi: {{ $receipt->creator?->full_name ?? '-' }}</div>
        @if ($receipt->confirmed_at)
        <div>Xác nhận bởi: <strong>{{ $receipt->confirmer?->full_name }}</strong> lúc
            {{ $receipt->confirmed_at->format('d/m/Y H:i') }}
        </div>
        @endif
        @if ($receipt->note)
        <div>Ghi chú: {{ $receipt->note }}</div>
        @endif
    </div>

    <x-admin.table class="w-full mt-4 text-xs sm:text-sm">
        <thead class="hidden md:table-header-group bg-gray-50">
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
        <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
            @foreach ($receipt->details as $d)
            <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:border-t">
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm</span>{{ $d->product_name }}</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SKU</span>{{ $d->sku }}</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SL</span>{{ number_format($d->quantity) }}</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Đơn giá</span>{{ vnd($d->unit_cost) }}</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Giảm</span>{{ vnd($d->discount_amount) }}</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">VAT</span>{{ $d->tax_rate === null ? 'KCT' : $d->tax_rate . '%' }}
                    ({{ vnd($d->tax_amount) }})</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thành tiền</span>{{ vnd($d->line_total) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-footer-group">
            <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:border-t font-semibold">
                <td colspan="6" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right">Subtotal</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Subtotal</span>{{ vnd($receipt->subtotal) }}</td>
            </tr>
            <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                <td colspan="6" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right">Giảm giá phiếu</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Giảm giá phiếu</span>-{{ vnd($receipt->discount_amount) }}</td>
            </tr>
            <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                <td colspan="6" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right">Phí VC</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Phí VC</span>+{{ vnd($receipt->shipping_fee) }}</td>
            </tr>
            <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                <td colspan="6" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right">VAT</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">VAT</span>+{{ vnd($receipt->tax_amount) }}</td>
            </tr>
            <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:border-t font-semibold">
                <td colspan="6" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right">Tổng cộng</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tổng cộng</span>{{ vnd($receipt->total) }}</td>
            </tr>
        </tfoot>
    </x-admin.table>

    {{-- Modal xác nhận thao tác phiếu nhập --}}
    <div x-show="showConfirm" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4"
        style="display: none;">
        <div @click.away="showConfirm = false" class="w-full max-w-md rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-xl">
            <h3 class="font-semibold text-gray-900 text-base sm:text-xl"
                x-text="action === 'cancel' ? 'Huỷ phiếu nhập?' : 'Xác nhận nhập kho?'"></h3>
            <p x-show="action === 'confirm'" class="mt-2 text-gray-600 text-xs sm:text-sm">
                Xác nhận phiếu <span class="font-semibold">{{ $receipt->code }}</span> sẽ cộng tồn kho.
            </p>
            <p x-show="action === 'cancel'" class="mt-2 text-gray-600 text-xs sm:text-sm">
                Huỷ phiếu <span class="font-semibold">{{ $receipt->code }}</span> sẽ đảo tồn kho về như trước khi nhập.
            </p>
            <form method="POST"
                :action="action === 'cancel' ? '{{ route('admin.import_receipts.cancel', $receipt) }}' : '{{ route('admin.import_receipts.confirm', $receipt) }}'">
                @csrf
                <template x-if="action === 'cancel'">
                    <x-admin.input name="reason" maxlength="1000" placeholder="Lý do huỷ (bắt buộc)" required
                        class="mt-4 w-full rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                </template>
                <div class="mt-6 flex justify-end gap-2 flex-col sm:flex-row sm:justify-end">
                    <button type="button" @click="showConfirm = false"
                        class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                        Huỷ
                    </button>
                    <button type="submit" class="rounded-lg sm:rounded-xl px-4 py-2 text-white text-xs sm:text-sm min-h-10 w-full sm:w-auto"
                        :class="action === 'cancel' ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700'"
                        x-text="action === 'cancel' ? 'Đồng ý huỷ' : 'Đồng ý xác nhận'">
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection