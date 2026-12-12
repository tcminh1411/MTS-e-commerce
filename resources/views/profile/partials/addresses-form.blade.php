{{-- Địa chỉ giao hàng của tôi --}}
<section>
    <h2 class="text-lg font-semibold mb-4">Địa chỉ giao hàng</h2>

    @forelse (Auth::user()->addresses as $addr)
    <x-profile.address-card :address="$addr" />
    @empty
    <p class="text-sm text-gray-500 mb-3">Bạn chưa có địa chỉ nào.</p>
    @endforelse

    {{-- Form thêm mới --}}
    <form method="POST" action="{{ route('addresses.store') }}"
        class="grid grid-cols-1 md:grid-cols-2 gap-3 mt-4 border-t pt-4">
        @csrf
        <input name="recipient_name" value="{{ old('recipient_name', Auth::user()->full_name) }}"
            placeholder="Tên người nhận *" required class="border rounded px-3 py-2">
        <input name="label" value="{{ old('label') }}" placeholder="Nhãn: Nhà / Công ty"
            class="border rounded px-3 py-2">
        <select name="province" required class="border rounded px-3 py-2">
            <option value="">Chọn Tỉnh / Thành phố *</option>
            @foreach (\App\Support\Shipping\ProvinceRegistry::all() as $province)
            <option value="{{ $province }}" {{ old('province') === $province ? 'selected' : '' }}>{{ $province }}
            </option>
            @endforeach
        </select>
        <input name="district" value="{{ old('district') }}" placeholder="Quận / Huyện"
            class="border rounded px-3 py-2">
        <input name="ward" value="{{ old('ward') }}" placeholder="Phường / Xã" class="border rounded px-3 py-2">
        <textarea name="address_line" rows="2" placeholder="Số nhà, tên đường *" required
            class="border rounded px-3 py-2 md:col-span-2">{{ old('address_line') }}</textarea>
        <label class="text-sm flex items-center gap-2"><input type="checkbox" name="is_default" value="1" checked> Đặt
            làm mặc định</label>
        <button class="inline-flex items-center justify-center gap-1.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded px-4 py-2 text-sm md:col-start-2"><x-icon name="plus" />Thêm địa
            chỉ</button>
    </form>
</section>