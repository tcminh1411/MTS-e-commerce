{{-- Mẫu giao diện form mã giảm giá trong trang quản trị. --}}
@php $isEdit = $coupon->exists; @endphp
@php
    $selectedCategories = old('condition_categories', $selectedCategories ?? []) ?? [];
    $selectedBrands = old('condition_brands', $selectedBrands ?? []) ?? [];
    $selectedProducts = old('condition_products', $selectedProducts ?? []) ?? [];
    $limitConditions = old('limit_conditions', $hasConditions ?? false);

    $selectedCategories = is_array($selectedCategories) ? $selectedCategories : [];
    $selectedBrands = is_array($selectedBrands) ? $selectedBrands : [];
    $selectedProducts = is_array($selectedProducts) ? $selectedProducts : [];
@endphp

<div
    class="space-y-5"
    x-data="{ type: '{{ old('type', $coupon->type ?? 'percent') }}' }"
>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium mb-1"
                >Mã giảm giá <span class="text-red-500">*</span></x-admin.label>
            <x-admin.input
                type="text"
                name="code"
                value="{{ old('code', $coupon->code) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2 font-mono uppercase"
                placeholder="VD: SALE10"
                maxlength="50"
            />
            @error ('code')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div class="md:col-span-2">
            <x-admin.label class="block font-medium mb-1"
                >Tên hiển thị <span class="text-red-500">*</span></x-admin.label>
            <x-admin.input
                type="text"
                name="name"
                value="{{ old('name', $coupon->name) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2"
                placeholder="VD: Giảm 10% đơn từ 100k"
            />
            @error ('name')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    <div>
        <x-admin.label class="block font-medium mb-1">Mô tả</x-admin.label>
        <textarea
            name="description"
            rows="2"
            class="w-full border rounded-lg sm:rounded-xl px-3 py-2 text-sm"
            placeholder="Ghi chú nội bộ"
            >{{ old('description', $coupon->description) }}</textarea
        >
        @error ('description')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium mb-1"
                >Loại giảm <span class="text-red-500">*</span></x-admin.label>
            <x-admin.select
                name="type"
                x-model="type"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2"
            >
                <option value="percent">Phần trăm (%)</option>
                <option value="fixed">Số tiền cố định (₫)</option>
            </x-admin.select>
            @error ('type')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div>
            <x-admin.label class="block font-medium mb-1"
                >Giá trị <span class="text-red-500">*</span></x-admin.label>
            <x-admin.input
                type="number"
                name="value"
                min="1"
                value="{{ old('value', $coupon->value) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2"
            />
            @error ('value')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div x-show="type === 'percent'" x-transition>
            <x-admin.label class="block font-medium mb-1"
                >Giảm tối đa <span class="text-red-500">*</span></x-admin.label>
            <x-admin.input
                type="number"
                name="max_discount_amount"
                min="0"
                value="{{ old('max_discount_amount', $coupon->max_discount_amount) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2"
                placeholder="VD: 100000"
            />
            @error ('max_discount_amount')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium mb-1">Đơn tối thiểu</x-admin.label>
            <x-admin.input
                type="number"
                name="min_order_amount"
                min="0"
                value="{{ old('min_order_amount', $coupon->min_order_amount ?? 0) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2"
            />
            @error ('min_order_amount')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div>
            <x-admin.label class="block font-medium mb-1">Tổng lượt dùng</x-admin.label>
            <x-admin.input
                type="number"
                name="usage_limit"
                min="1"
                value="{{ old('usage_limit', $coupon->usage_limit) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2"
                placeholder="Không giới hạn"
            />
            @error ('usage_limit')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div>
            <x-admin.label class="block font-medium mb-1">Lượt / mỗi user</x-admin.label>
            <x-admin.input
                type="number"
                name="usage_limit_per_user"
                min="1"
                value="{{ old('usage_limit_per_user', $coupon->usage_limit_per_user) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2"
                placeholder="Không giới hạn"
            />
            @error ('usage_limit_per_user')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium mb-1">Bắt đầu</x-admin.label>
            <x-admin.input
                type="datetime-local"
                name="starts_at"
                value="{{ old('starts_at', $coupon->starts_at?->format('Y-m-d\TH:i')) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2"
            />
            @error ('starts_at')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div>
            <x-admin.label class="block font-medium mb-1">Kết thúc</x-admin.label>
            <x-admin.input
                type="datetime-local"
                name="ends_at"
                value="{{ old('ends_at', $coupon->ends_at?->format('Y-m-d\TH:i')) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2"
            />
            @error ('ends_at')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    <div
        class="space-y-3 border-t pt-5"
        x-data="{ limitConditions: @js((bool) $limitConditions) }"
    >
        <x-admin.label class="inline-flex cursor-pointer items-center gap-2">
            <x-admin.input
                type="checkbox"
                name="limit_conditions"
                value="1"
                x-model="limitConditions"
                :checked="$limitConditions"
                class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600"
            />
            <span class="font-medium">Giới hạn sản phẩm áp dụng</span>
        </x-admin.label>
        <p class="text-gray-500 text-xs sm:text-sm">
            Nếu không chọn điều kiện, mã áp dụng cho toàn bộ giỏ hàng. Khi giới hạn, sản phẩm khớp với ít nhất một điều kiện được chọn sẽ được giảm giá.
        </p>

        <div
            x-show="limitConditions"
            x-cloak
            x-transition
            class="grid grid-cols-1 gap-2 sm:gap-4 rounded-lg sm:rounded-xl border border-gray-200 bg-gray-50 p-3 sm:p-4 md:grid-cols-3"
        >
            <div>
                <x-admin.label class="mb-1 block font-medium text-xs sm:text-sm">Danh mục</x-admin.label>
                <x-admin.select
                    name="condition_categories[]"
                    multiple
                    size="8"
                    class="block h-48 w-full min-h-48 overflow-y-auto rounded-lg border px-3 py-2 text-sm focus:ring-indigo-500 sm:rounded-xl"
                >
                    @foreach ($categories as $category)
                        <option
                            value="{{ $category->id }}"
                            @selected (in_array($category->id, $selectedCategories))
                        >
                            {{ $category->name }}{{ $category->trashed() ? ' (đã xóa)' : '' }}
                        </option>
                    @endforeach
                </x-admin.select>
                @error ('condition_categories')
                    <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
                @foreach ($errors->get('condition_categories.*') as $message)
                    <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @endforeach
                <p class="mt-1 text-gray-500 text-xs sm:text-sm">Giữ Ctrl/Cmd để chọn nhiều.</p>
            </div>

            <div>
                <x-admin.label class="mb-1 block font-medium text-xs sm:text-sm">Thương hiệu</x-admin.label>
                <x-admin.select
                    name="condition_brands[]"
                    multiple
                    size="8"
                    class="block h-48 w-full min-h-48 overflow-y-auto rounded-lg border px-3 py-2 text-sm focus:ring-indigo-500 sm:rounded-xl"
                >
                    @foreach ($brands as $brand)
                        <option
                            value="{{ $brand->id }}"
                            @selected (in_array($brand->id, $selectedBrands))
                        >
                            {{ $brand->name }}
                        </option>
                    @endforeach
                </x-admin.select>
                @error ('condition_brands')
                    <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
                @foreach ($errors->get('condition_brands.*') as $message)
                    <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @endforeach
                <p class="mt-1 text-gray-500 text-xs sm:text-sm">Giữ Ctrl/Cmd để chọn nhiều.</p>
            </div>

            <div>
                <x-admin.label class="mb-1 block font-medium text-xs sm:text-sm">Sản phẩm</x-admin.label>
                <x-admin.select
                    name="condition_products[]"
                    multiple
                    size="8"
                    class="block h-48 w-full min-h-48 overflow-y-auto rounded-lg border px-3 py-2 text-sm focus:ring-indigo-500 sm:rounded-xl"
                >
                    @foreach ($products as $product)
                        <option
                            value="{{ $product->id }}"
                            @selected (in_array($product->id, $selectedProducts))
                        >
                            {{ $product->name }}{{ $product->trashed() ? ' (đã xóa)' : '' }}
                        </option>
                    @endforeach
                </x-admin.select>
                @error ('condition_products')
                    <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
                @foreach ($errors->get('condition_products.*') as $message)
                    <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @endforeach
                <p class="mt-1 text-gray-500 text-xs sm:text-sm">Hiển thị tối đa 200 sản phẩm, ngoài các sản phẩm đã chọn.</p>
            </div>
        </div>
    </div>

    <div>
        <x-admin.label class="inline-flex items-center gap-2 cursor-pointer">
            <x-admin.input type="hidden" name="is_active" value="0" />
            <x-admin.input
                type="checkbox"
                name="is_active"
                value="1"
                :checked="old('is_active', $coupon->is_active ?? true)"
                class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600"
            />
            <span class="text-xs sm:text-sm">Kích hoạt mã</span>
        </x-admin.label>
    </div>

    <div class="pt-3 border-t flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
        <button
            type="submit"
            class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg sm:rounded-xl font-medium min-h-10 w-full sm:w-auto"
        >
            {{ $isEdit ? 'Cập nhật' : 'Thêm mã giảm giá' }}
        </button>
        <a
            href="{{ route('admin.coupons.index') }}"
            class="px-5 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg sm:rounded-xl"
        >
            Hủy
        </a>
    </div>
</div>
