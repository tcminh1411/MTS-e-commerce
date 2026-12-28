@php ($w = $warehouse ?? null)

<div class="space-y-3 sm:space-y-6">
    <div>
        <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="name"
            >Tên kho <span class="text-red-500">*</span></x-admin.label>
        <x-admin.input
            type="text"
            name="name"
            id="name"
            value="{{ old('name', $w->name ?? '') }}"
            class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            maxlength="100"
            required
        />
        @error ('name')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    <div>
        <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="code"
            >Mã kho <span class="text-red-500">*</span></x-admin.label>
        <x-admin.input
            type="text"
            name="code"
            id="code"
            value="{{ old('code', $w->code ?? '') }}"
            class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            maxlength="30"
            required
        />
        <p class="text-gray-500 mt-1 text-xs sm:text-sm">VD: HN-01, HCM-01 - dùng để phân biệt kho, không đổi sau khi tạo.</p>
        @error ('code')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    <div>
        <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="phone"
            >Số điện thoại</x-admin.label>
        <x-admin.input
            type="text"
            name="phone"
            id="phone"
            value="{{ old('phone', $w->phone ?? '') }}"
            class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            maxlength="30"
        />
        @error ('phone')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    <div>
        <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="address"
            >Địa chỉ</x-admin.label>
        <textarea
            name="address"
            id="address"
            rows="3"
            class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            >{{ old('address', $w->address ?? '') }}</textarea
        >
        @error ('address')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    <div>
        @if ($w?->is_active && !$w->canDeactivate())
            <input type="hidden" name="is_active" value="1">
            <p class="text-sm text-amber-700">Kho đang hoạt động. Cần xử lý hết tồn hàng và chứng từ đang mở trước khi tạm dừng.</p>
        @else
        <x-admin.label class="inline-flex items-center gap-2">
            <x-admin.input
                type="checkbox"
                name="is_active"
                value="1"
                :checked="old('is_active', $w->is_active ?? true)"
                class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600 focus:ring-indigo-500"
            />
            <span class="text-xs sm:text-sm">Đang hoạt động</span>
        </x-admin.label>
        @endif
        @error ('is_active')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>
</div>

<div class="mt-3 sm:mt-6 flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
    <button
        type="submit"
        class="px-4 py-2 rounded-lg sm:rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto"
    >
        {{ $w ? 'Cập nhật' : 'Thêm kho' }}
    </button>
    <a
        href="{{ route('admin.warehouses.index') }}"
        class="px-4 py-2 rounded-lg sm:rounded-xl border hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto"
        >Huỷ</a
    >
</div>
