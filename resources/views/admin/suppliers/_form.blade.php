{{-- Mẫu giao diện form nhà cung cấp trong trang quản trị. --}}
@php ($s = $supplier ?? null)

<div class="space-y-3 sm:space-y-6">
    <div>
        <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="name">
            Tên nhà cung cấp <span class="text-red-500">*</span>
        </x-admin.label>
        <x-admin.input type="text" name="name" id="name" value="{{ old('name', $s->name ?? '') }}"
            class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            maxlength="200" required />
        @error ('name')
        <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    <div>
        <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="tax_code">Mã số thuế</x-admin.label>
        <x-admin.input type="text" name="tax_code" id="tax_code" value="{{ old('tax_code', $s->tax_code ?? '') }}"
            class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            maxlength="50" />
        @error ('tax_code')
        <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="phone">Số điện thoại</x-admin.label>
            <x-admin.input type="text" name="phone" id="phone" value="{{ old('phone', $s->phone ?? '') }}"
                class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                maxlength="30" />
            @error ('phone')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>

        <div>
            <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="email">Email</x-admin.label>
            <x-admin.input type="email" name="email" id="email" value="{{ old('email', $s->email ?? '') }}"
                class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                maxlength="191" />
            @error ('email')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    <div>
        <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="address">Địa chỉ</x-admin.label>
        <textarea name="address" id="address" rows="3"
            class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">{{ old('address', $s->address ?? '') }}</textarea>
        @error ('address')
        <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    <div>
        <x-admin.label class="inline-flex items-center gap-2">
            <x-admin.input type="checkbox" name="is_active" value="1"
                :checked="old('is_active', $s->is_active ?? true)"
                class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600 focus:ring-indigo-500" />
            <span class="text-xs sm:text-sm">Đang hoạt động</span>
        </x-admin.label>
    </div>
</div>

<div class="mt-3 sm:mt-6 flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
    <button type="submit" class="px-4 py-2 rounded-lg sm:rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
        {{ $s ? 'Cập nhật' : 'Thêm nhà cung cấp' }}
    </button>
    <a href="{{ route('admin.suppliers.index') }}" class="px-4 py-2 rounded-lg sm:rounded-xl border hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto">Huỷ</a>
</div>