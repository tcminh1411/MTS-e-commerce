@php
$freeship = $freeship ?? false;
$bulkyPreview = $bulkyPreview ?? (function () use ($checkoutItems) {
$tw = (int) $checkoutItems->sum(fn ($i) => $i->quantity * ($i->variant?->weight_gram ?? $i->product?->weight_gram ??
0));
return app(\App\Services\ShippingFeeService::class)->bulkyFee($tw);
})();
$selectedRate = null;
$oldText = static function (string $key, ?string $default = null): ?string {
    $value = old($key, $default);

    return is_string($value) ? $value : $default;
};
@endphp
{{-- Trang thanh toán đơn hàng. --}}
@extends ('layouts.storefront')

@section ('title', 'Thanh toán')

@section ('content')
<div class="mx-auto max-w-6xl px-3 py-5 sm:px-4 sm:py-8">
    <x-shop.section-title title="Thanh toán" level="h1" class="mb-6" />

    @if (session('checkout_review'))
    <div role="alert" class="mb-4 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
        <p class="font-semibold">{{ session('checkout_review') }}</p>
        <p>Đơn hàng chưa được tạo. Vui lòng kiểm tra sản phẩm, phí vận chuyển, mã giảm giá và tổng tiền mới trước khi xác nhận lại.</p>
    </div>
    @endif

    <form method="POST" action="{{ route('checkout.place') }}" data-subtotal="{{ $subtotal }}"
        class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @csrf
        <input type="hidden" name="quote_id" value="{{ $quoteId }}" />

        {{-- Cột trái: thông tin giao hàng + vận chuyển + thanh toán --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Thông tin người nhận --}}
            <div class="rounded-xl bg-white p-4 shadow sm:p-6">
                <x-shop.section-title title="Thông tin người nhận" class="mb-4" />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Tên người nhận
                            <span class="text-red-500">*</span></label>
                        <input type="text" name="recipient_name" maxlength="255" autocomplete="name"
                            value="{{ $oldText('recipient_name', Auth::user()?->full_name) }}"
                            class="w-full border rounded px-3 py-2 focus:outline-none focus:ring focus:border-indigo-500"
                            required />
                        @error ('recipient_name')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Số điện thoại
                            <span class="text-red-500">*</span></label>
                        <input type="tel" name="recipient_phone" maxlength="20" autocomplete="tel"
                            placeholder="0901234567 hoặc +84 901 234 567"
                            value="{{ $oldText('recipient_phone', Auth::user()?->phone) }}"
                            class="w-full border rounded px-3 py-2 focus:outline-none focus:ring focus:border-indigo-500"
                            required />
                        @error ('recipient_phone')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium mb-1">Email (không bắt buộc)</label>
                        <input type="email" name="recipient_email" maxlength="255" autocomplete="email"
                            value="{{ $oldText('recipient_email', Auth::user()?->email) }}"
                            class="w-full border rounded px-3 py-2 focus:outline-none focus:ring focus:border-indigo-500" />
                        @error ('recipient_email')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Chọn địa chỉ đã lưu --}}
                    @if (Auth::check())
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium mb-1">Chọn địa chỉ đã lưu</label>
                        <select id="address-select" class="w-full border rounded px-3 py-2">
                            <option value="">Nhập địa chỉ mới</option>
                            @foreach ($addresses as $addr)
                            <option value="{{ $addr->id }}" data-name="{{ $addr->recipient_name }}"
                                data-address="{{ $addr->full_address }}" data-province="{{ $addr->resolvedProvince() }}"
                                {{ $oldText('shipping_address', $defaultAddress?->full_address) === $addr->full_address ? 'selected' : '' }}>
                                {{ $addr->label ? "[$addr->label] " : '' }}{{ $addr->recipient_name }} -
                                {{ $addr->full_address }}{{ $addr->is_default ? ' (Mặc định)' : '' }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    @php
                    $selectedProvince = $oldText('province', Auth::check() ? $defaultAddress?->resolvedProvince() : null);
                    @endphp

                    {{-- Thêm nhanh địa chỉ: lưu vào tài khoản rồi chọn luôn địa chỉ đó --}}
                    @if (Auth::check())
                    <div class="md:col-span-2">
                        <x-shop.button type="button" id="btn-new-address" variant="ghost" size="sm"
                            class="text-indigo-600 hover:bg-indigo-50">
                            <x-icon name="plus" />
                            Thêm địa chỉ giao hàng mới
                        </x-shop.button>
                        <div id="new-address-form" class="hidden mt-3 grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium mb-1">Tỉnh / Thành phố
                                    <span class="text-red-500">*</span></label>
                                <select id="province-select"
                                    class="w-full border rounded px-3 py-2 focus:outline-none focus:ring focus:border-indigo-500">
                                    <option value="">-- Chọn Tỉnh / Thành phố --</option>
                                    @foreach (\App\Support\Shipping\ProvinceRegistry::all() as $province)
                                    <option value="{{ $province }}"
                                        {{ $selectedProvince === $province ? 'selected' : '' }}>
                                        {{ $province }}
                                    </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1">Quận / Huyện</label>
                                <input type="text" id="qa-district" placeholder="Quận / Huyện"
                                    class="w-full border rounded px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1">Phường / Xã</label>
                                <input type="text" id="qa-ward" placeholder="Phường / Xã"
                                    class="w-full border rounded px-3 py-2">
                            </div>
                            <div>
                                <label class="block text-sm font-medium mb-1">Nhãn (không bắt buộc)</label>
                                <input type="text" id="qa-label" placeholder="Nhà / Công ty"
                                    class="w-full border rounded px-3 py-2">
                            </div>
                            <input type="text" id="qa-address-line" placeholder="Số nhà, tên đường *"
                                class="border rounded px-3 py-2 md:col-span-2">
                            <p id="qa-error" class="hidden text-red-600 text-sm md:col-span-2"></p>
                            <div class="md:col-span-2">
                                <x-shop.button type="button" id="btn-save-new-address" size="sm">
                                    Lưu và dùng địa chỉ này
                                </x-shop.button>
                            </div>
                        </div>
                    </div>
                    @endif

                    <input type="hidden" name="province" id="province-input" value="{{ $selectedProvince }}">

                    <div class="md:col-span-2">
                        @if (Auth::check())
                        <input id="shipping-address" type="hidden" name="shipping_address"
                            value="{{ $oldText('shipping_address', $defaultAddress?->full_address) }}" />
                        @else
                        <label class="block text-sm font-medium mb-1">Địa chỉ giao hàng
                            <span class="text-red-500">*</span></label>
                        <textarea id="shipping-address" name="shipping_address" rows="3" maxlength="500"
                            class="w-full border rounded px-3 py-2 focus:outline-none focus:ring focus:border-indigo-500"
                            required>{{ $oldText('shipping_address') }}</textarea>
                        <div class="mt-3">
                            <label class="block text-sm font-medium mb-1">Tỉnh / Thành phố
                                <span class="text-red-500">*</span></label>
                            <select id="province-select"
                                class="w-full border rounded px-3 py-2 focus:outline-none focus:ring focus:border-indigo-500"
                                required>
                                <option value="">-- Chọn Tỉnh / Thành phố --</option>
                                @foreach (\App\Support\Shipping\ProvinceRegistry::all() as $province)
                                <option value="{{ $province }}" {{ $selectedProvince === $province ? 'selected' : '' }}>
                                    {{ $province }}
                                </option>
                                @endforeach
                            </select>
                            <p class="text-xs text-gray-500 mt-1">Phí vận chuyển được tính theo Tỉnh / Thành phố trong
                                địa chỉ.</p>
                        </div>
                        @endif
                        @error ('shipping_address')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                        @error ('province')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium mb-1">Ghi chú</label>
                        <textarea name="note" rows="2" maxlength="500"
                            class="w-full border rounded px-3 py-2 focus:outline-none focus:ring focus:border-indigo-500">{{ $oldText('note') }}</textarea>
                        @error ('note')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            {{-- Vận chuyển --}}
            <div class="rounded-xl bg-white p-4 shadow sm:p-6">
                <x-shop.section-title title="Phương thức vận chuyển" class="mb-4" />

                @if ($zones->isEmpty())
                <p class="text-red-600">Chưa có zone vận chuyển nào active. Vui lòng liên hệ admin.</p>
                @else
                <p id="zone-message" class="text-sm text-gray-600 mb-3"></p>

                <div class="space-y-2" id="rate-list">
                    @foreach ($zones as $zone)
                    <div class="zone-group hidden space-y-2" data-zone="{{ $zone->id }}"
                        data-zone-name="{{ $zone->name }}">
                        @foreach ($zone->rates as $rate)
                        <label class="flex items-center border rounded-xl p-3 cursor-pointer hover:bg-gray-50">
                            <input type="radio" name="shipping_rate_id" value="{{ $rate->id }}"
                                @checked(in_array(old('shipping_rate_id'), [$rate->id, (string) $rate->id], true))
                                data-fee="{{ $rate->fee }}" data-bulky="{{ $bulkyPreview }}" />
                            <span class="font-medium" style="margin-left:14px;">{{ $rate->name }}</span>
                            <span class="ml-auto" style="margin-left:auto;">
                                <span
                                    class="rate-price font-medium">{{ number_format($rate->fee, 0, ',', '.') }}đ</span>
                                <span class="rate-freeship hidden font-medium text-green-600">Miễn phí</span>
                            </span>
                        </label>
                        @endforeach
                    </div>
                    @endforeach
                </div>
                @error ('shipping_rate_id')
                <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                @enderror
                @endif
            </div>

            {{-- Thanh toán --}}
            <div class="rounded-xl bg-white p-4 shadow sm:p-6">
                <x-shop.section-title title="Phương thức thanh toán" class="mb-4" />

                <label class="block border rounded-xl p-3 cursor-pointer hover:bg-gray-50 mb-2">
                    <input type="radio" name="payment_method" value="cod" class="mr-2"
                        {{ $oldText('payment_method', 'cod') === 'cod' ? 'checked' : '' }} />
                    <span class="font-medium">Thanh toán khi nhận hàng (COD)</span>
                </label>

                <label class="flex items-center border rounded-xl p-3 cursor-pointer hover:bg-gray-50">
                    <input type="radio" name="payment_method" value="vnpay" class="mr-2"
                        {{ $oldText('payment_method', 'cod') === 'vnpay' ? 'checked' : '' }} />
                    <span class="font-medium">VNPay</span>
                    <span class="text-sm text-gray-500 ml-2">(Chuyển sang cổng thanh toán VNPay)</span>
                </label>
                @error ('payment_method')
                <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Cột phải: tóm tắt đơn hàng --}}
        <div class="lg:col-span-1">
            <div id="order-box" class="transition-transform duration-300 ease-out will-change-transform">
                <div class="rounded-xl bg-white p-4 shadow sm:p-6">
                    <x-shop.section-title title="Đơn hàng" class="mb-4" />

                    <div class="space-y-3 mb-4 max-h-64 overflow-y-auto">
                        @foreach ($checkoutItems as $item)
                        <div class="flex justify-between text-sm">
                            <div class="min-w-0 flex-1 break-words pr-2">
                                <img src="{{ $item->product?->thumbnailFor($item->variant) ?? asset('images/product-placeholder.svg') }}"
                                    alt="" loading="lazy"
                                    class="float-left mr-2 mb-1 h-11 w-11 rounded-lg border border-gray-100 bg-white object-contain" />
                                <div class="font-medium">
                                    {{ $item->product?->name ?? '(đã xoá)' }}
                                </div>
                                @if ($item->variant)
                                <div class="text-gray-500">
                                    {{ $item->variant->getAttribute('name') }}
                                </div>
                                @endif
                                <div class="text-gray-500">
                                    SL: {{ $item->quantity }}
                                </div>
                            </div>
                            <div class="font-medium whitespace-nowrap">
                                <x-shop.price>{{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }} ₫
                                </x-shop.price>
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <hr class="my-3" />

                    {{-- Ô nhập mã giảm giá --}}
                    <div class="mb-4">
                        <label for="coupon_code" class="block text-sm font-medium mb-1">Mã giảm giá (nếu có)</label>
                        @auth
                        <div class="flex gap-2">
                            <input type="text" name="coupon_code" id="coupon_code" value="{{ $preview ? ($preview['coupon']?->code ?? '') : $oldText('coupon_code') }}"
                                placeholder="VD: SALE10" maxlength="50" autocomplete="off"
                                class="min-w-0 flex-1 border rounded px-3 py-2 uppercase focus:outline-none focus:ring focus:border-indigo-500" />
                            <x-shop.button type="button" id="check-coupon-button" variant="secondary" size="md">
                                Kiểm tra
                            </x-shop.button>
                        </div>
                        @else
                        <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800">
                            Vui lòng <a class="font-medium underline" href="{{ route('login') }}">đăng nhập</a>
                            để sử dụng mã giảm giá.
                            <input type="hidden" name="coupon_code" value="">
                        </div>
                        @endauth
                        @error ('coupon_code')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                        <p id="coupon-result" class="text-xs text-gray-500 mt-1" aria-live="polite">
                            {{ $preview['message'] ?? 'Kiểm tra mã để xem số tiền được giảm trước khi đặt hàng.' }}
                        </p>
                    </div>

                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span>Tạm tính</span>
                            <x-shop.price id="subtotal-display" class="font-normal">
                                {{ number_format($subtotal, 0, ',', '.') }} ₫</x-shop.price>
                        </div>
                        <div class="flex justify-between">
                            <span>Phí vận chuyển</span>
                            <span id="shipping-display" class="font-normal text-gray-500 text-right">Chọn phương thức</span>
                        </div>
                        <div id="discount-row" class="hidden flex justify-between text-red-600">
                            <span>Giảm giá</span>
                            <x-shop.price id="discount-display" tone="sale" class="font-normal">0 ₫</x-shop.price>
                        </div>
                        <hr />
                        <div class="flex justify-between text-lg font-bold">
                            <span>Tổng cộng</span>
                            <x-shop.price id="total-display" tone="brand" class="text-lg font-bold">
                                {{ number_format($subtotal, 0, ',', '.') }} ₫
                            </x-shop.price>
                        </div>
                        

                    </div>

                    <x-shop.button type="submit" id="place-order" size="lg" class="mt-6 w-full">
                        {{ session('checkout_review') ? 'Xác nhận lại và đặt hàng' : 'Đặt hàng' }}
                    </x-shop.button>

                    <x-shop.button
                        href="{{ $isBuyNow ? route('products.show', $checkoutItems->first()->product->slug) : route('cart.index') }}"
                        variant="ghost" size="sm" class="mt-3 w-full">
                        <x-icons.arrow direction="left" />
                        <span>{{ $isBuyNow ? 'Quay lại sản phẩm' : 'Quay lại giỏ hàng' }}</span>
                    </x-shop.button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
(function() {
    const form = document.querySelector('form[data-subtotal]');
    const subtotal = form ? parseInt(form.dataset.subtotal, 10) : 0;
    const bulkyPreview = {{ (int) $bulkyPreview }};
    const provinceSelect = document.getElementById('province-select');
    const provinceInput = document.getElementById('province-input');
    const zoneIdByProvince = @json($zoneIdByProvince);
    const zoneGroups = document.querySelectorAll('.zone-group');
    const zoneMessage = document.getElementById('zone-message');
    const shipDisplay = document.getElementById('shipping-display');
    const totalDisplay = document.getElementById('total-display');
    const couponInput = document.getElementById('coupon_code');
    const couponButton = document.getElementById('check-coupon-button');
    const couponResult = document.getElementById('coupon-result');
    const discountRow = document.getElementById('discount-row');
    const discountDisplay = document.getElementById('discount-display');
    const quoteInput = form.elements.quote_id;
    let couponDiscount = {{ (int) ($preview['discount'] ?? 0) }};
    let checkedCode = couponDiscount ? couponInput?.value : '';

    const placeOrder = document.getElementById('place-order');
    const submitLabel = placeOrder.textContent;

    form.addEventListener('submit', (event) => {
        if (placeOrder.disabled || event.defaultPrevented) {
            event.preventDefault();
            return;
        }
        const code = couponInput?.value.trim();
        if (code && code !== checkedCode) {
            event.preventDefault();
            couponResult.textContent = 'Vui lòng kiểm tra mã giảm giá trước khi đặt hàng.';
            couponInput.focus();
            return;
        }

        placeOrder.disabled = true;
        placeOrder.textContent = 'Đang đặt hàng…';
        form.setAttribute('aria-busy', 'true');
    });

    window.addEventListener('pageshow', () => {
        placeOrder.disabled = false;
        placeOrder.textContent = submitLabel;
        form.removeAttribute('aria-busy');
    });

    function formatVnd(n) {
        return n.toLocaleString('vi-VN') + ' ₫';
    }

    // Khu vực suy ra từ tỉnh/thành đã chọn; null nếu tỉnh chưa chọn hoặc chưa có khu vực phục vụ
    function currentZoneId() {
        const province = provinceInput.value;
        return province && zoneIdByProvince[province] !== undefined ?
            String(zoneIdByProvince[province]) :
            null;
    }

    function isFreeship() {
        if (subtotal >= 5000000) return true;
        return subtotal >= 2000000 && provinceInput.value === 'Cần Thơ';
    }

    function updateRatesVisibility() {
        const zid = currentZoneId();
        zoneGroups.forEach((group) => {
            const match = group.dataset.zone === zid;
            group.classList.toggle('hidden', !match);
            group.querySelectorAll('input[type=radio]').forEach((radio) => {
                radio.disabled = !match;
                if (!match) radio.checked = false;
            });
        });

        if (zid !== null) {
            const zoneGroup = document.querySelector(`.zone-group[data-zone="${zid}"]`);
            if (zoneGroup && !zoneGroup.querySelector('input[type=radio]:checked')) {
                const first = zoneGroup.querySelector('input[type=radio]:not(:disabled)');
                if (first) first.checked = true;
            }
        }

        const free = isFreeship();
        document.querySelectorAll('.zone-group .rate-price').forEach(el => el.classList.toggle('hidden', free));
        document.querySelectorAll('.zone-group .rate-freeship').forEach(el => el.classList.toggle('hidden', !free));

        if (!zoneMessage) return;
        if (!provinceInput.value) {
            zoneMessage.textContent = 'Vui lòng chọn Tỉnh / Thành phố để xem phí vận chuyển.';
        } else if (zid === null) {
            zoneMessage.textContent = 'Chưa hỗ trợ giao hàng đến Tỉnh / Thành phố này.';
        } else {
            const zoneGroup = document.querySelector(`.zone-group[data-zone="${zid}"]`);
            zoneMessage.textContent = 'Khu vực giao hàng: ' + zoneGroup.dataset.zoneName;
        }
    }

    function updateTotals() {
        const checked = document.querySelector('input[name=shipping_rate_id]:checked');
        let fee = 0;
        const free = isFreeship();

        if (free) {
            shipDisplay.textContent = 'Miễn phí vận chuyển';
            shipDisplay.className = 'font-normal text-green-600 font-medium text-right';
        } else if (checked) {
            fee = parseInt(checked.dataset.fee, 10) + parseInt(checked.dataset.bulky || '0', 10);
            if (bulkyPreview > 0) {

                shipDisplay.innerHTML = formatVnd(fee) +
                    '<br><span class="text-xs text-orange-600">Đã thêm phí cồng kềnh: ' + formatVnd(bulkyPreview) +
                    '</span>';

            } else {

                shipDisplay.textContent = formatVnd(fee);

            }
            shipDisplay.className = 'font-normal text-right';
        } else {
            shipDisplay.textContent = 'Chọn phương thức';
            shipDisplay.className = 'font-normal text-gray-500 text-right';
        }

        totalDisplay.textContent = formatVnd(Math.max(0, subtotal - couponDiscount + fee));
        discountRow?.classList.toggle('hidden', couponDiscount <= 0);
        if (discountDisplay) {
            discountDisplay.textContent = formatVnd(-couponDiscount);
        }
    }

    couponInput?.addEventListener('input', () => {
        checkedCode = '';
        couponDiscount = 0;
        couponResult.textContent = 'Mã chưa được kiểm tra.';
        couponResult.className = 'text-xs text-gray-500 mt-1';
        updateTotals();
    });

    couponButton?.addEventListener('click', async () => {
        const code = couponInput?.value.trim();
        if (!code) {
            couponDiscount = 0;
            couponResult.textContent = 'Vui lòng nhập mã giảm giá.';
            couponResult.className = 'text-xs text-red-600 mt-1';
            window.notify.warning(couponResult.textContent);
            updateTotals();
            couponInput?.focus();
            return;
        }

        couponButton.disabled = true;
        couponButton.textContent = 'Đang kiểm tra...';
        couponResult.textContent = 'Đang kiểm tra mã...';
        couponResult.className = 'text-xs text-gray-500 mt-1';

        try {
            const response = await fetch(@json(route('checkout.check-coupon')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': @json(csrf_token()),
                },
                body: JSON.stringify({
                    quote_id: quoteInput.value,
                    coupon_code: code
                }),
            });
            const payload = await response.json();

            if (couponInput.value.trim() !== code) return;
            checkedCode = payload.ok ? code : '';
            if (payload.quote_id) quoteInput.value = payload.quote_id;
            couponDiscount = payload.ok ? parseInt(payload.discount, 10) || 0 : 0;
            couponResult.textContent = payload.message;
            couponResult.className = payload.ok ?
                'text-xs text-green-600 mt-1' :
                'text-xs text-red-600 mt-1';
            if (payload.ok) {
                window.notify.success(payload.message);
            } else {
                window.notify.error(payload.message);
            }
            updateTotals();
        } catch (error) {
            checkedCode = '';
            couponDiscount = 0;
            couponResult.textContent = 'Không thể kiểm tra mã lúc này. Vui lòng thử lại.';
            couponResult.className = 'text-xs text-red-600 mt-1';
            window.notify.error(couponResult.textContent);
            updateTotals();
        } finally {
            couponButton.disabled = false;
            couponButton.textContent = 'Kiểm tra';
        }
    });

    if (provinceSelect) {
        provinceSelect.addEventListener('change', () => {
            provinceInput.value = provinceSelect.value;
            updateRatesVisibility();
            updateTotals();
        });
    }

    document
        .querySelectorAll('input[name=shipping_rate_id]')
        .forEach((r) => {
            r.addEventListener('change', updateTotals);
        });

    // Init
    updateRatesVisibility();
    updateTotals();
    // --- Địa chỉ: chọn địa chỉ đã lưu hoặc thêm nhanh ---
    const addrSelect = document.getElementById('address-select');
    const nameInput = document.querySelector('input[name="recipient_name"]');
    const addrInput = document.getElementById('shipping-address');
    const btnNew = document.getElementById('btn-new-address');
    const newForm = document.getElementById('new-address-form');
    const btnSaveNew = document.getElementById('btn-save-new-address');
    const qaError = document.getElementById('qa-error');

    function showNewAddressForm(show) {
        if (newForm) newForm.classList.toggle('hidden', !show);
    }

    // Địa chỉ đã lưu: điền tên, địa chỉ, tỉnh từ dữ liệu, ẩn form thêm nhanh
    function applySelectedAddress() {
        const opt = addrSelect?.options[addrSelect.selectedIndex];
        if (!opt || !opt.value) {
            if (addrInput) addrInput.value = '';
            if (provinceSelect) provinceInput.value = provinceSelect.value;
            showNewAddressForm(true);
            return;
        }
        if (nameInput) nameInput.value = opt.dataset.name || '';
        if (addrInput) addrInput.value = opt.dataset.address || '';
        provinceInput.value = opt.dataset.province || '';
        showNewAddressForm(false);
    }

    function showQuickAddError(message) {
        window.notify.warning({
            title: 'Chưa lưu được địa chỉ',
            message
        });
    }

    function clearQuickAddForm() {
        ['qa-address-line', 'qa-label', 'qa-district', 'qa-ward'].forEach((id) => {
            document.getElementById(id).value = '';
        });
        qaError.classList.add('hidden');
    }

    if (addrSelect) {
        addrSelect.addEventListener('change', () => {
            applySelectedAddress();
            updateRatesVisibility();
            updateTotals();
        });
        if (!@json(is_string(old('shipping_address')))) applySelectedAddress();
        updateRatesVisibility();
        updateTotals();
    }

    if (btnNew) {
        btnNew.addEventListener('click', () => {
            if (addrSelect) addrSelect.value = '';
            applySelectedAddress();
            updateRatesVisibility();
            updateTotals();
        });
    }

    if (btnSaveNew) {
        btnSaveNew.addEventListener('click', async () => {
            const recipientName = nameInput?.value.trim() ?? '';
            const addressLine = document.getElementById('qa-address-line').value.trim();
            const province = provinceSelect.value;

            if (!recipientName) {
                showQuickAddError('Vui lòng nhập họ tên người nhận ở phía trên.');
                nameInput?.focus();
                return;
            }
            if (!addressLine) {
                showQuickAddError('Vui lòng nhập số nhà, tên đường.');
                return;
            }
            if (!province) {
                showQuickAddError('Vui lòng chọn Tỉnh / Thành phố.');
                return;
            }

            const body = new FormData();
            body.append('recipient_name', recipientName);
            body.append('address_line', addressLine);
            body.append('label', document.getElementById('qa-label').value.trim());
            body.append('district', document.getElementById('qa-district').value.trim());
            body.append('ward', document.getElementById('qa-ward').value.trim());
            body.append('province', province);

            btnSaveNew.disabled = true;
            qaError.classList.add('hidden');
            try {
                const response = await fetch(@json(route('addresses.store')), {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': @json(csrf_token()),
                    },
                    body,
                });
                const payload = await response.json();

                if (!response.ok) {
                    const messages = Object.values(payload.errors ?? {}).flat();
                    showQuickAddError(messages.join(' ') || 'Không thể lưu địa chỉ. Vui lòng thử lại.');
                    return;
                }

                const address = payload.address;
                const option = document.createElement('option');
                option.value = address.id;
                option.dataset.name = address.recipient_name;
                option.dataset.address = address.full_address;
                option.dataset.province = address.province;
                option.textContent = (address.label ? `[${address.label}] ` : '') +
                    `${address.recipient_name} - ${address.full_address}`;
                addrSelect.appendChild(option);
                addrSelect.value = String(address.id);

                clearQuickAddForm();
                applySelectedAddress();
                updateRatesVisibility();
                updateTotals();
                window.notify.success('Đã lưu địa chỉ mới.');
            } catch (error) {
                showQuickAddError('Không thể lưu địa chỉ lúc này. Vui lòng thử lại.');
            } finally {
                btnSaveNew.disabled = false;
            }
        });
    }

    // --- Don hang truot muot theo man hinh, tranh menu ---
    const orderBox = document.getElementById('order-box');
    const orderCol = orderBox ? orderBox.parentElement : null;
    let targetY = 0,
        currentY = 0;

    function onScrollSmooth() {
        if (!orderBox || !orderCol || window.innerWidth < 1024) {
            targetY = 0;
            return;
        }
        const colTop = orderCol.getBoundingClientRect().top + window.scrollY;
        const menuH = 112; // = top-28, tranh menu
        const maxY = orderCol.parentElement.offsetHeight - orderBox.offsetHeight;
        targetY = Math.max(0, Math.min(window.scrollY + menuH - colTop, maxY));
    }

    function animateSmooth() {
        currentY += (targetY - currentY) * 0.12;
        if (Math.abs(targetY - currentY) < 0.5) currentY = targetY;
        if (orderBox) orderBox.style.transform = 'translateY(' + currentY + 'px)';
        requestAnimationFrame(animateSmooth);
    }
    window.addEventListener('scroll', onScrollSmooth, {
        passive: true
    });
    window.addEventListener('resize', onScrollSmooth);
    onScrollSmooth();
    animateSmooth();
})();
</script>
@endsection