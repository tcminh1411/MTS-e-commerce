{{-- Trang thanh toán đơn hàng. --}}
@extends ('layouts.storefront')

@section ('title', 'Thanh toán')

@section ('content')
<div class="mx-auto max-w-6xl px-3 py-5 sm:px-4 sm:py-8">
    <x-shop.section-title title="Thanh toán" level="h1" class="mb-6" />

    <form method="POST" action="{{ route('checkout.place') }}" data-subtotal="{{ $subtotal }}"
        class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        @csrf

        {{-- Cột trái: thông tin giao hàng + vận chuyển + thanh toán --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Thông tin người nhận --}}
            <div class="rounded-xl bg-white p-4 shadow sm:p-6">
                <x-shop.section-title title="Thông tin người nhận" class="mb-4" />

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Tên người nhận
                            <span class="text-red-500">*</span></label>
                        <input type="text" name="recipient_name"
                            value="{{ old('recipient_name', Auth::user()?->full_name) }}"
                            class="w-full border rounded px-3 py-2 focus:outline-none focus:ring focus:border-indigo-500"
                            required />
                        @error ('recipient_name')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-sm font-medium mb-1">Số điện thoại
                            <span class="text-red-500">*</span></label>
                        <input type="text" name="recipient_phone"
                            value="{{ old('recipient_phone', Auth::user()?->phone) }}"
                            class="w-full border rounded px-3 py-2 focus:outline-none focus:ring focus:border-indigo-500"
                            required />
                        @error ('recipient_phone')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium mb-1">Email (không bắt buộc)</label>
                        <input type="email" name="recipient_email"
                            value="{{ old('recipient_email', Auth::user()?->email) }}"
                            class="w-full border rounded px-3 py-2 focus:outline-none focus:ring focus:border-indigo-500" />
                        @error ('recipient_email')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Chọn địa chỉ đã lưu --}}
                    @if (Auth::check() && $addresses->isNotEmpty())
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium mb-1">Chọn địa chỉ đã lưu</label>
                        <select id="address-select" class="w-full border rounded px-3 py-2">
                            <option value="">Nhập địa chỉ mới</option>
                            @foreach ($addresses as $addr)
                            <option value="{{ $addr->id }}" data-name="{{ $addr->recipient_name }}"
                                data-phone="{{ $addr->recipient_phone }}" data-address="{{ $addr->full_address }}"
                                {{ $defaultAddress?->id === $addr->id ? 'selected' : '' }}>
                                {{ $addr->label ? "[$addr->label] " : '' }}{{ $addr->recipient_name }} -
                                {{ $addr->full_address }}{{ $addr->is_default ? ' (Mặc định)' : '' }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                    @endif

                    {{-- Form tạo nhanh địa chỉ mới ngay tại checkout --}}
                    @if (Auth::check())
                    <div class="md:col-span-2">
                        <x-shop.button type="button" id="btn-new-address" variant="ghost" size="sm"
                            class="text-indigo-600 hover:bg-indigo-50">
                            + Thêm địa chỉ giao hàng mới
                        </x-shop.button>
                        <div id="new-address-form"
                            class="hidden mt-3 grid grid-cols-1 md:grid-cols-2 gap-4">
                            <input type="text" name="new_address_line" placeholder="Số nhà, tên đường *"
                                class="border rounded px-3 py-2 md:col-span-2">
                            <input type="text" name="new_label" placeholder="Nhãn: Nhà / Công ty"
                                class="border rounded px-3 py-2">
                            <input type="text" name="new_province" placeholder="Tỉnh / Thành phố"
                                class="border rounded px-3 py-2">
                            <input type="text" name="new_district" placeholder="Quận / Huyện"
                                class="border rounded px-3 py-2">
                            <input type="text" name="new_ward" placeholder="Phường / Xã"
                                class="border rounded px-3 py-2">
                            <label class="text-sm flex items-center gap-2 md:col-span-2"><input type="checkbox"
                                    name="save_new_address" value="1" checked> Lưu địa chỉ này vào tài khoản</label>
                        </div>
                    </div>
                    @endif

                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium mb-1"><div class="md:col-span-2">
                        <label class="block text-sm font-medium mb-1">Địa chỉ giao hàng
                            <span class="text-red-500">*</span></label>
                        <textarea name="shipping_address" rows="3"
                            class="w-full border rounded px-3 py-2 focus:outline-none focus:ring focus:border-indigo-500"
                            required>{{ old('shipping_address', $defaultAddress?->full_address) }}</textarea>
                        @error ('shipping_address')
                        <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                        <label class="block text-sm font-medium mb-1">Ghi chú</label>
                        <textarea name="note" rows="2"
                            class="w-full border rounded px-3 py-2 focus:outline-none focus:ring focus:border-indigo-500">{{ old('note') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- Vận chuyển --}}
            <div class="rounded-xl bg-white p-4 shadow sm:p-6">
                <x-shop.section-title title="Phương thức vận chuyển" class="mb-4" />

                @if ($zones->isEmpty())
                <p class="text-red-600">Chưa có zone vận chuyển nào active. Vui lòng liên hệ admin.</p>
                @else
                <div class="mb-4">
                    <label class="block text-sm font-medium mb-1">Khu vực</label>
                    <select id="zone-select" class="w-full border rounded px-3 py-2">
                        @foreach ($zones as $zone)
                        <option value="{{ $zone->id }}">
                            {{ $zone->name }} - {{ implode(', ', $zone->provinces ?? []) }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-2" id="rate-list">
                    @foreach ($zones as $zone)
                    @foreach ($zone->rates as $rate)
                    <label class="block border rounded-xl p-3 cursor-pointer rate-item hover:bg-gray-50"
                        data-zone="{{ $zone->id }}" data-fee="{{ $rate->fee }}">
                        <input type="radio" name="shipping_rate_id" value="{{ $rate->id }}" class="mr-2"
                            {{ old('shipping_rate_id') == $rate->id ? 'checked' : '' }} />
                        <span class="font-medium">{{ $rate->name }}</span>
                        <span class="text-gray-600 ml-2">
                            - <x-shop.price class="font-normal">{{ number_format($rate->fee, 0, ',', '.') }} ₫</x-shop.price>
                            @if ($rate->estimated_days_min)
                            (dự kiến {{ $rate->estimated_days_min }}-{{ $rate->estimated_days_max }} ngày)
                            @endif
                        </span>
                    </label>
                    @endforeach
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
                        {{ old('payment_method', 'cod') === 'cod' ? 'checked' : '' }} />
                    <span class="font-medium">Thanh toán khi nhận hàng (COD)</span>
                </label>

                <label class="block border rounded-xl p-3 cursor-pointer hover:bg-gray-50">
                    <input type="radio" name="payment_method" value="vnpay" class="mr-2"
                        {{ old('payment_method', 'cod') === 'vnpay' ? 'checked' : '' }} />
                    <span class="font-medium">VNPay</span>
                    <span class="text-sm text-gray-500 ml-2">(Chuyển sang cổng thanh toán VNPay)</span>
                </label>
                @error ('payment_method')
                <p class="text-red-600 text-sm mt-2">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Cột phải: tóm tắt đơn hàng --}}
        <div class="lg:col-span-1"><div id="order-box" class="transition-transform duration-300 ease-out will-change-transform">
            <div class="rounded-xl bg-white p-4 shadow sm:p-6">
                <x-shop.section-title title="Đơn hàng" class="mb-4" />

                <div class="space-y-3 mb-4 max-h-64 overflow-y-auto">
                    @foreach ($checkoutItems as $item)
                    <div class="flex justify-between text-sm">
                        <div class="flex-1 pr-2">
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
                            <x-shop.price>{{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }} ₫</x-shop.price>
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
                        <input type="text" name="coupon_code" id="coupon_code" value="{{ old('coupon_code') }}"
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
                        Mã sẽ được áp dụng lại khi bạn bấm "Đặt hàng".
                    </p>
                </div>

                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span>Tạm tính</span>
                        <x-shop.price id="subtotal-display" class="font-normal">{{ number_format($subtotal, 0, ',', '.') }} ₫</x-shop.price>
                    </div>
                    <div class="flex justify-between">
                        <span>Phí vận chuyển</span>
                        <x-shop.price id="shipping-display" class="font-normal">0 ₫</x-shop.price>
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

                <x-shop.button type="submit" size="lg" class="mt-6 w-full">
                    Đặt hàng
                </x-shop.button>

                <x-shop.button
                    href="{{ $isBuyNow ? route('products.show', $checkoutItems->first()->product->slug) : route('cart.index') }}"
                    variant="ghost" size="sm" class="mt-3 w-full">
                    <x-icons.arrow direction="left" />
                    <span>{{ $isBuyNow ? 'Quay lại sản phẩm' : 'Quay lại giỏ hàng' }}</span>
                </x-shop.button>
            </div>
        </div></div>
    </form>
</div>

<script>
    (function() {
        const form = document.querySelector('form[data-subtotal]');
        const subtotal = form ? parseInt(form.dataset.subtotal, 10) : 0;
        const zoneSelect = document.getElementById('zone-select');
        const rateItems = document.querySelectorAll('.rate-item');
        const shipDisplay = document.getElementById('shipping-display');
        const totalDisplay = document.getElementById('total-display');
        const couponInput = document.getElementById('coupon_code');
        const couponButton = document.getElementById('check-coupon-button');
        const couponResult = document.getElementById('coupon-result');
        const discountRow = document.getElementById('discount-row');
        const discountDisplay = document.getElementById('discount-display');
        let couponDiscount = 0;

        function formatVnd(n) {
            return n.toLocaleString('vi-VN') + ' ₫';
        }

        function currentZoneId() {
            return zoneSelect ? String(zoneSelect.value) : null;
        }

        function updateRatesVisibility() {
            const zid = currentZoneId();
            rateItems.forEach((item) => {
                const match = item.dataset.zone === zid;
                item.style.display = match ? '' : 'none';
                if (!match) {
                    const radio = item.querySelector('input[type=radio]');
                    if (radio && radio.checked) radio.checked = false;
                }
            });
        }

        function updateTotals() {
            const checked = document.querySelector(
                'input[name=shipping_rate_id]:checked',
            );
            const fee = checked ?
                parseInt(checked.closest('.rate-item').dataset.fee, 10) :
                0;
            shipDisplay.textContent = formatVnd(fee);
            totalDisplay.textContent = formatVnd(Math.max(0, subtotal - couponDiscount + fee));
            discountRow?.classList.toggle('hidden', couponDiscount <= 0);
            if (discountDisplay) {
                discountDisplay.textContent = formatVnd(-couponDiscount);
            }
        }

        couponInput?.addEventListener('input', () => {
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
                    body: JSON.stringify({ coupon_code: code }),
                });
                const payload = await response.json();

                couponDiscount = payload.ok ? parseInt(payload.discount, 10) || 0 : 0;
                couponResult.textContent = payload.message;
                couponResult.className = payload.ok
                    ? 'text-xs text-green-600 mt-1'
                    : 'text-xs text-red-600 mt-1';
                updateTotals();
            } catch (error) {
                couponDiscount = 0;
                couponResult.textContent = 'Không thể kiểm tra mã lúc này. Vui lòng thử lại.';
                couponResult.className = 'text-xs text-red-600 mt-1';
                updateTotals();
            } finally {
                couponButton.disabled = false;
                couponButton.textContent = 'Kiểm tra';
            }
        });

        if (zoneSelect) {
            zoneSelect.addEventListener('change', () => {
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
        // --- Địa chỉ: tự điền từ địa chỉ đã lưu / tạo nhanh ---
        const addrSelect = document.getElementById('address-select');
        const nameInput = document.querySelector('input[name="recipient_name"]');
        const phoneInput = document.querySelector('input[name="recipient_phone"]');
        const addrInput = document.querySelector('textarea[name="shipping_address"]');
        const btnNew = document.getElementById('btn-new-address');
        const newForm = document.getElementById('new-address-form');

        function fillFromSelected() {
            if (!addrSelect) return;
            const opt = addrSelect.options[addrSelect.selectedIndex];
            if (!opt || !opt.value) return; // Nhập mới: giữ nguyên, không xóa
            if (nameInput) nameInput.value = opt.dataset.name || '';
            if (phoneInput) phoneInput.value = opt.dataset.phone || '';
            if (addrInput) addrInput.value = opt.dataset.address || '';
        }
        if (addrSelect) {
            addrSelect.addEventListener('change', fillFromSelected);
            fillFromSelected(); // Tự điền địa chỉ mặc định khi load trang
        }
        if (btnNew && newForm) {
            btnNew.addEventListener('click', () => {
                newForm.classList.toggle('hidden');
                if (addrSelect) addrSelect.value = ''; // Chuyển sang nhập mới
            });
        }
        // --- Don hang truot muot theo man hinh, tranh menu ---
        const orderBox = document.getElementById('order-box');
        const orderCol = orderBox ? orderBox.parentElement : null;
        let targetY = 0, currentY = 0;
        function onScrollSmooth() {
            if (!orderBox || !orderCol || window.innerWidth < 1024) { targetY = 0; return; }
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
        window.addEventListener('scroll', onScrollSmooth, { passive: true });
        window.addEventListener('resize', onScrollSmooth);
        onScrollSmooth();
        animateSmooth();
    })();
</script>
@endsection