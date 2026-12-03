{{-- Mẫu giao diện form nhà cung cấp trong trang quản trị. --}}
@php ($s = $supplier ?? null)

<div class="space-y-4">
    <div>
        <label class="block text-sm font-medium mb-1" for="name">
            Tên nhà cung cấp <span class="text-red-500">*</span>
        </label>
        <input type="text" name="name" id="name" value="{{ old('name', $s->name ?? '') }}"
            class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            maxlength="200" required />
        @error ('name')
        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="block text-sm font-medium mb-1" for="tax_code">Mã số thuế</label>
        <input type="text" name="tax_code" id="tax_code" value="{{ old('tax_code', $s->tax_code ?? '') }}"
            class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            maxlength="50" />
        @error ('tax_code')
        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium mb-1" for="phone">Số điện thoại</label>
            <input type="text" name="phone" id="phone" value="{{ old('phone', $s->phone ?? '') }}"
                class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                maxlength="30" />
            @error ('phone')
            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label class="block text-sm font-medium mb-1" for="email">Email</label>
            <input type="email" name="email" id="email" value="{{ old('email', $s->email ?? '') }}"
                class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                maxlength="191" />
            @error ('email')
            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium mb-1" for="address">Địa chỉ</label>
        <textarea name="address" id="address" rows="3"
            class="w-full border-gray-300 rounded-md shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('address', $s->address ?? '') }}</textarea>
        @error ('address')
        <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label class="inline-flex items-center gap-2">
            <input type="checkbox" name="is_active" value="1"
                {{ old('is_active', $s->is_active ?? true) ? 'checked' : '' }}
                class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
            <span class="text-sm">Đang hoạt động</span>
        </label>
    </div>
</div>

<div class="mt-6 flex items-center gap-3">
    <button type="submit" class="px-4 py-2 rounded bg-indigo-600 text-white text-sm hover:bg-indigo-700">
        {{ $s ? 'Cập nhật' : 'Thêm nhà cung cấp' }}
    </button>
    <a href="{{ route('admin.suppliers.index') }}" class="px-4 py-2 rounded border text-sm hover:bg-gray-50">Huỷ</a>
</div>