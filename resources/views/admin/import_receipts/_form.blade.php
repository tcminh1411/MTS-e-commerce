@php
$r = $receipt ?? null;
$isDraft = ! $r || $r->isDraft();
$rawOldDetails = old('details');

if (is_array($rawOldDetails)) {
$variantMap = ($variants ?? collect())->keyBy('id');
$bootDetails = collect($rawOldDetails)->map(function ($row) use ($variantMap) {
$vid = (int) ($row['product_variant_id'] ?? 0);
$v = $variantMap->get($vid);
$prodName = $v?->product?->name ?? 'Biến thể #' . $vid;
$varName = $v?->name ?? '';

return [
'product_variant_id' => $vid,
'product_name' => $prodName,
'variant_name' => $varName,
'sku' => $v?->sku ?? '',
'quantity' => (int) ($row['quantity'] ?? 1),
'unit_cost' => (int) ($row['unit_cost'] ?? 0),
'discount_amount' => (int) ($row['discount_amount'] ?? 0),
'tax_rate' => array_key_exists('tax_rate', $row) && $row['tax_rate'] !== null && $row['tax_rate'] !== ''
? (string) $row['tax_rate']
: '',
];
})->values();
} else {
$bootDetails = collect($initialDetails ?? [])->values();
}
@endphp

@if ($errors->any())
<div class="mb-3 sm:mb-4 p-3 bg-red-50 border border-red-200 text-red-700 rounded-lg sm:rounded-xl text-xs sm:text-sm">
    <ul class="list-disc pl-5 space-y-1">
        @foreach ($errors->all() as $e)
        <li>{{ $e }}</li>
        @endforeach
    </ul>
</div>
@endif

<div x-data="importReceiptForm({
        products: @js($products ?? []),
        initialItems: @js($bootDetails),
        headerDiscount: @js((int) old('discount_amount', $r->discount_amount ?? 0)),
        headerShipping: @js((int) old('shipping_fee', $r->shipping_fee ?? 0)),
        warehouseId: @js((string) old('warehouse_id', $r->warehouse_id ?? '')),
    })" class="space-y-3 sm:space-y-6">
    {{-- 1. Thông tin phiếu nhập --}}
    <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4 space-y-3 sm:space-y-6">
        <h2 class="font-semibold text-gray-800 text-base sm:text-xl">Thông tin phiếu nhập</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
            <div>
                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="supplier_id">
                    Nhà cung cấp <span class="text-red-500">*</span>
                </x-admin.label>
                <x-admin.select name="supplier_id" id="supplier_id" :disabled="! $isDraft"
                    class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                    required>
                    <option value="">Chọn nhà cung cấp</option>
                    @foreach ($suppliers as $s)
                    <option value="{{ $s->id }}" @selected((string) old('supplier_id', $r->supplier_id ?? '') ===
                        (string) $s->id)>
                        {{ $s->name }}
                    </option>
                    @endforeach
                </x-admin.select>
                @error('supplier_id')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>

            <div>
                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="warehouse_id">
                    Kho nhập <span class="text-red-500">*</span>
                </x-admin.label>
                <x-admin.select name="warehouse_id" id="warehouse_id" x-model="warehouseId" :disabled="! $isDraft"
                    class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                    required>
                    <option value="">Chọn kho nhập</option>
                    @foreach ($warehouses as $w)
                    <option value="{{ $w->id }}" @selected((string) old('warehouse_id', $r->warehouse_id ?? '') ===
                        (string) $w->id)>
                        {{ $w->name }}
                    </option>
                    @endforeach
                </x-admin.select>
                @error('warehouse_id')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-2 sm:gap-4 md:grid-cols-3">
            <div class="min-w-0">
                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="invoice_symbol">Ký hiệu hoá đơn</x-admin.label>
                <x-admin.input type="text" name="invoice_symbol" id="invoice_symbol" :disabled="! $isDraft"
                    value="{{ old('invoice_symbol', $r->invoice_symbol ?? '') }}" maxlength="20"
                    class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                @error('invoice_symbol')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>

            <div class="min-w-0">
                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="invoice_number">Số hoá đơn</x-admin.label>
                <x-admin.input type="text" name="invoice_number" id="invoice_number" :disabled="! $isDraft"
                    value="{{ old('invoice_number', $r->invoice_number ?? '') }}" maxlength="50"
                    class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                @error('invoice_number')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>

            <div class="min-w-0">
                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="invoice_date">Ngày hoá đơn</x-admin.label>
                <x-admin.input type="date" name="invoice_date" id="invoice_date" :disabled="! $isDraft"
                    value="{{ old('invoice_date', optional($r?->invoice_date)->format('Y-m-d')) }}"
                    class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                @error('invoice_date')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>
        </div>

        <div>
            <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="note">Ghi chú phiếu</x-admin.label>
            <x-admin.input type="text" name="note" id="note" :disabled="! $isDraft" value="{{ old('note', $r->note ?? '') }}"
                maxlength="2000"
                class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
            @error('note')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    {{-- 2. Chọn sản phẩm để thêm biến thể --}}
    @if ($isDraft)
    <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4 space-y-3 sm:space-y-6">
        <div class="flex items-end gap-2 sm:gap-4 flex-col sm:flex-row sm:items-center sm:justify-between">
            <div class="flex-1 md:min-w-[240px] w-full">
                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="picker_product">
                    Chọn sản phẩm để lấy biến thể
                </x-admin.label>
                <x-admin.select id="picker_product" x-model="selectedProductId" @change="onProductChange()"
                    class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    <option value="">Chọn sản phẩm</option>
                    <template x-for="p in products" :key="p.id">
                        <option x-bind:value="String(p.id)" x-text="p.name"></option>
                    </template>
                </x-admin.select>
            </div>

            <div class="flex items-center gap-2" x-show="currentVariants.length > 0">
                <button type="button" @click="addSelectedVariants()"
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 rounded-lg sm:rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                    <x-icon name="plus" />
                    Thêm biến thể đã chọn
                </button>
            </div>
        </div>

        <template x-if="selectedProductId && currentVariants.length === 0">
            <p class="text-gray-500 text-xs sm:text-sm">Sản phẩm này chưa có biến thể nào.</p>
        </template>

        <div class="overflow-visible bg-transparent" x-show="currentVariants.length > 0">
            <x-admin.table class="w-full text-left text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-gray-600 border-b">
                    <tr>
                        <th class="px-3 py-2 w-10"><x-admin.input type="checkbox" @change="toggleAllVariants()"
                                x-bind:checked="isAllVariantsSelected" class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600" /></th>
                        <th class="px-3 py-2">SKU</th>
                        <th class="px-3 py-2">Biến thể</th>
                        <th class="px-3 py-2 w-36 text-right">Tồn kho tại kho nhập</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    <template x-for="v in currentVariants" :key="v.id">
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 hover:bg-gray-50">
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Chọn</span>
                                <x-admin.input type="checkbox" x-model="draftMap[v.id].selected"
                                    class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-xs sm:text-sm"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SKU</span><div x-text="v.sku"></div></td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Biến thể</span><div x-text="v.name || 'Mặc định'"></div></td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right font-medium"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tồn kho tại kho nhập</span><div x-text="stockOf(v.id)"></div></td>
                        </tr>
                    </template>
                </tbody>
            </x-admin.table>
        </div>
    </div>
    @endif

    {{-- 3. Danh sách dòng biến thể trong phiếu --}}
    <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4 space-y-3 sm:space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-gray-800 text-base sm:text-xl">
                Chi tiết hàng nhập (<span x-text="items.length"></span> dòng)
            </h2>
        </div>

        @error('details')
        <x-admin.error class="text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
        @error('details.*')
        <x-admin.error class="text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror

        <div class="overflow-visible bg-transparent">
            <x-admin.table class="w-full text-left text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-gray-600 border-b">
                    <tr>
                        <th class="px-3 py-2">Sản phẩm / Biến thể</th>
                        <th class="px-3 py-2">SKU</th>
                        <th class="px-3 py-2 w-28 text-right">SL *</th>
                        <th class="px-3 py-2 w-36 text-right">Đơn giá *</th>
                        <th class="px-3 py-2 w-32 text-right">Giảm dòng</th>
                        <th class="px-3 py-2 w-28">VAT</th>
                        <th class="px-3 py-2 w-36 text-right">Thành tiền</th>
                        @if ($isDraft)
                        <th class="px-3 py-2 w-16"></th>
                        @endif
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    <template x-for="(row, idx) in items" :key="row.product_variant_id">
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 hover:bg-gray-50">
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm / Biến thể</span>
                                <div class="font-medium text-gray-900" x-text="row.product_name"></div>
                                <div class="text-gray-500 text-xs sm:text-sm" x-text="row.variant_name" x-show="row.variant_name">
                                </div>
                                <x-admin.input type="hidden" x-bind:name="`details[${idx}][product_variant_id]`"
                                    x-bind:value="row.product_variant_id" />
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-xs sm:text-sm"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SKU</span><div x-text="row.sku"></div></td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SL *</span>
                                <x-admin.input type="number" min="1" max="1000000" required :disabled="! $isDraft"
                                    x-bind:name="`details[${idx}][quantity]`" x-model.number="row.quantity"
                                    class="w-full border-gray-300 rounded-lg sm:rounded-xl text-right py-1 px-2 text-sm" />
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Đơn giá *</span>
                                <x-admin.input type="number" min="0" step="1" required :disabled="! $isDraft"
                                    x-bind:name="`details[${idx}][unit_cost]`" x-model="row.unit_cost"
                                    class="w-full border-gray-300 rounded-lg sm:rounded-xl text-right py-1 px-2 text-sm" />
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Giảm dòng</span>
                                <x-admin.input type="number" min="0" step="1" :disabled="! $isDraft"
                                    x-bind:name="`details[${idx}][discount_amount]`" x-model.number="row.discount_amount"
                                    class="w-full border-gray-300 rounded-lg sm:rounded-xl text-right py-1 px-2 text-sm" />
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">VAT</span>
                                <x-admin.select :disabled="! $isDraft" x-bind:name="`details[${idx}][tax_rate]`" x-model="row.tax_rate"
                                    class="w-full border-gray-300 rounded-lg sm:rounded-xl py-1 px-2 text-sm">
                                    <option value="">KCT</option>
                                    <option value="0">0%</option>
                                    <option value="5">5%</option>
                                    <option value="8">8%</option>
                                    <option value="10">10%</option>
                                </x-admin.select>
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right font-medium"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thành tiền</span><div x-text="formatMoney(lineTotal(row))"></div></td>
                            @if ($isDraft)
                            <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                                <x-admin.action-button type="button" @click="removeItem(idx)" label="Xoá" icon="delete" icon-only />
                            </div></td>
                            @endif
                        </tr>
                    </template>
                    <tr x-show="items.length === 0" class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td colspan="{{ $isDraft ? 8 : 7 }}" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-500 text-xs sm:text-sm">
                            Chưa có biến thể nào trong phiếu. Hãy chọn sản phẩm ở phía trên để thêm.
                        </td>
                    </tr>
                </tbody>
            </x-admin.table>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4 pt-2">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
                <div>
                    <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="discount_amount">Giảm giá phiếu (đ)</x-admin.label>
                    <x-admin.input type="number" min="0" step="1" name="discount_amount" id="discount_amount" :disabled="!
                        $isDraft" x-model.number="headerDiscount"
                        class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                </div>

                <div>
                    <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="shipping_fee">Phí vận chuyển (đ)</x-admin.label>
                    <x-admin.input type="number" min="0" step="1" name="shipping_fee" id="shipping_fee" :disabled="! $isDraft"
                        x-model.number="headerShipping"
                        class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                </div>
            </div>

            <div class="bg-gray-50 rounded-lg sm:rounded-xl p-3 sm:p-4 space-y-1.5 text-xs sm:text-sm">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-gray-600">Tạm tính:</span>
                    <span class="font-medium" x-text="formatMoney(subtotal())"></span>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-gray-600">Giảm giá dòng:</span>
                    <span x-text="'-' + formatMoney(lineDiscountTotal())"></span>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-gray-600">Giảm giá phiếu:</span>
                    <span x-text="'-' + formatMoney(Math.max(0, Number(headerDiscount) || 0))"></span>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-gray-600">Phí vận chuyển:</span>
                    <span x-text="'+' + formatMoney(Math.max(0, Number(headerShipping) || 0))"></span>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-gray-600">VAT ước tính:</span>
                    <span x-text="'+' + formatMoney(estimatedTax())"></span>
                </div>
                <div class="flex pt-2 border-t font-semibold text-xs sm:text-sm flex-col sm:flex-row sm:items-center sm:justify-between">
                    <span>Tổng ước tính:</span>
                    <span x-text="formatMoney(estimatedTotal())"></span>
                </div>
            </div>
        </div>
    </div>

    {{-- Chỉ 1 bộ nút hành động ở cuối form --}}
    @if ($isDraft)
    <div class="flex items-center gap-2 sm:gap-3">
        <button type="submit" class="px-4 py-2 rounded-lg sm:rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
            Lưu phiếu nháp
        </button>
        <a href="{{ route('admin.import_receipts.index') }}"
            class="px-4 py-2 rounded-lg sm:rounded-xl border bg-white hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto">
            Huỷ
        </a>
    </div>
    @endif
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('importReceiptForm', ({
            products,
            initialItems,
            headerDiscount,
            headerShipping,
            warehouseId,
        }) => ({
            products: products || [],
            selectedProductId: '',
            currentVariants: [],
            draftMap: {},
            items: initialItems || [],
            headerDiscount: Number(headerDiscount) || 0,
            headerShipping: Number(headerShipping) || 0,
            warehouseId: String(warehouseId || ''),

            stockOf(variantId) {
                if (!this.warehouseId) return 0;
                const all = this.products.flatMap(p => p.variants || []);
                const v = all.find(v => String(v.id) === String(variantId));
                if (!v || !v.stocks) return 0;
                return Number(v.stocks[this.warehouseId] || 0);
            },

            onProductChange() {
                const prod = this.products.find(p => String(p.id) === String(this.selectedProductId));
                this.currentVariants = prod ? prod.variants : [];
                const nextMap = {};
                this.currentVariants.forEach(v => {
                    nextMap[v.id] = { selected: false };
                });
                this.draftMap = nextMap;
            },

            toggleAllVariants() {
                const allSelected = this.currentVariants.length > 0 &&
                    this.currentVariants.every(v => !!this.draftMap[v.id]?.selected);
                this.currentVariants.forEach(v => {
                    if (this.draftMap[v.id]) {
                        this.draftMap[v.id].selected = !allSelected;
                    }
                });
            },

            addSelectedVariants() {
                const prod = this.products.find(p => String(p.id) === String(this.selectedProductId));
                const productName = prod ? prod.name : 'Sản phẩm';

                this.currentVariants.forEach(v => {
                    const draft = this.draftMap[v.id];
                    if (!draft || !draft.selected) return;

                    const existing = this.items.find(it => Number(it.product_variant_id) ===
                        Number(v.id));
                    if (existing) {
                        draft.selected = false;
                        return;
                    } else {
                        this.items.push({
                            product_variant_id: Number(v.id),
                            product_name: productName,
                            variant_name: v.name || '',
                            sku: v.sku || '',
                            quantity: 1,
                            unit_cost: Number(v.cost_price) || 0,
                            discount_amount: 0,
                            tax_rate: '',
                        });
                    }

                    draft.selected = false;
                });
            },

            removeItem(idx) {
                this.items.splice(idx, 1);
            },

            lineGross(row) {
                const qty = Math.max(0, Number(row.quantity) || 0);
                const cost = Math.max(0, Number(row.unit_cost) || 0);
                return qty * cost;
            },

            lineTaxable(row) {
                return Math.max(0, this.lineGross(row) - Math.max(0, Number(row.discount_amount) || 0));
            },

            lineTax(row) {
                if (row.tax_rate === '' || row.tax_rate === null || row.tax_rate === undefined) {
                    return 0;
                }
                const rate = Number(row.tax_rate) || 0;
                return Math.round(this.lineTaxable(row) * rate / 100);
            },

            lineTotal(row) {
                return this.lineTaxable(row) + this.lineTax(row);
            },

            subtotal() {
                return this.items.reduce((sum, r) => sum + this.lineGross(r), 0);
            },

            lineDiscountTotal() {
                return this.items.reduce((sum, r) => sum + Math.max(0, Number(r.discount_amount) || 0),
                    0);
            },

            estimatedTax() {
                return this.items.reduce((sum, r) => sum + this.lineTax(r), 0);
            },

            estimatedTotal() {
                const sub = this.subtotal();
                const lineDisc = this.lineDiscountTotal();
                const headDisc = Math.max(0, Number(this.headerDiscount) || 0);
                const ship = Math.max(0, Number(this.headerShipping) || 0);
                return Math.max(0, sub - lineDisc - headDisc) + ship + this.estimatedTax();
            },

            formatMoney(val) {
                return (Number(val) || 0).toLocaleString('vi-VN') + 'đ';
            },
            get isAllVariantsSelected() {
                return this.currentVariants.length > 0 &&
                    this.currentVariants.every(v => !!this.draftMap[v.id]?.selected);
            },
        }));
    });
</script>