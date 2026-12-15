@props(['roles', 'selected', 'label'])

@php
    $labels = [
        'admin' => 'admin - toàn quyền',
        'staff' => 'staff - quyền nhân viên',
        'sales' => 'sales - bán hàng / CSKH',
        'catalog' => 'catalog - sản phẩm & nội dung',
        'warehouse' => 'warehouse - quyền kho',
    ];
@endphp

<x-admin.label for="role" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">{{ $label }}</x-admin.label>
<x-admin.select id="role" name="role" required
    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
    @foreach ($roles as $role)
    <option value="{{ $role->name }}" @selected(old('role', $selected) === $role->name)>
        {{ $labels[$role->name] ?? $role->name }}
    </option>
    @endforeach
</x-admin.select>
@error ('role')
<x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
@enderror
