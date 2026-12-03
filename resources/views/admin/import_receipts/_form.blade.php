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
<div class="mb-4 p-3 bg-red-50 border border-red-200 text-red-700 rounded-xl text-sm">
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
    })" class="space-y-6">
    {{-- 1. Thông tin phiếu nhập --}}
    <div class="bg-white rounded-xl shadow-sm p-5 space-y-4">
        <h2 class="text-base font-semibold text-gray-800">Thông tin phiếu nhập</h2>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium mb-1" for="supplier_id">
                    Nhà cung cấp <span class="text-red-500">*</span>
                </label>
                <select name="supplier_id" id="supplier_id" x-model="warehouseId" @disabled(! $isDraft)
                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                    required>
                    <option value="">Chọn nhà cung cấp</option>
                    @foreach ($suppliers as $s)
                    <option value="{{ $s->id }}" @selected((string) old('supplier_id', $r->supplier_id ?? '') ===
                        (string) $s->id)>
                        {{ $s->name }}
                    </option>
                    @endforeach
                </select>
                @error('supplier_id')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label class="block text-sm font-medium mb-1" for="warehouse_id">
                    Kho nhập <span class="text-red-500">*</span>
                </label>
                <select name="warehouse_id" id="warehouse_id" @disabled(! $isDraft)
                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                    required>
                    <option value="">Chọn kho nhập</option>
                    @foreach ($warehouses as $w)
                    <option value="{{ $w->id }}" @selected((string) old('warehouse_id', $r->warehouse_id ?? '') ===
                        (string) $w->id)>
                        {{ $w->name }}
                    </option>
                    @endforeach
                </select>
                @error('warehouse_id')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4"
            style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem;">
            <div style="min-width: 0;">
                <label class="block text-sm font-medium mb-1" for="invoice_symbol">Ký hiệu hoá đơn</label>
                <input type="text" name="invoice_symbol" id="invoice_symbol" @disabled(! $isDraft)
                    value="{{ old('invoice_symbol', $r->invoice_symbol ?? '') }}" maxlength="20"
                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                    style="width: 100%;" />
                @error('invoice_symbol')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div style="min-width: 0;">
                <label class="block text-sm font-medium mb-1" for="invoice_number">Số hoá đơn</label>
                <input type="text" name="invoice_number" id="invoice_number" @disabled(! $isDraft)
                    value="{{ old('invoice_number', $r->invoice_number ?? '') }}" maxlength="50"
                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                    style="width: 100%;" />
                @error('invoice_number')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div style="min-width: 0;">
                <label class="block text-sm font-medium mb-1" for="invoice_date">Ngày hoá đơn</label>
                <input type="date" name="invoice_date" id="invoice_date" @disabled(! $isDraft)
                    value="{{ old('invoice_date', optional($r?->invoice_date)->format('Y-m-d')) }}"
                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                    style="width: 100%;" />
                @error('invoice_date')
                <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium mb-1" for="note">Ghi chú phiếu</label>
            <input type="text" name="note" id="note" @disabled(! $isDraft) value="{{ old('note', $r->note ?? '') }}"
                maxlength="2000"
                class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
            @error('note')
            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>
    </div>

    {{-- 2. Chọn sản phẩm để thêm biến thể --}}
    @if ($isDraft)
    <div class="bg-white rounded-xl shadow-sm p-5 space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex-1 min-w-[240px]">
                <label class="block text-sm font-medium mb-1" for="picker_product">
                    Chọn sản phẩm để lấy biến thể
                </label>
                <select id="picker_product" x-model="selectedProductId" @change="onProductChange()"
                    class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    <option value="">Chọn sản phẩm</option>
                    <template x-for="p in products" :key="p.id">
                        <option :value="String(p.id)" x-text="p.name"></option>
                    </template>
                </select>
            </div>

            <div class="flex items-center gap-2" x-show="currentVariants.length > 0">
                <button type="button" @click="toggleAllVariants()"
                    class="px-3 py-2 rounded border text-xs hover:bg-gray-50">
                    Chọn / Bỏ chọn tất cả
                </button>
                <button type="button" @click="addSelectedVariants()"
                    class="px-4 py-2 rounded bg-indigo-600 text-white text-sm hover:bg-indigo-700">
                    + Thêm biến thể đã chọn
                </button>
            </div>
        </div>

        <template x-if="selectedProductId && currentVariants.length === 0">
            <p class="text-sm text-gray-500">Sản phẩm này chưa có biến thể nào.</p>
        </template>

        <div class="overflow-x-auto border rounded-lg" x-show="currentVariants.length > 0">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600 border-b">
                    <tr>
                        <th class="px-3 py-2 w-10"><input type="checkbox" @change="toggleAllVariants()"
                                :checked="isAllVariantsSelected" class="rounded border-gray-300 text-indigo-600" /></th>
                        <th class="px-3 py-2">SKU</th>
                        <th class="px-3 py-2">Biến thể</th>
                        <th class="px-3 py-2 w-32 text-right">SL</th>
                        <th class="px-3 py-2 w-36 text-right">Đơn giá nhập</th>
                        <th class="px-3 py-2 w-32">VAT</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <template x-for="v in currentVariants" :key="v.id">
                        <tr class="hover:bg-gray-50">
                            <td class="px-3 py-2">
                                <input type="checkbox" x-model="draftMap[v.id].selected"
                                    class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                            </td>
                            <td class="px-3 py-2 font-mono text-xs" x-text="v.sku"></td>
                            <td class="px-3 py-2" x-text="v.name || 'Mặc định'"></td>
                            <td class="px-3 py-2">
                                <input type="number" min="1" max="1000000" x-model.number="draftMap[v.id].quantity"
                                    @input="draftMap[v.id].selected = true"
                                    class="w-full border-gray-300 rounded-md text-sm text-right py-1 px-2" />
                            </td>
                            <td class="px-3 py-2">
                                <input type="number" min="0" step="1" x-model.number="draftMap[v.id].unit_cost"
                                    @input="draftMap[v.id].selected = true"
                                    class="w-full border-gray-300 rounded-md text-sm text-right py-1 px-2" />
                            </td>
                            <td class="px-3 py-2">
                                <select x-model="draftMap[v.id].tax_rate" @change="draftMap[v.id].selected = true"
                                    class="w-full border-gray-300 rounded-md text-sm py-1 px-2">
                                    <option value="">KCT</option>
                                    <option value="0">0%</option>
                                    <option value="5">5%</option>
                                    <option value="8">8%</option>
                                    <option value="10">10%</option>
                                </select>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- 3. Danh sách dòng biến thể trong phiếu --}}
    <div class="bg-white rounded-xl shadow-sm p-5 space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-semibold text-gray-800">
                Chi tiết hàng nhập (<span x-text="items.length"></span> dòng)
            </h2>
        </div>

        @error('details')
        <p class="text-sm text-red-600">{{ $message }}</p>
        @enderror
        @error('details.*')
        <p class="text-sm text-red-600">{{ $message }}</p>
        @enderror

        <div class="overflow-x-auto border rounded-lg">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50 text-gray-600 border-b">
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
                <tbody class="divide-y">
                    <template x-for="(row, idx) in items" :key="row.product_variant_id">
                        <tr class="hover:bg-gray-50">
                            <td class="px-3 py-2">
                                <div class="font-medium text-gray-900" x-text="row.product_name"></div>
                                <div class="text-xs text-gray-500" x-text="row.variant_name" x-show="row.variant_name">
                                </div>
                                <input type="hidden" :name="`details[${idx}][product_variant_id]`"
                                    :value="row.product_variant_id" />
                            </td>
                            <td class="px-3 py-2 font-mono text-xs" x-text="row.sku"></td>
                            <td class="px-3 py-2">
                                <input type="number" min="1" max="1000000" required @disabled(! $isDraft)
                                    :name="`details[${idx}][quantity]`" x-model.number="row.quantity"
                                    class="w-full border-gray-300 rounded-md text-sm text-right py-1 px-2" />
                            </td>
                            <td class="px-3 py-2">
                                <input type="number" min="0" step="1" required @disabled(! $isDraft)
                                    :name="`details[${idx}][unit_cost]`" x-model.number="row.unit_cost"
                                    class="w-full border-gray-300 rounded-md text-sm text-right py-1 px-2" />
                            </td>
                            <td class="px-3 py-2">
                                <input type="number" min="0" step="1" @disabled(! $isDraft)
                                    :name="`details[${idx}][discount_amount]`" x-model.number="row.discount_amount"
                                    class="w-full border-gray-300 rounded-md text-sm text-right py-1 px-2" />
                            </td>
                            <td class="px-3 py-2">
                                <select @disabled(! $isDraft) :name="`details[${idx}][tax_rate]`" x-model="row.tax_rate"
                                    class="w-full border-gray-300 rounded-md text-sm py-1 px-2">
                                    <option value="">KCT</option>
                                    <option value="0">0%</option>
                                    <option value="5">5%</option>
                                    <option value="8">8%</option>
                                    <option value="10">10%</option>
                                </select>
                            </td>
                            <td class="px-3 py-2 text-right font-medium" x-text="formatMoney(lineTotal(row))"></td>
                            @if ($isDraft)
                            <td class="px-3 py-2 text-right">
                                <button type="button" @click="removeItem(idx)"
                                    class="text-red-600 hover:underline text-xs">
                                    Xoá
                                </button>
                            </td>
                            @endif
                        </tr>
                    </template>
                    <tr x-show="items.length === 0">
                        <td colspan="{{ $isDraft ? 8 : 7 }}" class="px-4 py-6 text-center text-sm text-gray-500">
                            Chưa có biến thể nào trong phiếu. Hãy chọn sản phẩm ở phía trên để thêm.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1" for="discount_amount">Giảm giá phiếu (đ)</label>
                    <input type="number" min="0" step="1" name="discount_amount" id="discount_amount" @disabled(!
                        $isDraft) x-model.number="headerDiscount"
                        class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                </div>

                <div>
                    <label class="block text-sm font-medium mb-1" for="shipping_fee">Phí vận chuyển (đ)</label>
                    <input type="number" min="0" step="1" name="shipping_fee" id="shipping_fee" @disabled(! $isDraft)
                        x-model.number="headerShipping"
                        class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                </div>
            </div>

            <div class="bg-gray-50 rounded-lg p-4 space-y-1.5 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-600">Tạm tính:</span>
                    <span class="font-medium" x-text="formatMoney(subtotal())"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Giảm giá dòng:</span>
                    <span x-text="'-' + formatMoney(lineDiscountTotal())"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Giảm giá phiếu:</span>
                    <span x-text="'-' + formatMoney(Math.max(0, Number(headerDiscount) || 0))"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">Phí vận chuyển:</span>
                    <span x-text="'+' + formatMoney(Math.max(0, Number(headerShipping) || 0))"></span>
                </div>
                <div class="flex justify-between">
                    <span class="text-gray-600">VAT ước tính:</span>
                    <span x-text="'+' + formatMoney(estimatedTax())"></span>
                </div>
                <div class="flex justify-between pt-2 border-t text-base font-semibold">
                    <span>Tổng ước tính:</span>
                    <span x-text="formatMoney(estimatedTotal())"></span>
                </div>
            </div>
        </div>
    </div>

    {{-- Chỉ 1 bộ nút hành động ở cuối form --}}
    @if ($isDraft)
    <div class="flex items-center gap-3">
        <button type="submit" class="px-4 py-2 rounded bg-indigo-600 text-white text-sm hover:bg-indigo-700">
            Lưu phiếu nháp
        </button>
        <a href="{{ route('admin.import_receipts.index') }}"
            class="px-4 py-2 rounded border bg-white text-sm hover:bg-gray-50">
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
                    nextMap[v.id] = {
                        selected: false,
                        quantity: 1,
                        unit_cost: Number(v.cost_price) || 0,
                        tax_rate: '',
                    };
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

                    const qty = Math.max(1, parseInt(draft.quantity, 10) || 1);
                    const cost = Math.max(0, parseInt(draft.unit_cost, 10) || 0);
                    const tax = draft.tax_rate === '' ? '' : String(draft.tax_rate);

                    const existing = this.items.find(it => Number(it.product_variant_id) ===
                        Number(v.id));
                    if (existing) {
                        existing.quantity = (parseInt(existing.quantity, 10) || 0) + qty;
                        existing.unit_cost = cost;
                        existing.tax_rate = tax;
                    } else {
                        this.items.push({
                            product_variant_id: Number(v.id),
                            product_name: productName,
                            variant_name: v.name || '',
                            sku: v.sku || '',
                            quantity: qty,
                            unit_cost: cost,
                            discount_amount: 0,
                            tax_rate: tax,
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