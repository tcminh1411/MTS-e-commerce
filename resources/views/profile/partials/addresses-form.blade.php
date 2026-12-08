{{-- Địa chỉ giao hàng của tôi --}}
<section>
    <h2 class="text-lg font-semibold mb-4">Địa chỉ giao hàng</h2>

    @forelse (Auth::user()->addresses as $addr)
    <div
        class="flex justify-between gap-3 border rounded-lg p-4 mb-3 {{ $addr->is_default ? 'border-blue-400 bg-blue-50/50' : '' }}">
        <div class="text-sm">
            <div class="font-semibold">
                {{ $addr->recipient_name }}
                @if ($addr->label) <span class="text-gray-500">({{ $addr->label }})</span> @endif
                @if ($addr->is_default) <span class="ml-1 text-xs bg-blue-600 text-white px-2 py-0.5 rounded">Mặc
                    định</span> @endif
            </div>
            <div class="text-gray-600 mt-1">{{ $addr->full_address }}</div>
        </div>
        <div class="flex shrink-0 gap-2 items-start">
            @if (!$addr->is_default)
            <form method="POST" action="{{ route('addresses.default', $addr) }}">@csrf
                <button class="text-sm text-blue-600 hover:underline">Đặt mặc định</button>
            </form>
            @endif
            <form method="POST" action="{{ route('addresses.destroy', $addr) }}"
                data-confirm="Bạn có chắc muốn xóa địa chỉ này?" data-confirm-tone="danger" data-confirm-ok="Xóa">@csrf @method('DELETE')
                <button class="text-sm text-red-600 hover:underline">Xóa</button>
            </form>
        </div>
    </div>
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