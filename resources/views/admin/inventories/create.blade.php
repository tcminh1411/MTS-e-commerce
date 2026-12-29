@extends ('layouts.admin')
@section ('title', 'Thêm nhập / xuất kho')
@section ('page_title', 'Thêm nhập / xuất kho')

@section ('content')
<x-admin.form-page title="Thêm nhập / xuất kho hàng loạt"
    :back-url="route('admin.inventories.index')" wide>
<div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4 max-w-6xl" id="bulkWrap" data-products='@json($products)'
    data-type='@json(old('type', 'in' ))' data-warehouse='@json(old('warehouse_id', $selectedWarehouseId ?? '' ))'
    x-data="inventoryBulkForm">
    <form id="bulkForm" method="POST" action="{{ route('admin.inventories.store') }}" @submit.prevent="openConfirm()">
        @csrf
        <input type="hidden" name="request_id" value="{{ Str::uuid() }}">
        @foreach ($errors->all() as $error)
            <p role="alert" class="mb-2 text-sm text-red-600">{{ $error }}</p>
        @endforeach
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-2 sm:gap-4 mb-3 sm:mb-6 pb-6 border-b">
            <div>
                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="warehouse_id">Kho <span
                        class="text-red-500">*</span></x-admin.label>
                <x-admin.select name="warehouse_id" id="warehouse_id" x-model="warehouseId" required
                    class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Chọn kho</option>
                    @foreach ($warehouses as $w)
                    <option value="{{ $w->id }}" @selected(old('warehouse_id', $selectedWarehouseId)==$w->
                        id)>{{ $w->code }} - {{ $w->name }}</option>
                    @endforeach
                </x-admin.select>
                @error ('warehouse_id') <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error> @enderror
            </div>
            <div>
                <x-admin.label class="block font-medium mb-2 text-xs sm:text-sm">Loại thao tác <span class="text-red-500">*</span></x-admin.label>
                <div class="flex flex-row items-center gap-2 sm:gap-4 lg:gap-6 mt-1 flex-wrap lg:flex-nowrap">
                    <x-admin.label class="inline-flex items-center gap-2 cursor-pointer whitespace-nowrap">
                        <x-admin.input type="radio" name="type" value="in" x-model="actionType" required
                            :checked="old('type', 'in') === 'in'"
                            class="text-indigo-600 focus:ring-indigo-500" />
                        <span class="text-gray-700 text-xs sm:text-sm">Nhập kho (+)</span>
                    </x-admin.label>
                    <x-admin.label class="inline-flex items-center gap-2 cursor-pointer whitespace-nowrap">
                        <x-admin.input type="radio" name="type" value="out" x-model="actionType"
                            :checked="old('type') === 'out'"
                            class="text-indigo-600 focus:ring-indigo-500" />
                        <span class="text-gray-700 text-xs sm:text-sm">Xuất kho (-)</span>
                    </x-admin.label>
                    <x-admin.label class="inline-flex items-center gap-2 cursor-pointer whitespace-nowrap">
                        <x-admin.input type="radio" name="type" value="adjust" x-model="actionType"
                            :checked="old('type') === 'adjust'"
                            class="text-indigo-600 focus:ring-indigo-500" />
                        <span class="text-gray-700 text-xs sm:text-sm">Điều chỉnh (Đặt lại)</span>
                    </x-admin.label>
                </div>
                @error ('type') <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error> @enderror
            </div>
        </div>

        <div class="mb-3 sm:mb-6">
            <x-admin.label class="block font-semibold mb-2 text-xs sm:text-sm">Chọn Sản phẩm để thêm biến thể</x-admin.label>
            <div class="flex gap-2 items-start">
                <x-admin.select x-model="selectedProductId" @change="resetVariants()"
                    class="w-full md:w-1/2 border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Chọn sản phẩm</option>
                    <template x-for="p in productsData" :key="p.id">
                        <option x-bind:value="p.id" x-text="p.name"></option>
                    </template>
                </x-admin.select>
                <button type="button" x-show="selectedProductId" @click="addToCart()"
                    class="inline-flex items-center justify-center gap-1.5 px-4 py-2 bg-gray-800 text-white rounded-lg sm:rounded-xl hover:bg-gray-900 whitespace-nowrap text-xs sm:text-sm min-h-10 w-full sm:w-auto"><x-icon name="plus" />Thêm
                    vào danh sách</button>
            </div>
        </div>

        <div x-show="selectedProductId" x-cloak class="border rounded-lg sm:rounded-xl overflow-hidden mb-8 shadow-sm">
            <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-100 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 text-left w-12"><x-admin.input type="checkbox" @change="toggleAll($event)"
                                x-bind:checked="isAllSelected" class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600" /></th>
                        <th class="px-4 py-3 text-left">Biến thể</th>
                        <th class="px-4 py-3 text-left">SKU</th>
                        <th class="px-4 py-3 text-left w-32">Tồn kho</th>
                        <th class="px-4 py-3 text-left w-40">Số lượng</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    <template x-for="variant in availableVariants" :key="variant.id">
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 hover:bg-gray-50">
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Chọn</span><x-admin.input type="checkbox" x-bind:value="variant.id"
                                    x-model="selectedVariantIds" @change="toggleVariant(variant.id)"
                                    class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600" /></td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium text-gray-800" x-text="variant.name"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Biến thể</span></td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500 font-mono text-xs sm:text-sm" x-text="variant.sku"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SKU</span></td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-bold"
                                :class="stockOf(variant.id) > 0 ? 'text-green-600' : 'text-gray-400'"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tồn kho</span><span
                                    x-text="stockOf(variant.id)"></span>
                                <span class="block text-xs text-amber-700" x-show="heldOf(variant.id)" x-text="'Đang giữ ' + heldOf(variant.id)"></span></td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Số lượng</span><x-admin.input type="number" x-bind:min="actionType === 'adjust' ? 0 : 1" step="1" max="2147483647" x-model="quantities[variant.id]"
                                    x-bind:disabled="!selectedVariantIds.includes(String(variant.id))"
                                    class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 disabled:bg-gray-100 disabled:text-gray-400 text-sm"
                                    placeholder="0" /></td>
                        </tr>
                    </template>
                </tbody>
            </x-admin.table>
        </div>

        <div x-show="cart.length > 0" x-cloak class="mb-3 sm:mb-6">
            <h3 class="font-semibold mb-2 text-indigo-700 text-base sm:text-xl">2. Danh sách chờ xử lý (<span
                    x-text="cart.length"></span> biến thể)</h3>
            <div class="border border-indigo-200 rounded-lg sm:rounded-xl overflow-hidden bg-indigo-50/30">
                <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
                    <thead class="hidden md:table-header-group bg-indigo-100/50 text-indigo-800">
                        <tr>
                            <th class="px-4 py-2 text-left">Sản phẩm</th>
                            <th class="px-4 py-2 text-left">Phân loại</th>
                            <th class="px-4 py-2 text-left">SKU</th>
                            <th class="px-4 py-2 text-center w-24">Tồn kho</th>
                            <th class="px-4 py-2 text-center w-24">Số lượng</th>
                            <th class="px-4 py-2 text-center w-16"></th>
                        </tr>
                    </thead>
                    <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 divide-indigo-100 md:table-row-group">
                        <template x-for="(item, index) in cart" :key="item.id">
                            <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium" x-text="item.product_name"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm</span></td>
                                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0" x-text="item.name"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Phân loại</span></td>
                                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500 font-mono text-xs sm:text-sm" x-text="item.sku"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SKU</span></td>
                                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center font-bold" x-text="stockOf(item.id) + (heldOf(item.id) ? ' (giữ ' + heldOf(item.id) + ')' : '')"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tồn kho</span></td>
                                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center font-bold text-indigo-700"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Số lượng</span>
                                    <span x-text="item.quantity"></span>
                                    <x-admin.input type="hidden" x-bind:name="`variants[${index}][id]`"
                                        x-bind:value="item.id" />
                                    <x-admin.input type="hidden" x-bind:name="`variants[${index}][quantity]`"
                                        x-bind:value="item.quantity" />
                                </td>
                                <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">                     <x-admin.action-button type="button" @click="removeFromCart(index)" label="Xoá" icon-only
                                        icon="delete" icon-only />
                                </div></div></td>
                            </tr>
                        </template>
                    </tbody>
                </x-admin.table>
            </div>
        </div>
        @error ('variants') <x-admin.error class="text-red-600 mb-3 sm:mb-4 text-xs sm:text-sm">{{ $message }}</x-admin.error> @enderror

        <div class="border-t pt-4">
            <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="note">Lý do thay đổi tồn kho (bắt buộc)</x-admin.label>
            <textarea name="note" required id="note" rows="2" maxlength="500"
                class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">{{ old('note') }}</textarea>
        </div>

        <div class="mt-3 sm:mt-6 border-t pt-5 flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
            @cannot('inventory.bulk')
            <p x-show="cart.length > 1" class="text-sm text-red-700" role="alert">
                Bạn chỉ được điều chỉnh một biến thể mỗi lần.
            </p>
            @endcannot
            <button type="submit" :disabled="cart.length === 0 || ({{ auth()->user()->can('inventory.bulk') ? 'false' : 'true' }} && cart.length > 1)"
                class="px-5 py-2 rounded-lg sm:rounded-xl bg-indigo-600 text-white font-medium hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed text-xs sm:text-sm min-h-10 w-full sm:w-auto">Lưu
                thay đổi</button>
            <a href="{{ route('admin.inventories.index') }}"
                class="px-5 py-2 rounded-lg sm:rounded-xl border text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto">Huỷ</a>
        </div>
    </form>

    <div x-show="showConfirm" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4"
        style="display: none;">
        <div @click.away="showConfirm = false" class="w-full max-w-md rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-xl">
            <h3 class="font-semibold text-gray-900 text-base sm:text-xl" x-text="confirmTitle"></h3>
            <p class="mt-2 text-gray-600 text-xs sm:text-sm" x-text="confirmDesc"></p>
            <div class="mt-6 flex justify-end gap-2 flex-col sm:flex-row sm:justify-end">
                <button type="button" @click="showConfirm = false"
                    class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm min-h-10 w-full sm:w-auto">Huỷ</button>
                <button type="button" @click="confirmSubmit()"
                    class="rounded-lg sm:rounded-xl bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">Xác nhận</button>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('inventoryBulkForm', () => {
            const el = document.getElementById('bulkWrap');
            const initialProducts = JSON.parse(el.dataset.products || '[]');
            const initType = JSON.parse(el.dataset.type || '"in"');
            const initWarehouse = JSON.parse(el.dataset.warehouse || '""');

            return {
                selectedProductId: '',
                selectedVariantIds: [],
                quantities: {},
                productsData: initialProducts,
                cart: [],
                showConfirm: false,
                actionType: initType,
                warehouseId: initWarehouse,

                get allVariants() {
                    return this.productsData.flatMap(p => p.variants || []);
                },
                stockOf(variantId) {
                    if (!this.warehouseId) return 0;
                    const v = this.allVariants.find(v => String(v.id) === String(variantId));
                    if (!v || !v.stocks) return 0;
                    return Number(v.stocks[this.warehouseId] || 0);
                },

                heldOf(variantId) {
                    const variant = this.allVariants.find(v => String(v.id) === String(variantId));
                    return Number(variant?.held?.[this.warehouseId] || 0);
                },

                get confirmTitle() {
                    return this.actionType === 'out' ? 'Xác nhận xuất kho?' : this.actionType ===
                        'adjust' ? 'Xác nhận điều chỉnh?' : 'Xác nhận nhập kho?';
                },
                get confirmDesc() {
                    return this.actionType === 'out' ?
                        'Bạn sắp xuất kho hàng loạt, không qua phiếu xuất.' : this.actionType ===
                        'adjust' ? 'Bạn sắp điều chỉnh tồn kho hàng loạt.' :
                        'Bạn sắp nhập kho hàng loạt, không qua phiếu nhập.';
                },
                validQuantity(value) {
                    const qty = Number(value);
                    return value !== '' && value != null && Number.isInteger(qty)
                        && qty >= (this.actionType === 'adjust' ? 0 : 1) && qty <= 2147483647;
                },
                openConfirm() {
                    if (this.cart.length === 0) return;
                    if (this.cart.some(item => !this.validQuantity(item.quantity))) {
                        window.notify.warning('Vui lòng kiểm tra lại số lượng cho loại thao tác đã chọn.');
                        return;
                    }
                    if (this.actionType === 'adjust' && this.cart.some(item => item.quantity < this.heldOf(item.id))) {
                        window.notify.warning('Tồn sau kiểm kê không được thấp hơn số lượng đang giữ.');
                        return;
                    }
                    if (this.actionType === 'out' && this.cart.some(item => item.quantity > this.stockOf(item.id) - this.heldOf(item.id))) {
                        window.notify.warning('Số lượng xuất vượt tồn khả dụng tại kho đã chọn. Vui lòng kiểm tra lại.');
                        return;
                    }
                    this.showConfirm = true;
                },
                confirmSubmit() {
                    this.showConfirm = false;
                    const form = document.getElementById('bulkForm');
                    if (form.reportValidity()) form.submit();
                },
                get availableVariants() {
                    if (!this.selectedProductId) return [];
                    let product = this.productsData.find(p => String(p.id) === String(this
                        .selectedProductId));
                    return product ? product.variants : [];
                },
                get isAllSelected() {
                    return this.availableVariants.length > 0 && this.selectedVariantIds.length === this
                        .availableVariants.length;
                },
                toggleAll(e) {
                    if (e.target.checked) {
                        this.selectedVariantIds = this.availableVariants.map(v => String(v.id));
                        this.availableVariants.forEach(v => {
                            let vid = String(v.id);
                            if (!this.quantities[vid] || this.quantities[vid] == 0) this.quantities[
                                vid] = 1;
                        });
                    } else {
                        this.selectedVariantIds = [];
                    }
                },
                toggleVariant(vId) {
                    vId = String(vId);
                    if (this.selectedVariantIds.includes(vId)) {
                        if (!this.quantities[vId] || this.quantities[vId] == 0) {
                            this.quantities[vId] = 1;
                        }
                    }
                },
                resetVariants() {
                    this.selectedVariantIds = [];
                    this.quantities = {};
                },
                addToCart() {
                    if (!this.selectedProductId) return;
                    if (this.selectedVariantIds.length === 0) {
                        window.notify.warning('Vui lòng tích chọn ít nhất 1 biến thể.');
                        return;
                    }
                    let product = this.productsData.find(p => String(p.id) === String(this
                        .selectedProductId));
                    if (!product) return;
                    if (this.selectedVariantIds.some(id => !this.validQuantity(this.quantities[id]))) {
                        window.notify.warning(this.actionType === 'adjust'
                            ? 'Số lượng kiểm kê phải là số nguyên từ 0 trở lên.'
                            : 'Số lượng nhập, xuất phải là số nguyên dương.');
                        return;
                    }
                    let addedCount = 0;
                    this.selectedVariantIds.forEach(vId => {
                        vId = String(vId);
                        const qty = Number(this.quantities[vId]);
                        let variant = product.variants.find(v => String(v.id) === vId);
                        if (!variant) return;
                        let existing = this.cart.find(c => String(c.id) === vId);
                        if (existing) {
                            existing.quantity = this.actionType === 'adjust' ? qty : existing.quantity + qty;
                        } else {
                            this.cart.push({
                                id: vId,
                                name: variant.name,
                                sku: variant.sku,
                                product_name: product.name,
                                quantity: qty
                            });
                        }
                        addedCount++;
                    });
                    if (addedCount > 0) {
                        this.selectedProductId = '';
                        this.resetVariants();
                        window.notify.success(`Đã thêm ${addedCount} biến thể vào phiếu.`);
                    } else {
                        window.notify.warning('Vui lòng nhập số lượng lớn hơn 0 cho các biến thể đã chọn.');
                    }
                },
                removeFromCart(index) {
                    this.cart.splice(index, 1);
                }
            }
        });
    });
</script>
</x-admin.form-page>
@endsection
