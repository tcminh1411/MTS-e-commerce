This file is a merged representation of a subset of the codebase, containing specifically included files, combined into a single document by Repomix.

# File Summary

## Purpose
This file contains a packed representation of a subset of the repository's contents that is considered the most important context.
It is designed to be easily consumable by AI systems for analysis, code review,
or other automated processes.

## File Format
The content is organized as follows:
1. This summary section
2. Repository information
3. Directory structure
4. Repository files (if enabled)
5. Multiple file entries, each consisting of:
  a. A header with the file path (## File: path/to/file)
  b. The full contents of the file in a code block

## Usage Guidelines
- This file should be treated as read-only. Any changes should be made to the
  original repository files, not this packed version.
- When processing this file, use the file path to distinguish
  between different files in the repository.
- Be aware that this file may contain sensitive information. Handle it with
  the same level of security as you would the original repository.

## Notes
- Some files may have been excluded based on .gitignore rules and Repomix's configuration
- Binary files are not included in this packed representation. Please refer to the Repository Structure section for a complete list of file paths, including binary files
- Only files matching these patterns are included: resources/views/admin/**
- Files matching patterns in .gitignore are excluded
- Files matching default ignore patterns are excluded
- Files are sorted by Git change count (files with more changes are at the bottom)

# Directory Structure
```
resources/
  views/
    admin/
      attributes/
        _form.blade.php
        create.blade.php
        edit.blade.php
        index.blade.php
      banners/
        _form.blade.php
        create.blade.php
        edit.blade.php
        index.blade.php
      brands/
        _form.blade.php
        create.blade.php
        edit.blade.php
        index.blade.php
      categories/
        _form.blade.php
        create.blade.php
        edit.blade.php
        index.blade.php
      coupons/
        _form.blade.php
        create.blade.php
        edit.blade.php
        index.blade.php
        usages.blade.php
      faqs/
        _form.blade.php
        create.blade.php
        edit.blade.php
        index.blade.php
      import_receipts/
        _form.blade.php
        create.blade.php
        edit.blade.php
        index.blade.php
        show.blade.php
      inventories/
        create.blade.php
        index.blade.php
      orders/
        index.blade.php
        show.blade.php
      pages/
        _form.blade.php
        create.blade.php
        edit.blade.php
        index.blade.php
      post_categories/
        _form.blade.php
        create.blade.php
        edit.blade.php
        index.blade.php
      posts/
        _form.blade.php
        create.blade.php
        edit.blade.php
        index.blade.php
      products/
        _form.blade.php
        create.blade.php
        edit.blade.php
        index.blade.php
      returns/
        index.blade.php
        show.blade.php
      reviews/
        index.blade.php
      suppliers/
        _form.blade.php
        create.blade.php
        edit.blade.php
        index.blade.php
      users/
        create.blade.php
        edit.blade.php
        index.blade.php
      warehouses/
        _form.blade.php
        create.blade.php
        edit.blade.php
        index.blade.php
      dashboard.blade.php
```

# Files

## File: resources/views/admin/suppliers/_form.blade.php
```php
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
```

## File: resources/views/admin/attributes/_form.blade.php
```php
{{-- Form thuộc tính và các giá trị của thuộc tính. --}}
<div class="space-y-5">
    @if ($errors->any())
        <div class="rounded-lg sm:rounded-xl bg-red-100 p-3 text-red-800 text-xs sm:text-sm">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-2 sm:gap-4 md:grid-cols-2">
        <div>
            <x-admin.label for="attribute-name" class="mb-1 block font-medium text-xs sm:text-sm">Tên thuộc tính *</x-admin.label>
            <x-admin.input
                id="attribute-name"
                name="name"
                value="{{ old('name', $attribute->name) }}"
                maxlength="100"
                required
                class="w-full rounded-lg sm:rounded-xl border-gray-300"
            />
            @error ('name')
                <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div>
            <x-admin.label for="attribute-slug" class="mb-1 block font-medium text-xs sm:text-sm">Slug</x-admin.label>
            <x-admin.input
                id="attribute-slug"
                name="slug"
                value="{{ old('slug', $attribute->slug) }}"
                maxlength="100"
                placeholder="Để trống để tự tạo"
                class="w-full rounded-lg sm:rounded-xl border-gray-300"
            />
            @error ('slug')
                <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div>
            <x-admin.label for="attribute-type" class="mb-1 block font-medium text-xs sm:text-sm">Kiểu thuộc tính</x-admin.label>
            <x-admin.select id="attribute-type" name="type" class="w-full rounded-lg sm:rounded-xl border-gray-300">
                <option value="select" @selected(old('type', $attribute->type) === 'select')>Danh sách</option>
                <option value="color" @selected(old('type', $attribute->type) === 'color')>Màu sắc</option>
            </x-admin.select>
            @error ('type')
                <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div>
            <x-admin.label for="attribute-order" class="mb-1 block font-medium text-xs sm:text-sm">Thứ tự</x-admin.label>
            <x-admin.input
                id="attribute-order"
                name="sort_order"
                type="number"
                min="0"
                value="{{ old('sort_order', $attribute->sort_order ?? 0) }}"
                class="w-full rounded-lg sm:rounded-xl border-gray-300"
            />
            @error ('sort_order')
                <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    <section class="space-y-3 border-t pt-5">
        <div>
            <h2 class="font-semibold text-gray-800">Giá trị thuộc tính</h2>
            <p class="text-gray-500 text-xs sm:text-sm">
                Giá trị đang được dùng bởi biến thể không thể xoá.
            </p>
        </div>

        @foreach ($attribute->values as $value)
            <div class="grid grid-cols-1 items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl border p-3 md:grid-cols-[1fr_140px_auto]">
                <div>
                    <x-admin.label class="mb-1 block font-medium text-xs sm:text-sm">Giá trị</x-admin.label>
                    <x-admin.input
                        name="values[{{ $value->id }}][value]"
                        value="{{ old('values.'.$value->id.'.value', $value->value) }}"
                        maxlength="150"
                        class="w-full rounded-lg sm:rounded-xl border-gray-300 text-sm"
                    />
                </div>
                <div>
                    <x-admin.label class="mb-1 block font-medium text-xs sm:text-sm">Mã màu</x-admin.label>
                    <x-admin.input
                        name="values[{{ $value->id }}][color_code]"
                        type="text"
                        value="{{ old('values.'.$value->id.'.color_code', $value->color_code) }}"
                        placeholder="#000000"
                        maxlength="7"
                        class="w-full rounded-lg sm:rounded-xl border-gray-300 text-sm"
                    />
                </div>
                <x-admin.label class="flex items-center gap-2 pb-2 text-red-600 text-xs sm:text-sm">
                    <x-admin.input type="checkbox" name="delete_value_ids[]" value="{{ $value->id }}" />
                    Xoá
                </x-admin.label>
            </div>
        @endforeach

        <div id="new-attribute-values" class="space-y-3">
            @foreach (old('new_values', [['value' => '', 'color_code' => '']]) as $index => $newValue)
                <div class="grid grid-cols-1 items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl border border-dashed p-3 md:grid-cols-[1fr_140px]">
                    <div>
                        <x-admin.label class="mb-1 block font-medium text-xs sm:text-sm">Giá trị mới</x-admin.label>
                        <x-admin.input
                            name="new_values[{{ $index }}][value]"
                            value="{{ $newValue['value'] ?? '' }}"
                            maxlength="150"
                            class="w-full rounded-lg sm:rounded-xl border-gray-300 text-sm"
                        />
                    </div>
                    <div>
                        <x-admin.label class="mb-1 block font-medium text-xs sm:text-sm">Mã màu</x-admin.label>
                        <x-admin.input
                            name="new_values[{{ $index }}][color_code]"
                            type="text"
                            value="{{ $newValue['color_code'] ?? '' }}"
                            placeholder="#000000"
                            maxlength="7"
                            class="w-full rounded-lg sm:rounded-xl border-gray-300 text-sm"
                        />
                    </div>
                </div>
            @endforeach
        </div>
        <button
            type="button"
            id="add-attribute-value"
            class="inline-flex items-center justify-center gap-1.5 rounded-lg sm:rounded-xl border px-3 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm min-h-10 w-full sm:w-auto"
        >
            <x-icon name="plus" />
            Thêm giá trị
        </button>
    </section>

    <div class="border-t pt-4 flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
        <button type="submit" class="rounded-lg sm:rounded-xl bg-indigo-600 px-5 py-2 font-medium text-white hover:bg-indigo-700 min-h-10 w-full sm:w-auto">
            Lưu
        </button>
        <a href="{{ route('admin.attributes.index') }}" class="rounded-lg sm:rounded-xl bg-gray-200 px-5 py-2 text-gray-800 hover:bg-gray-300">
            Huỷ
        </a>
    </div>
</div>

<script>
    const addAttributeValueButton = document.getElementById('add-attribute-value');
    const newAttributeValues = document.getElementById('new-attribute-values');
    let newAttributeValueIndex = {{ count(old('new_values', [['value' => '', 'color_code' => '']])) }};

    addAttributeValueButton.addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'grid grid-cols-1 items-end gap-3 rounded border border-dashed p-3 md:grid-cols-[1fr_140px]';
        row.innerHTML = `
            <div>
                <x-admin.label class="mb-1 block font-medium text-xs sm:text-sm">Giá trị mới</x-admin.label>
                <x-admin.input name="new_values[${newAttributeValueIndex}][value]" maxlength="150" class="w-full rounded-lg sm:rounded-xl border-gray-300 text-sm" />
            </div>
            <div>
                <x-admin.label class="mb-1 block font-medium text-xs sm:text-sm">Mã màu</x-admin.label>
                <x-admin.input name="new_values[${newAttributeValueIndex}][color_code]" type="text" maxlength="7" placeholder="#000000" class="w-full rounded-lg sm:rounded-xl border-gray-300 text-sm" />
            </div>
        `;
        newAttributeValues.append(row);
        newAttributeValueIndex++;
    });
</script>
```

## File: resources/views/admin/attributes/edit.blade.php
```php
{{-- Chỉnh sửa thuộc tính sản phẩm trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Chỉnh sửa thuộc tính')
@section ('page_title', 'Chỉnh sửa thuộc tính')

@section ('content')
<x-admin.form-page title="Chỉnh sửa thuộc tính" :back-url="route('admin.attributes.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form method="POST" action="{{ route('admin.attributes.update', $attribute) }}">
            @csrf
            @method ('PUT')
            @include ('admin.attributes._form')
        </form>
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/banners/edit.blade.php
```php
{{-- Mẫu giao diện chỉnh sửa banner trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Chỉnh sửa banner')
@section ('page_title', 'Chỉnh sửa banner')

@section ('content')
<x-admin.form-page :title="'Chỉnh sửa banner #' . $banner->id" :back-url="route('admin.banners.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        @include ('admin.banners._form', ['banner' => $banner])
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/brands/_form.blade.php
```php
{{-- Mẫu giao diện form thương hiệu trong trang quản trị. --}}
<div class="space-y-5">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium mb-1"
                >Tên <span class="text-red-500">*</span></x-admin.label>
            <x-admin.input
                type="text"
                name="name"
                value="{{ old('name', $brand->name) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                required
            />
            @error ('name')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div>
            <x-admin.label class="block font-medium mb-1">Slug</x-admin.label>
            <x-admin.input
                type="text"
                name="slug"
                value="{{ old('slug', $brand->slug) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
            @error ('slug')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    <div>
        <x-admin.label class="block font-medium mb-1">Mô tả</x-admin.label>
        <textarea
            name="description"
            rows="3"
            class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm"
            >{{ old('description', $brand->description) }}</textarea
        >
        @error ('description')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium mb-1">Logo</x-admin.label>
            <x-admin.input
                type="file"
                name="logo"
                accept="image/*"
                data-image-preview-target="#brand-logo-preview"
                class="w-full file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 text-sm"
            />
            <div id="brand-logo-preview" class="mt-2 flex flex-wrap gap-2 hidden" aria-live="polite"></div>
            @if ($brand->logo_url)
                <div class="mt-2 flex items-center gap-2">
                    <img
                        src="{{ asset('storage/' . $brand->logo_url) }}"
                        class="h-20 w-20 object-cover rounded-lg sm:h-32 sm:w-32 sm:rounded-xl border"
                    />
                    <span class="text-gray-500 text-xs sm:text-sm">Logo hiện tại</span>
                </div>
            @endif
            @error ('logo')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div class="flex items-end pb-2">
            <x-admin.label class="inline-flex items-center gap-2 cursor-pointer">
                <x-admin.input type="hidden" name="is_active" value="0" />
                <x-admin.input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    :checked="old('is_active', $brand->is_active ?? true)"
                    class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600"
                />
                <span class="text-xs sm:text-sm">Đang hoạt động</span>
            </x-admin.label>
        </div>
    </div>

    <div class="pt-3 border-t flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
        <button
            type="submit"
            class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg sm:rounded-xl font-medium min-h-10 w-full sm:w-auto"
        >
            Lưu
        </button>
        <a
            href="{{ route('admin.brands.index') }}"
            class="px-5 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg sm:rounded-xl"
            >Huỷ</a
        >
    </div>
</div>
```

## File: resources/views/admin/brands/edit.blade.php
```php
{{-- Mẫu giao diện chỉnh sửa thương hiệu trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Chỉnh sửa thương hiệu')
@section ('page_title', 'Chỉnh sửa thương hiệu')

@section ('content')
<x-admin.form-page title="Chỉnh sửa thương hiệu" :back-url="route('admin.brands.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form
            method="POST"
            action="{{ route('admin.brands.update', $brand) }}"
            enctype="multipart/form-data"
        >
            @csrf
            @method ('PUT')
            @include ('admin.brands._form')
        </form>
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/categories/edit.blade.php
```php
{{-- Mẫu giao diện chỉnh sửa danh mục trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Chỉnh sửa danh mục')
@section ('page_title', 'Chỉnh sửa danh mục')

@section ('content')
<x-admin.form-page title="Chỉnh sửa danh mục" :back-url="route('admin.categories.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form
            method="POST"
            action="{{ route('admin.categories.update', $category) }}"
            enctype="multipart/form-data"
        >
            @csrf
            @method ('PUT')
            @include ('admin.categories._form')
        </form>
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/faqs/edit.blade.php
```php
{{-- Mẫu giao diện chỉnh sửa câu hỏi thường gặp trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Chỉnh sửa FAQ')
@section ('page_title', 'Chỉnh sửa FAQ')

@section ('content')
<x-admin.form-page :title="'Chỉnh sửa FAQ #' . $faq->id" :back-url="route('admin.faqs.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        @include ('admin.faqs._form', ['faq' => $faq])
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/import_receipts/create.blade.php
```php
@extends('layouts.admin')
@section('title', 'Thêm phiếu nhập kho')
@section('page_title', 'Thêm phiếu nhập kho')

@section('content')
<x-admin.form-page title="Thêm phiếu nhập kho" :back-url="route('admin.import_receipts.index')" wide>
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form method="POST" action="{{ route('admin.import_receipts.store') }}">
            @csrf
            @include('admin.import_receipts._form', ['receipt' => null])
        </form>
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/import_receipts/edit.blade.php
```php
@extends('layouts.admin')
@section('title', 'Chỉnh sửa phiếu nhập')
@section('page_title', 'Chỉnh sửa phiếu ' . $receipt->code)

@section('content')
<x-admin.form-page :title="'Chỉnh sửa phiếu ' . $receipt->code" :back-url="route('admin.import_receipts.index')" wide>
    <div x-data="{
        showConfirm: @js((bool) session()->pull('open_confirm', false)),
        showCancel: false,
        showUnsaved: false,
        formEl: null,
        baseline: '',
        init() {
            this.formEl = document.getElementById('receipt-form');
            if (this.formEl) {
                // Chụp baseline sau khi Alpine render xong các dòng chi tiết (x-for)
                setTimeout(() => { this.baseline = this.serializeForm(); }, 0);
            }
        },
        serializeForm() {
            if (!this.formEl) return '';
            const fd = new FormData(this.formEl);
            const parts = [];
            for (const [k, v] of fd.entries()) {
                parts.push(encodeURIComponent(k) + '=' + encodeURIComponent(v));
            }
            return parts.join('&');
        },
        isDirty() {
            return this.formEl ? this.serializeForm() !== this.baseline : false;
        },
        openConfirm() {
            if (this.isDirty()) {
                this.showUnsaved = true;   // Có thay đổi chưa lưu, hỏi trước
            } else {
                this.showConfirm = true;   // Không thay đổi, xác nhận như bình thường
            }
        },
        saveAndContinue() {
            this.showUnsaved = false;
            if (!this.formEl.checkValidity()) {
                this.formEl.reportValidity();
                return;
            }
            const flag = document.createElement('input');
            flag.type = 'hidden';
            flag.name = 'then_confirm';
            flag.value = '1';
            this.formEl.appendChild(flag);
            this.formEl.requestSubmit();   // Lưu xong server redirect lại và mở modal xác nhận
        },
        discardAndClose() {
            this.showUnsaved = false;      // Không lưu, hủy thao tác xác nhận
        },
     }">
        <div class="flex flex-wrap justify-end gap-2 mb-3 sm:mb-4 flex-col sm:flex-row sm:justify-end">
            @if ($receipt->isDraft())
            <button type="button" @click="openConfirm()"
                class="shrink-0 rounded-lg sm:rounded-xl bg-green-600 px-4 py-2 text-white hover:bg-green-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                Xác nhận nhập kho
            </button>
            @endif

            @if ($receipt->isCompleted())
            <button type="button" @click="showCancel = true"
                class="shrink-0 rounded-lg sm:rounded-xl bg-red-600 px-4 py-2 text-white hover:bg-red-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                Huỷ phiếu
            </button>
            @endif
        </div>

        @if ($receipt->isCompleted())
        <div class="mb-3 sm:mb-4 p-3 rounded-lg sm:rounded-xl bg-yellow-100 text-yellow-800 text-xs sm:text-sm">
            Phiếu này đã nhập kho, không được chỉnh sửa và không được xóa nữa. Nếu sai, chỉ được Huỷ phiếu để đảo tồn
            kho.
        </div>
        @elseif ($receipt->isCancelled())
        <div class="mb-3 sm:mb-4 p-3 rounded-lg sm:rounded-xl bg-gray-100 text-gray-700 text-xs sm:text-sm">
            Phiếu này đã bị huỷ, không được chỉnh sửa nữa.
        </div>
        @endif

        @if ($receipt->isDraft())
        <form id="receipt-form" method="POST" action="{{ route('admin.import_receipts.update', $receipt) }}">
            @csrf
            @method('PUT')
            @include('admin.import_receipts._form', ['receipt' => $receipt])
        </form>
        @else
        <div class="pointer-events-none opacity-60">
            @include('admin.import_receipts._form', ['receipt' => $receipt])
        </div>
        @endif

        {{-- Modal: Thay đổi chưa lưu --}}
        <div x-show="showUnsaved" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4"
            style="display: none;">
            <div @click.away="showUnsaved = false" class="w-full max-w-md rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-xl">
                <h3 class="font-semibold text-gray-900 text-base sm:text-xl">Phiếu có thay đổi chưa lưu</h3>
                <p class="mt-2 text-gray-600 text-xs sm:text-sm">
                    Bạn đã chỉnh sửa phiếu <span class="font-semibold">{{ $receipt->code }}</span> nhưng chưa lưu.
                    Bạn có muốn lưu phiếu trước khi xác nhận nhập kho không?
                </p>
                <div class="mt-6 flex justify-end gap-2 flex-col sm:flex-row sm:justify-end">
                    <button type="button" @click="discardAndClose()"
                        class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                        Không lưu
                    </button>
                    <button type="button" @click="saveAndContinue()"
                        class="rounded-lg sm:rounded-xl bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                        Lưu phiếu
                    </button>
                </div>
            </div>
        </div>

        {{-- Modal: Xác nhận nhập kho --}}
        <div x-show="showConfirm" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4"
            style="display: none;">
            <div @click.away="showConfirm = false" class="w-full max-w-md rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-xl">
                <h3 class="font-semibold text-gray-900 text-base sm:text-xl">Xác nhận nhập kho?</h3>
                <p class="mt-2 text-gray-600 text-xs sm:text-sm">
                    Sau bước này phiếu <span class="font-semibold">{{ $receipt->code }}</span> sẽ được nhập kho và <span
                        class="font-semibold text-red-600">không sửa được nữa</span>.
                </p>
                <div class="mt-6 flex justify-end gap-2 flex-col sm:flex-row sm:justify-end">
                    <button type="button" @click="showConfirm = false"
                        class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                        Hủy
                    </button>
                    <form method="POST" action="{{ route('admin.import_receipts.confirm', $receipt) }}">
                        @csrf
                        <button type="submit"
                            class="rounded-lg sm:rounded-xl bg-green-600 px-4 py-2 text-white hover:bg-green-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                            Đồng ý, nhập kho
                        </button>
                    </form>
                </div>
            </div>
        </div>

        {{-- Modal: Huỷ phiếu --}}
        <div x-show="showCancel" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4"
            style="display: none;">
            <div @click.away="showCancel = false" class="w-full max-w-md rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-xl">
                <h3 class="font-semibold text-gray-900 text-base sm:text-xl">Huỷ phiếu nhập?</h3>
                <p class="mt-2 text-gray-600 text-xs sm:text-sm">
                    Huỷ phiếu <span class="font-semibold">{{ $receipt->code }}</span> sẽ đảo tồn kho về như trước khi
                    nhập.
                </p>
                <form method="POST" action="{{ route('admin.import_receipts.cancel', $receipt) }}">
                    @csrf
                    <x-admin.input name="reason" placeholder="Lý do huỷ (bắt buộc)" required
                        class="mt-4 w-full rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                    <div class="mt-6 flex justify-end gap-2 flex-col sm:flex-row sm:justify-end">
                        <button type="button" @click="showCancel = false"
                            class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                            Hủy
                        </button>
                        <button type="submit" class="rounded-lg sm:rounded-xl bg-red-600 px-4 py-2 text-white hover:bg-red-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                            Đồng ý huỷ
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/import_receipts/show.blade.php
```php
@extends('layouts.admin')
@section('title', 'Phiếu ' . $receipt->code)

@section('content')
<div x-data="{ showConfirm: false, action: 'confirm' }">
    <div class="mb-3 sm:mb-6 flex gap-2 sm:gap-4 flex-col sm:flex-row sm:items-center sm:justify-between">
        <h1 class="font-bold text-base sm:text-xl">Phiếu {{ $receipt->code }}</h1>

        <div class="flex flex-wrap items-center justify-end gap-2 flex-col sm:flex-row sm:justify-end">
                <a href="{{ route('admin.import-receipts.print', $receipt->id) }}" target="_blank"
                    class="shrink-0 rounded-lg sm:rounded-xl bg-gray-900 px-4 py-2 text-white hover:bg-black text-xs sm:text-sm">
                    🖨 In phiếu nhập
                </a>

                @if ($receipt->isDraft())
                <button type="button" @click="action = 'confirm'; showConfirm = true"
                    class="shrink-0 rounded-lg sm:rounded-xl bg-green-600 px-4 py-2 text-white hover:bg-green-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                    Xác nhận nhập kho
                </button>
                @endif

                @if ($receipt->isCompleted())
                <button type="button" @click="action = 'cancel'; showConfirm = true"
                    class="shrink-0 rounded-lg sm:rounded-xl bg-red-600 px-4 py-2 text-white hover:bg-red-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                    Huỷ phiếu
                </button>
                @endif

                @if ($receipt->isDraft())
                <x-admin.edit-link :href="route('admin.import_receipts.edit', $receipt)" />
                @endif
                <x-admin.back-button :href="route('admin.import_receipts.index')" />
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-2 sm:gap-4 bg-white p-3 sm:p-4 rounded-lg sm:rounded-xl border">
        <div>NCC: <strong>{{ $receipt->supplier?->name }}</strong></div>
        <div>Kho: <strong>{{ $receipt->warehouse?->name }}</strong></div>
        <div>Trạng thái: <strong>{{ \App\Models\ImportReceipt::STATUSES[$receipt->status] }}</strong></div>
        <div>Ngày HĐ: {{ $receipt->invoice_date?->format('d/m/Y') ?? '-' }}</div>
        <div>Ký hiệu / số HĐ: {{ $receipt->invoice_symbol ?? '-' }} / {{ $receipt->invoice_number ?? '-' }}</div>
        <div>Tạo bởi: {{ $receipt->creator?->full_name ?? '-' }}</div>
        @if ($receipt->confirmed_at)
        <div>Xác nhận bởi: <strong>{{ $receipt->confirmer?->full_name }}</strong> lúc
            {{ $receipt->confirmed_at->format('d/m/Y H:i') }}
        </div>
        @endif
        @if ($receipt->note)
        <div>Ghi chú: {{ $receipt->note }}</div>
        @endif
    </div>

    <x-admin.table class="w-full mt-4 text-xs sm:text-sm">
        <thead class="hidden md:table-header-group bg-gray-50">
            <tr>
                <th class="p-2 text-left">Sản phẩm</th>
                <th class="p-2 text-left">SKU</th>
                <th class="p-2 text-right">SL</th>
                <th class="p-2 text-right">Đơn giá</th>
                <th class="p-2 text-right">Giảm</th>
                <th class="p-2 text-right">VAT</th>
                <th class="p-2 text-right">Thành tiền</th>
            </tr>
        </thead>
        <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
            @foreach ($receipt->details as $d)
            <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:border-t">
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm</span>{{ $d->product_name }}</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SKU</span>{{ $d->sku }}</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SL</span>{{ number_format($d->quantity) }}</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Đơn giá</span>{{ vnd($d->unit_cost) }}</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Giảm</span>{{ vnd($d->discount_amount) }}</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">VAT</span>{{ $d->tax_rate === null ? 'KCT' : $d->tax_rate . '%' }}
                    ({{ vnd($d->tax_amount) }})</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thành tiền</span>{{ vnd($d->line_total) }}</td>
            </tr>
            @endforeach
        </tbody>
        <tfoot class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-footer-group">
            <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:border-t font-semibold">
                <td colspan="6" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right">Subtotal</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Subtotal</span>{{ vnd($receipt->subtotal) }}</td>
            </tr>
            <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                <td colspan="6" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right">Giảm giá phiếu</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Giảm giá phiếu</span>-{{ vnd($receipt->discount_amount) }}</td>
            </tr>
            <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                <td colspan="6" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right">Phí VC</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Phí VC</span>+{{ vnd($receipt->shipping_fee) }}</td>
            </tr>
            <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                <td colspan="6" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right">VAT</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">VAT</span>+{{ vnd($receipt->tax_amount) }}</td>
            </tr>
            <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:border-t font-semibold">
                <td colspan="6" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right">Tổng cộng</td>
                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tổng cộng</span>{{ vnd($receipt->total) }}</td>
            </tr>
        </tfoot>
    </x-admin.table>

    {{-- Modal xác nhận thao tác phiếu nhập --}}
    <div x-show="showConfirm" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-3 sm:p-4"
        style="display: none;">
        <div @click.away="showConfirm = false" class="w-full max-w-md rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-xl">
            <h3 class="font-semibold text-gray-900 text-base sm:text-xl"
                x-text="action === 'cancel' ? 'Huỷ phiếu nhập?' : 'Xác nhận nhập kho?'"></h3>
            <p x-show="action === 'confirm'" class="mt-2 text-gray-600 text-xs sm:text-sm">
                Xác nhận phiếu <span class="font-semibold">{{ $receipt->code }}</span> sẽ cộng tồn kho.
            </p>
            <p x-show="action === 'cancel'" class="mt-2 text-gray-600 text-xs sm:text-sm">
                Huỷ phiếu <span class="font-semibold">{{ $receipt->code }}</span> sẽ đảo tồn kho về như trước khi nhập.
            </p>
            <form method="POST"
                :action="action === 'cancel' ? '{{ route('admin.import_receipts.cancel', $receipt) }}' : '{{ route('admin.import_receipts.confirm', $receipt) }}'">
                @csrf
                <template x-if="action === 'cancel'">
                    <x-admin.input name="reason" placeholder="Lý do huỷ (bắt buộc)" required
                        class="mt-4 w-full rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                </template>
                <div class="mt-6 flex justify-end gap-2 flex-col sm:flex-row sm:justify-end">
                    <button type="button" @click="showConfirm = false"
                        class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                        Huỷ
                    </button>
                    <button type="submit" class="rounded-lg sm:rounded-xl px-4 py-2 text-white text-xs sm:text-sm min-h-10 w-full sm:w-auto"
                        :class="action === 'cancel' ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700'"
                        x-text="action === 'cancel' ? 'Đồng ý huỷ' : 'Đồng ý xác nhận'">
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
```

## File: resources/views/admin/pages/edit.blade.php
```php
{{-- Mẫu giao diện chỉnh sửa trang tĩnh trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Chỉnh sửa trang')
@section ('page_title', 'Chỉnh sửa trang tĩnh')

@section ('content')
<x-admin.form-page title="Chỉnh sửa trang tĩnh" :back-url="route('admin.pages.index')">
    <x-slot:actions>
            <a
                href="{{ route('page.show', $page) }}"
                target="_blank"
                class="inline-flex items-center gap-1 rounded-lg sm:rounded-xl border border-gray-300 bg-white px-4 py-2 font-medium text-gray-700 hover:bg-gray-50 text-xs sm:text-sm min-h-10 w-full justify-center sm:w-auto"
            >
                <span>Xem trên storefront</span>
                <x-icons.arrow direction="external" />
            </a>
    </x-slot:actions>
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <h2 class="mb-3 sm:mb-4 font-semibold text-gray-800 text-base sm:text-xl">{{ $page->title }}</h2>
        @include ('admin.pages._form')
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/post_categories/edit.blade.php
```php
{{-- Mẫu giao diện chỉnh sửa danh mục bài viết trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Chỉnh sửa danh mục blog')
@section ('page_title', 'Chỉnh sửa danh mục blog')

@section ('content')
<x-admin.form-page title="Chỉnh sửa danh mục blog" :back-url="route('admin.post_categories.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <h2 class="mb-3 sm:mb-4 font-semibold text-gray-800 text-base sm:text-xl">{{ $category->name }}</h2>
        @include ('admin.post_categories._form')
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/posts/edit.blade.php
```php
{{-- Mẫu giao diện chỉnh sửa bài viết trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Chỉnh sửa bài viết')
@section ('page_title', 'Chỉnh sửa bài viết')

@section ('content')
<x-admin.form-page title="Chỉnh sửa bài viết" :back-url="route('admin.posts.index')">
    <x-slot:actions>
        @if ($post->status === \App\Models\Post::STATUS_PUBLISHED)
        <a href="{{ route('blog.show', $post) }}" target="_blank"
            class="inline-flex items-center gap-1 rounded-lg sm:rounded-xl border border-gray-300 bg-white px-4 py-2 font-medium text-gray-700 hover:bg-gray-50 text-xs sm:text-sm min-h-10 w-full justify-center sm:w-auto">
            <span>Xem trên storefront</span>
            <x-icons.arrow direction="external" />
        </a>
        @endif
    </x-slot:actions>
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <h2 class="mb-3 sm:mb-4 font-semibold text-gray-800 text-base sm:text-xl">{{ $post->title }}</h2>
        @include ('admin.posts._form')
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/suppliers/create.blade.php
```php
{{-- Mẫu giao diện tạo mới nhà cung cấp trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Thêm nhà cung cấp')
@section ('page_title', 'Thêm nhà cung cấp')

@section ('content')
<x-admin.form-page title="Thêm nhà cung cấp" :back-url="route('admin.suppliers.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form method="POST" action="{{ route('admin.suppliers.store') }}">
            @csrf
            @include ('admin.suppliers._form')
        </form>
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/suppliers/edit.blade.php
```php
{{-- Mẫu giao diện chỉnh sửa nhà cung cấp trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Chỉnh sửa nhà cung cấp')
@section ('page_title', 'Chỉnh sửa nhà cung cấp')

@section ('content')
<x-admin.form-page title="Chỉnh sửa nhà cung cấp" :back-url="route('admin.suppliers.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form method="POST" action="{{ route('admin.suppliers.update', $supplier) }}">
            @csrf
            @method ('PUT')
            @include ('admin.suppliers._form', ['supplier' => $supplier])
        </form>
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/users/create.blade.php
```php
{{-- Thêm tài khoản quản trị và gán nhanh một vai trò có sẵn. --}}
@extends ('layouts.admin')
@section ('title', 'Thêm tài khoản quản trị')
@section ('page_title', 'Thêm tài khoản quản trị')

@section ('content')
<x-admin.form-page title="Thêm tài khoản quản trị" :back-url="route('admin.users.index', ['type' => 'admin'])">
    <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3 sm:space-y-6 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        @csrf

        <div>
            <x-admin.label for="full_name" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Họ tên</x-admin.label>
            <x-admin.input id="full_name" name="full_name" type="text" value="{{ old('full_name') }}" required maxlength="150"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
            @error ('full_name')
            <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>

        <div class="grid gap-2 sm:gap-4 md:grid-cols-2">
            <div>
                <x-admin.label for="email" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Email</x-admin.label>
                <x-admin.input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="191"
                    autocomplete="email"
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                @error ('email')
                <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>
            <div>
                <x-admin.label for="phone" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Điện thoại</x-admin.label>
                <x-admin.input id="phone" name="phone" type="text" value="{{ old('phone') }}" maxlength="20"
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                @error ('phone')
                <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>
        </div>

        <div>
            <x-admin.label for="role" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Vai trò</x-admin.label>
            <x-admin.select id="role" name="role" required
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                @foreach ($roles as $role)
                <option value="{{ $role->name }}" @selected(old('role', 'staff' )===$role->name)>
                    @if ($role->name === 'admin')
                    admin - toàn quyền
                    @elseif ($role->name === 'staff')
                    staff - quyền nhân viên
                    @elseif ($role->name === 'sales')
                    sales - bán hàng / CSKH
                    @elseif ($role->name === 'catalog')
                    catalog - sản phẩm &amp; nội dung
                    @else
                    warehouse - quyền kho
                    @endif
                </option>
                @endforeach
            </x-admin.select>
            @error ('role')
            <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
            @if ($roles->contains('name', 'admin'))
            <p class="mt-1 rounded-lg sm:rounded-xl bg-amber-50 px-3 py-2 text-amber-800 text-xs sm:text-sm">
                Vai trò admin cấp toàn quyền trên hệ thống.
            </p>
            @endif
        </div>

        @if ($roles->isEmpty())
        <p class="rounded-lg sm:rounded-xl bg-red-50 px-3 py-2 text-red-700 text-xs sm:text-sm">
            Chưa có vai trò quản trị. Hãy chạy seeder phân quyền trước khi tạo tài khoản.
        </p>
        @endif

        <div class="grid gap-2 sm:gap-4 md:grid-cols-2">
            <div>
                <x-admin.label for="password" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Mật khẩu</x-admin.label>
                <x-admin.input id="password" name="password" type="password" required autocomplete="new-password"
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                @error ('password')
                <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>
            <div>
                <x-admin.label for="password_confirmation" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">
                    Nhập lại mật khẩu
                </x-admin.label>
                <x-admin.input id="password_confirmation" name="password_confirmation" type="password" required
                    autocomplete="new-password"
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
            </div>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:justify-end">
            <button type="submit" @disabled ($roles->isEmpty())
                class="rounded-lg sm:rounded-xl bg-indigo-600 px-5 py-2 font-medium text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto
                disabled:cursor-not-allowed disabled:opacity-50">
                Thêm tài khoản
            </button>
        </div>
    </form>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/users/edit.blade.php
```php
{{-- Chỉnh sửa thông tin, trạng thái và quyền của tài khoản. --}}
@extends ('layouts.admin')
@section ('title', 'Chỉnh sửa tài khoản')
@section ('page_title', 'Chỉnh sửa tài khoản')

@section ('content')
<x-admin.form-page title="Chỉnh sửa tài khoản" :back-url="route('admin.users.index', ['type' => $type])">
    <form method="POST" action="{{ route('admin.users.update', ['user' => $user, 'type' => $type]) }}"
        class="space-y-3 sm:space-y-6 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        @csrf
        @method ('PATCH')

        <h3 class="font-semibold text-gray-800 text-base sm:text-xl">Thông tin tài khoản</h3>

        <div>
            <x-admin.label for="full_name" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Họ tên</x-admin.label>
            <x-admin.input id="full_name" name="full_name" type="text" value="{{ old('full_name', $user->full_name) }}" required
                maxlength="150"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
            @error ('full_name')
            <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>

        <div class="grid gap-2 sm:gap-4 md:grid-cols-2">
            <div>
                <x-admin.label for="email" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Email</x-admin.label>
                <x-admin.input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                    maxlength="191"
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                @error ('email')
                <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>
            <div>
                <x-admin.label for="phone" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Điện thoại</x-admin.label>
                <x-admin.input id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}" maxlength="20"
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                @error ('phone')
                <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>
        </div>

        <div>
            <x-admin.label for="status" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Trạng thái</x-admin.label>
            @if ($isPrimaryAdmin)
            <x-admin.input type="hidden" name="status" value="active" />
            <p class="rounded-lg sm:rounded-xl bg-indigo-50 px-3 py-2 text-indigo-800 text-xs sm:text-sm">
                Tài khoản admin chính luôn được giữ hoạt động.
            </p>
            @else
            <x-admin.select id="status" name="status"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                <option value="active" @selected (old('status', $user->status) === 'active')>Hoạt động</option>
                <option value="inactive" @selected (old('status', $user->status) === 'inactive')>Khóa tài khoản</option>
            </x-admin.select>
            @endif
            @error ('status')
            <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:justify-end">
            <button type="submit"
                class="rounded-lg sm:rounded-xl bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                Lưu thông tin
            </button>
        </div>
    </form>

    @if ($isAdminAccount)
    <section class="space-y-3 sm:space-y-6 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <div>
            <h3 class="font-semibold text-gray-800 text-base sm:text-xl">Quyền quản trị</h3>
            <p class="mt-1 text-gray-500 text-xs sm:text-sm">
                Vai trò được gán: {{ $user->getRoleNames()->implode(', ') ?: 'Chưa có vai trò' }}
            </p>
        </div>

        @if ($isPrimaryAdmin)
        <p class="rounded-lg sm:rounded-xl bg-amber-50 px-3 py-2 text-amber-800 text-xs sm:text-sm">
            Admin chính luôn có toàn bộ quyền và không thể bị giới hạn tại đây.
        </p>
        @else
        <form method="POST" action="{{ route('admin.users.role', ['user' => $user, 'type' => $type]) }}"
            class="space-y-3 rounded-lg sm:rounded-xl border p-3 sm:p-4">
            @csrf
            @method ('PATCH')
            <div>
                <x-admin.label for="role" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Gán nhanh vai trò có sẵn</x-admin.label>
                <x-admin.select id="role" name="role" required
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    @foreach ($assignableRoles as $role)
                    <option value="{{ $role->name }}" @selected(old('role', $user->getRoleNames()->first()) ===
                        $role->name)>
                        @if ($role->name === 'admin')
                        admin - toàn quyền
                        @elseif ($role->name === 'staff')
                        staff - quyền nhân viên
                        @elseif ($role->name === 'sales')
                        sales - bán hàng / CSKH
                        @elseif ($role->name === 'catalog')
                        catalog - sản phẩm &amp; nội dung
                        @else
                        warehouse - quyền kho
                        @endif
                    </option>
                    @endforeach
                </x-admin.select>
                @error ('role')
                <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
                <p class="mt-1 text-gray-500 text-xs sm:text-sm">
                    Chọn vai trò sẽ thay thế các vai trò hiện tại và xóa quyền riêng để dùng bộ quyền mặc định.
                </p>
                @if ($assignableRoles->contains('name', 'admin'))
                <p class="mt-1 text-amber-700 text-xs sm:text-sm">Vai trò admin cấp toàn quyền trên hệ thống.</p>
                @endif
            </div>
            <div class="flex flex-col gap-2 sm:flex-row sm:justify-end">
                <button type="submit"
                    class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 font-medium text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                    Gán vai trò
                </button>
            </div>
        </form>

        <form method="POST" action="{{ route('admin.users.permissions', ['user' => $user, 'type' => $type]) }}"
            x-data="{ permissionMode: @js(old('mode', $permissionMode)) }" class="space-y-3 sm:space-y-6">
            @csrf
            @method ('PATCH')

            <fieldset class="space-y-3">
                <legend class="mb-2 font-medium text-gray-700 text-xs sm:text-sm">Nguồn quyền</legend>
                <x-admin.label class="flex items-start gap-2 text-gray-700 text-xs sm:text-sm">
                    <x-admin.input type="radio" name="mode" value="role" x-model="permissionMode" :checked="old('mode',
                        $permissionMode)==='role'"
                        class="mt-0.5 border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                    <span>Dùng bộ quyền mặc định của vai trò.</span>
                </x-admin.label>
                <x-admin.label class="flex items-start gap-2 text-gray-700 text-xs sm:text-sm">
                    <x-admin.input type="radio" name="mode" value="custom" x-model="permissionMode" :checked="old('mode',
                        $permissionMode)==='custom'"
                        class="mt-0.5 border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                    <span>Chọn quyền riêng; danh sách này thay thế quyền mặc định của vai trò.</span>
                </x-admin.label>
                @error ('mode')
                <x-admin.error class="text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </fieldset>

            <div x-show="permissionMode === 'role'" x-cloak
                class="space-y-3 rounded-lg sm:rounded-xl border border-indigo-100 bg-indigo-50 p-3 sm:p-4">
                <p class="font-medium text-gray-800 text-xs sm:text-sm">Vai trò và quyền mặc định đang áp dụng</p>
                @forelse ($rolePermissions as $group => $groupPermissions)
                <div>
                    <p class="mb-1 font-semibold uppercase text-gray-500 text-xs sm:text-sm">{{ $group }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($groupPermissions as $permission)
                        <x-admin.badge class="bg-white text-gray-700">
                            {{ $permission->name }}
                        </x-admin.badge>
                        @endforeach
                    </div>
                </div>
                @empty
                <p class="text-gray-600 text-xs sm:text-sm">Vai trò này chưa được cấp quyền mặc định.</p>
                @endforelse
            </div>

            <div x-show="permissionMode === 'custom'" x-cloak class="space-y-3 sm:space-y-6 rounded-lg sm:rounded-xl border p-3 sm:p-4">
                @foreach ($permissions as $group => $groupPermissions)
                <fieldset>
                    <legend class="mb-2 font-semibold capitalize text-gray-800">{{ $group }}</legend>
                    <div class="grid gap-2 md:grid-cols-2">
                        @foreach ($groupPermissions as $permission)
                        <x-admin.label class="flex items-start gap-2 text-gray-700 text-xs sm:text-sm">
                            <x-admin.input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                :checked="in_array($permission->id, $selectedPermissionIds)"
                                x-bind:disabled="permissionMode !== 'custom'"
                                class="mt-0.5 rounded-lg sm:rounded-xl border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                            <span>{{ $permission->name }}</span>
                        </x-admin.label>
                        @endforeach
                    </div>
                </fieldset>
                @endforeach
            </div>
            @error ('permissions')
            <x-admin.error class="text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
            @foreach ($errors->getMessages() as $field => $messages)
            @if (str_starts_with($field, 'permissions.'))
            @foreach ($messages as $message)
            <x-admin.error class="text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @endforeach
            @endif
            @endforeach

            <div class="flex flex-col gap-2 sm:flex-row sm:justify-end">
                <button type="submit"
                    class="rounded-lg sm:rounded-xl bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                    Lưu quyền
                </button>
            </div>
        </form>
        @endif
    </section>
    @endif
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/warehouses/_form.blade.php
```php
{{-- Mẫu giao diện form kho hàng trong trang quản trị. --}}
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
```

## File: resources/views/admin/warehouses/edit.blade.php
```php
{{-- Mẫu giao diện chỉnh sửa kho hàng trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Chỉnh sửa kho')
@section ('page_title', 'Chỉnh sửa kho')

@section ('content')
<x-admin.form-page :title="'Chỉnh sửa kho: ' . $warehouse->name"
    :back-url="route('admin.warehouses.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form
            method="POST"
            action="{{ route('admin.warehouses.update', $warehouse) }}"
        >
            @csrf
            @method ('PUT')
            @include ('admin.warehouses._form', ['warehouse' => $warehouse])
        </form>
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/attributes/create.blade.php
```php
{{-- Tạo thuộc tính sản phẩm trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Thêm thuộc tính')
@section ('page_title', 'Thêm thuộc tính')

@section ('content')
<x-admin.form-page title="Thêm thuộc tính" :back-url="route('admin.attributes.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form method="POST" action="{{ route('admin.attributes.store') }}">
            @csrf
            @include ('admin.attributes._form')
        </form>
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/banners/_form.blade.php
```php
{{-- Mẫu giao diện form banner trong trang quản trị. --}}
@php
    $isEdit = $banner->exists;
    $action = $isEdit ? route('admin.banners.update', $banner) : route('admin.banners.store');
    $positions = \App\Models\Banner::POSITIONS;
@endphp

<form
    method="POST"
    action="{{ $action }}"
    enctype="multipart/form-data"
    class="space-y-5"
>
    @csrf
    @if ($isEdit)
        @method ('PUT')
    @endif

    {{-- Title --}}
    <div>
        <x-admin.label class="block font-medium mb-1">Tiêu đề</x-admin.label>
        <x-admin.input
            type="text"
            name="title"
            value="{{ old('title', $banner->title) }}"
            class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            placeholder="VD: Khuyến mãi iPhone 15 Pro Max"
        />
        @error ('title')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Image current --}}
    @if ($isEdit && $banner->image)
        <div>
            <x-admin.label class="block font-medium mb-1">Ảnh hiện tại</x-admin.label>
            <img
                src="{{ $banner->image_url }}"
                alt="banner"
                class="rounded-lg sm:rounded-xl border max-h-40 object-cover"
            />
            <p class="text-gray-500 mt-1 break-all text-xs sm:text-sm">Path: <code>{{ $banner->image }}</code></p>
        </div>
    @endif

    {{-- Upload file --}}
    <div>
        <x-admin.label class="block font-medium mb-1">
            Upload ảnh {{ $isEdit ? '(để trống nếu không đổi)' : '' }}
        </x-admin.label>
        <x-admin.input
            type="file"
            name="image_file"
            accept="image/*"
            data-image-preview-target="#banner-file-preview"
            class="w-full border rounded-lg sm:rounded-xl px-3 py-2 file:mr-3 file:py-1 file:px-3 file:rounded file:border-0 file:bg-indigo-50 file:text-indigo-700 text-sm"
        />
        <div id="banner-file-preview" class="mt-2 flex flex-wrap gap-2 hidden" aria-live="polite"></div>
        <p class="text-gray-500 mt-1 text-xs sm:text-sm">JPG/PNG/WEBP, tối đa 2MB. Kích thước gợi ý: 1200×400.</p>
        @error ('image_file')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Hoặc URL --}}
    <div>
        <x-admin.label class="block font-medium mb-1"
            >Hoặc nhập URL ảnh (external)</x-admin.label>
        <x-admin.input
            type="text"
            name="image_url"
            id="banner-image-url-input"
            value="{{ old('image_url') }}"
            data-image-preview-url-target="#banner-url-preview-image"
            class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            placeholder="https://example.com/image.jpg"
        />
        <div data-image-preview-container @class (['mt-2 hidden' => ! old('image_url')])>
            <div class="flex items-start gap-2">
                <img id="banner-url-preview-image" @if (old('image_url')) src="{{ old('image_url') }}" @endif
                    alt="Xem trước ảnh banner" class="max-h-40 rounded-lg border object-cover" />
                <button type="button" data-image-preview-url-clear="#banner-image-url-input"
                    class="rounded-lg bg-red-600 px-2 py-1 text-xs font-medium text-white hover:bg-red-700">
                    Gỡ ảnh
                </button>
            </div>
        </div>
        <p class="text-gray-500 mt-1 text-xs sm:text-sm">Nếu vừa upload vừa nhập URL thì ưu tiên file upload.</p>
        @error ('image_url')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Link --}}
    <div>
        <x-admin.label class="block font-medium mb-1">Link khi click</x-admin.label>
        <x-admin.input
            type="text"
            name="link"
            value="{{ old('link', $banner->link) }}"
            class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            placeholder="VD: /products?q=iPhone hoặc https://..."
        />
        @error ('link')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Position + Sort --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium mb-1"
                >Vị trí <span class="text-red-500">*</span></x-admin.label>
            <x-admin.select
                name="position"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            >
                @foreach ($positions as $key => $label)
                    <option
                        value="{{ $key }}"
                        @selected (old('position', $banner->position) === $key)
                    >
                        {{ $label }}
                    </option>
                @endforeach
            </x-admin.select>
            @error ('position')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div>
            <x-admin.label class="block font-medium mb-1">Thứ tự hiển thị</x-admin.label>
            <x-admin.input
                type="number"
                name="sort_order"
                min="0"
                max="65535"
                value="{{ old('sort_order', $banner->sort_order) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
            <p class="text-gray-500 mt-1 text-xs sm:text-sm">Số nhỏ hiển thị trước.</p>
            @error ('sort_order')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    {{-- Active --}}
    <div>
        <x-admin.label class="inline-flex items-center gap-2 cursor-pointer">
            <x-admin.input type="hidden" name="is_active" value="0" />
            <x-admin.input
                type="checkbox"
                name="is_active"
                value="1"
                :checked="old('is_active', $banner->is_active ?? true)"
                class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600"
            />
            <span class="text-xs sm:text-sm">Hiển thị banner</span>
        </x-admin.label>
    </div>

    {{-- Actions --}}
    <div class="pt-3 border-t flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
        <button
            type="submit"
            class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg sm:rounded-xl font-medium min-h-10 w-full sm:w-auto"
        >
            {{ $isEdit ? 'Cập nhật' : 'Thêm banner' }}
        </button>
        <a
            href="{{ route('admin.banners.index') }}"
            class="px-5 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg sm:rounded-xl"
        >
            Hủy
        </a>
    </div>
</form>
```

## File: resources/views/admin/banners/create.blade.php
```php
{{-- Mẫu giao diện tạo mới banner trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Thêm banner')
@section ('page_title', 'Thêm banner')

@section ('content')
<x-admin.form-page title="Thêm banner" :back-url="route('admin.banners.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        @include ('admin.banners._form', ['banner' => $banner])
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/coupons/create.blade.php
```php
{{-- Mẫu giao diện tạo mới mã giảm giá trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Thêm mã giảm giá')
@section ('page_title', 'Thêm mã giảm giá')

@section ('content')
<x-admin.form-page title="Thêm mã giảm giá" :back-url="route('admin.coupons.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form method="POST" action="{{ route('admin.coupons.store') }}">
            @csrf
            @include ('admin.coupons._form', ['coupon' => $coupon])
        </form>
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/coupons/edit.blade.php
```php
{{-- Mẫu giao diện chỉnh sửa mã giảm giá trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Chỉnh sửa mã giảm giá')
@section ('page_title', 'Chỉnh sửa mã giảm giá')

@section ('content')
<x-admin.form-page :title="'Chỉnh sửa mã giảm giá ' . $coupon->code" :back-url="route('admin.coupons.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form method="POST" action="{{ route('admin.coupons.update', $coupon) }}">
            @csrf
            @method ('PUT')
            @include ('admin.coupons._form', ['coupon' => $coupon])
        </form>
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/faqs/_form.blade.php
```php
{{-- Mẫu giao diện form câu hỏi thường gặp trong trang quản trị. --}}
@php
    $isEdit = $faq->exists;
    $action = $isEdit ? route('admin.faqs.update', $faq) : route('admin.faqs.store');
    $categories = \App\Models\Faq::categories();
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @if ($isEdit)
        @method ('PUT')
    @endif

    {{-- Câu hỏi --}}
    <div>
        <x-admin.label class="block font-medium mb-1"
            >Câu hỏi <span class="text-red-500">*</span></x-admin.label>
        <x-admin.input
            type="text"
            name="question"
            value="{{ old('question', $faq->question) }}"
            class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            placeholder="VD: Làm sao để kiểm tra đơn hàng?"
        />
        @error ('question')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Danh mục --}}
    <div>
        <x-admin.label class="block font-medium mb-1">Danh mục</x-admin.label>
        <x-admin.select
            name="category"
            class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
        >
            <option value="">- Không chọn -</option>
            @foreach ($categories as $key => $label)
                <option
                    value="{{ $key }}"
                    @selected (old('category', $faq->category) === $key)
                >
                    {{ $label }}
                </option>
            @endforeach
        </x-admin.select>
        @error ('category')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Câu trả lời --}}
    <div>
        <x-admin.label class="block font-medium mb-1"
            >Câu trả lời <span class="text-red-500">*</span></x-admin.label>
        <textarea
            name="answer"
            rows="8"
            class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm"
            placeholder="Nội dung trả lời..."
            >{{ old('answer', $faq->answer) }}</textarea
        >
        @error ('answer')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Sort + Active --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium mb-1">Thứ tự hiển thị</x-admin.label>
            <x-admin.input
                type="number"
                name="sort_order"
                min="0"
                max="65535"
                value="{{ old('sort_order', $faq->sort_order) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
            />
            <p class="text-gray-500 mt-1 text-xs sm:text-sm">Số nhỏ hiển thị trước.</p>
            @error ('sort_order')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div class="flex items-center pt-7">
            <x-admin.label class="inline-flex items-center gap-2 cursor-pointer">
                <x-admin.input type="hidden" name="is_active" value="0" />
                <x-admin.input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    :checked="old('is_active', $faq->is_active ?? true)"
                    class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600"
                />
                <span class="text-xs sm:text-sm">Hiển thị trên storefront</span>
            </x-admin.label>
        </div>
    </div>

    {{-- Actions --}}
    <div class="pt-3 border-t flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
        <button
            type="submit"
            class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg sm:rounded-xl font-medium min-h-10 w-full sm:w-auto"
        >
            {{ $isEdit ? 'Cập nhật' : 'Thêm FAQ' }}
        </button>
        <a
            href="{{ route('admin.faqs.index') }}"
            class="px-5 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg sm:rounded-xl"
        >
            Hủy
        </a>
    </div>
</form>
```

## File: resources/views/admin/faqs/create.blade.php
```php
{{-- Mẫu giao diện tạo mới câu hỏi thường gặp trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Thêm FAQ')
@section ('page_title', 'Thêm FAQ')

@section ('content')
<x-admin.form-page title="Thêm FAQ" :back-url="route('admin.faqs.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        @include ('admin.faqs._form', ['faq' => $faq])
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/pages/_form.blade.php
```php
{{-- Mẫu giao diện form trang tĩnh trong trang quản trị. --}}
@php
    $isEdit = isset($page) && $page->exists;
    $action = $isEdit ? route('admin.pages.update', $page) : route('admin.pages.store');
    $method = $isEdit ? 'PUT' : 'POST';
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @method ($method)

    {{-- Title --}}
    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm">
            Tiêu đề <span class="text-red-500">*</span>
        </x-admin.label>
        <x-admin.input
            type="text"
            name="title"
            value="{{ old('title', $page->title ?? '') }}"
            class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            placeholder="VD: Giới thiệu"
        />
        @error ('title')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Slug --}}
    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm">
            Slug (URL)
            <span class="text-gray-400 font-normal text-xs sm:text-sm"
                >- để trống sẽ tự sinh từ tiêu đề</span
            >
        </x-admin.label>
        <div class="flex items-center gap-2">
            <span class="text-gray-500 text-xs sm:text-sm">/page/</span>
            <x-admin.input
                type="text"
                name="slug"
                value="{{ old('slug', $page->slug ?? '') }}"
                class="flex-1 rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 font-mono text-sm"
                placeholder="gioi-thieu"
            />
        </div>
        @error ('slug')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Body --}}
    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm">
            Nội dung (HTML) <span class="text-red-500">*</span>
        </x-admin.label>
        <p class="text-gray-500 mb-2 text-xs sm:text-sm">Được phép dùng HTML cơ bản: <code class="bg-gray-100 px-1 rounded-lg sm:rounded-xl">&lt;h2&gt;</code>, <code class="bg-gray-100 px-1 rounded-lg sm:rounded-xl">&lt;p&gt;</code>, <code class="bg-gray-100 px-1 rounded-lg sm:rounded-xl">&lt;ul&gt;&lt;li&gt;</code>, <code class="bg-gray-100 px-1 rounded-lg sm:rounded-xl">&lt;strong&gt;</code>, <code class="bg-gray-100 px-1 rounded-lg sm:rounded-xl">&lt;a href="..."&gt;</code>.</p>
        <textarea
            name="body"
            rows="16"
            class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 font-mono text-sm"
            placeholder="<h2>Tiêu đề</h2>&#10;<p>Nội dung...</p>"
            >{{ old('body', $page->body ?? '') }}</textarea
        >
        @error ('body')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Meta --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
                >Meta title (SEO)</x-admin.label>
            <x-admin.input
                type="text"
                name="meta_title"
                value="{{ old('meta_title', $page->meta_title ?? '') }}"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                placeholder="Để trống sẽ dùng tiêu đề"
            />
            @error ('meta_title')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div>
            <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
                >Meta description (SEO)</x-admin.label>
            <x-admin.input
                type="text"
                name="meta_description"
                value="{{ old('meta_description', $page->meta_description ?? '') }}"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                placeholder="Tối đa 500 ký tự"
            />
            @error ('meta_description')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    {{-- is_active --}}
    <div>
        <x-admin.label class="inline-flex items-center gap-2 cursor-pointer">
            <x-admin.input
                type="checkbox"
                name="is_active"
                value="1"
                :checked="old('is_active', $page->is_active ?? true)"
                class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600 focus:ring-indigo-500"
            />
            <span class="text-gray-700 text-xs sm:text-sm">Hiển thị (active)</span>
        </x-admin.label>
    </div>

    {{-- Footer --}}
    <div class="border-t pt-4">
        <x-admin.label class="inline-flex items-center gap-2 cursor-pointer">
            <x-admin.input
                type="checkbox"
                name="show_in_footer"
                value="1"
                :checked="old('show_in_footer', $page->show_in_footer ?? false)"
                class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600 focus:ring-indigo-500"
            />
            <span class="text-gray-700 text-xs sm:text-sm">Hiện ở footer storefront</span>
        </x-admin.label>
        <p class="text-gray-500 mt-1 ml-6 text-xs sm:text-sm">Nếu tick, link đến trang này sẽ xuất hiện ở footer (chỉ khi trang đang active).</p>

        <div class="mt-3 ml-6">
            <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm"
                >Thứ tự hiển thị ở footer</x-admin.label>
            <x-admin.input
                type="number"
                name="footer_sort"
                min="0"
                max="9999"
                value="{{ old('footer_sort', $page->footer_sort ?? 0) }}"
                class="w-full md:w-32 rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            />
            <span class="text-gray-400 ml-2 text-xs sm:text-sm">(số nhỏ hiện trước)</span>
            @error ('footer_sort')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>
    {{-- Actions --}}
    <div class="pt-3 border-t flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
        <button
            type="submit"
            class="px-4 py-2 rounded-lg sm:rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto"
        >
            {{ $isEdit ? 'Cập nhật' : 'Thêm trang' }}
        </button>
        <a
            href="{{ route('admin.pages.index') }}"
            class="px-4 py-2 rounded-lg sm:rounded-xl border border-gray-300 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto"
        >
            Huỷ
        </a>
    </div>
</form>
```

## File: resources/views/admin/post_categories/_form.blade.php
```php
{{-- Mẫu giao diện form danh mục bài viết trong trang quản trị. --}}
@php
    $isEdit = isset($category) && $category->exists;
    $action = $isEdit ? route('admin.post_categories.update', $category) : route('admin.post_categories.store');
    $method = $isEdit ? 'PUT' : 'POST';
@endphp

<form method="POST" action="{{ $action }}" class="space-y-5">
    @csrf
    @method ($method)

    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm">
            Tên danh mục <span class="text-red-500">*</span>
        </x-admin.label>
        <x-admin.input
            type="text"
            name="name"
            value="{{ old('name', $category->name ?? '') }}"
            class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            placeholder="VD: Tin công nghệ"
        />
        @error ('name')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm">
            Slug
            <span class="text-gray-400 font-normal text-xs sm:text-sm"
                >- để trống sẽ tự sinh từ tên</span
            >
        </x-admin.label>
        <x-admin.input
            type="text"
            name="slug"
            value="{{ old('slug', $category->slug ?? '') }}"
            class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 font-mono text-sm"
            placeholder="tin-cong-nghe"
        />
        @error ('slug')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
            >Mô tả</x-admin.label>
        <textarea
            name="description"
            rows="3"
            class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            placeholder="Mô tả ngắn về danh mục (tối đa 500 ký tự)"
            >{{ old('description', $category->description ?? '') }}</textarea
        >
        @error ('description')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
                >Thứ tự</x-admin.label>
            <x-admin.input
                type="number"
                name="sort_order"
                min="0"
                max="9999"
                value="{{ old('sort_order', $category->sort_order ?? 0) }}"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            />
            <p class="text-gray-400 mt-1 text-xs sm:text-sm">Số nhỏ hiện trước.</p>
            @error ('sort_order')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div class="flex items-end">
            <x-admin.label class="inline-flex items-center gap-2 cursor-pointer">
                <x-admin.input
                    type="checkbox"
                    name="is_active"
                    value="1"
                    :checked="old('is_active', $category->is_active ?? true)"
                    class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600 focus:ring-indigo-500"
                />
                <span class="text-gray-700 text-xs sm:text-sm">Hiển thị</span>
            </x-admin.label>
        </div>
    </div>

    <div class="pt-3 border-t flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
        <button
            type="submit"
            class="px-4 py-2 rounded-lg sm:rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto"
        >
            {{ $isEdit ? 'Cập nhật' : 'Thêm danh mục' }}
        </button>
        <a
            href="{{ route('admin.post_categories.index') }}"
            class="px-4 py-2 rounded-lg sm:rounded-xl border border-gray-300 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto"
        >
            Huỷ
        </a>
    </div>
</form>
```

## File: resources/views/admin/users/index.blade.php
```php
{{-- Danh sách tài khoản quản trị và tài khoản người dùng. --}}
@extends ('layouts.admin')
@section ('title', 'Quản lý tài khoản')
@section ('page_title', 'Quản lý tài khoản')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <div class="flex gap-2 sm:gap-3 flex-col sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="font-semibold text-gray-800 text-base sm:text-xl">Quản lý tài khoản</h2>
        </div>
        @if ($type === 'admin' && auth()->user()->can('user.update') && auth()->user()->can('role.update'))
        <x-admin.create-button :href="route('admin.users.create')" label="Thêm tài khoản quản trị" />
        @endif
    </div>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.users.index', ['type' => 'admin']) }}"
            class="rounded-lg sm:rounded-xl px-4 py-2 font-medium {{ $type === 'admin' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50' }} text-xs sm:text-sm">
            Tài khoản quản trị
        </a>
        <a href="{{ route('admin.users.index', ['type' => 'user']) }}"
            class="rounded-lg sm:rounded-xl px-4 py-2 font-medium {{ $type === 'user' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50' }} text-xs sm:text-sm">
            Tài khoản người dùng
        </a>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}"
        class="flex items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow flex-col md:flex-row md:flex-wrap">
        <x-admin.input type="hidden" name="type" value="{{ $type }}" />
        <div class="md:min-w-[220px] w-full flex-1">
            <x-admin.label for="account-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input id="account-search" type="text" name="q" value="{{ $keyword }}"
                placeholder="Tên, email hoặc số điện thoại..."
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
            @error ('q')
            <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <button type="submit" class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
            Tìm
        </button>
        @if ($keyword !== '')
        <a href="{{ route('admin.users.index', ['type' => $type]) }}"
            class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm">
            Xoá lọc
        </a>
        @endif
    </form>

    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Họ tên" :column="0" /></th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Email" :column="1" /></th>
                    <th class="px-4 py-3 text-left">Điện thoại</th>
                    <th class="px-4 py-3 text-left">Vai trò</th>
                    <th class="px-4 py-3 text-center"><x-admin.sort-button label="Trạng thái" :column="4" /></th>
                    <th class="px-4 py-3 text-right">Hành động</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                @forelse ($users as $user)
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium text-gray-800"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Họ tên</span>{{ $user->full_name ?: '-' }}</td>
                    <td data-sort-value="{{ $user->email ?: '-' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Email</span>{{ $user->email ?: '-' }}</td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Điện thoại</span>{{ $user->phone ?: '-' }}</td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Vai trò</span>
                        {{ $user->getRoleNames()->implode(', ') ?: 'Người dùng' }}
                    </td>
                    <td data-sort-value="{{ $user->status }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        <span
                            class="rounded-lg sm:rounded-xl px-2 py-0.5 {{ $user->status === 'active' ? 'bg-orange-100 text-orange-800' : 'bg-gray-200 text-gray-600' }} text-xs sm:text-sm">
                            {{ $user->status === 'active' ? 'Hoạt động' : 'Đã khóa' }}
                        </span>
                    </td>
                    <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                        <x-admin.edit-link :href="route('admin.users.edit', ['user' => $user, 'type' => $type])" icon-only />
                    </div></td>
                </tr>
                @empty
                <x-admin.table-empty-row colspan="6" message="Không tìm thấy tài khoản." />
                @endforelse
            </tbody>
        </x-admin.table>
    </div>

    @if ($users->hasPages())
    <x-admin.pagination :paginator="$users" />
    @endif
</div>
@endsection
```

## File: resources/views/admin/attributes/index.blade.php
```php
{{-- Danh sách thuộc tính sản phẩm trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Thuộc tính sản phẩm')

@section ('content')
    <div class="space-y-3 sm:space-y-6">
        @if ($errors->any())
            <div class="rounded-lg sm:rounded-xl bg-red-100 p-3 text-red-800 text-xs sm:text-sm">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <x-admin.list-page-header title="Danh sách thuộc tính" :count="$attributes->total()"
            :create-href="route('admin.attributes.create')" create-label="Thêm thuộc tính" />

        <form
            method="GET"
            action="{{ route('admin.attributes.index') }}"
            class="flex items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow flex-col md:flex-row md:flex-wrap"
        >
            <div class="md:min-w-[220px] w-full flex-1">
                <x-admin.label for="attribute-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">
                    Tìm kiếm
                </x-admin.label>
                <x-admin.input
                    id="attribute-search"
                    type="text"
                    name="q"
                    value="{{ $keyword }}"
                    placeholder="Tên hoặc slug..."
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                />
            </div>
            <button
                type="submit"
                class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto"
            >
                Tìm
            </button>
            @if ($keyword !== '')
                <a
                    href="{{ route('admin.attributes.index') }}"
                    class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto"
                >
                    Xoá lọc
                </a>
            @endif
        </form>

        <div class="overflow-visible bg-transparent">
            <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 text-left">#</th>
                        <th class="px-4 py-3 text-left"><x-admin.sort-button label="Tên" :column="1" /></th>
                        <th class="px-4 py-3 text-left">Slug</th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Kiểu" :column="3" /></th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Giá trị" :column="4" /></th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Sản phẩm" :column="5" /></th>
                        <th class="px-4 py-3 text-right">Hành động</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    @forelse ($attributes as $attribute)
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">#</span>{{ $attribute->id }}</td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên</span>{{ $attribute->name }}</td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Slug</span>{{ $attribute->slug }}</td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Kiểu</span>
                                {{ $attribute->type === 'color' ? 'Màu sắc' : 'Danh sách' }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Giá trị</span>{{ $attribute->values_count }}</td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm</span>{{ $attribute->product_attributes_count }}</td>
                            <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:whitespace-nowrap md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                                <x-admin.edit-link :href="route('admin.attributes.edit', $attribute)" icon-only />
                                <form
                                    method="POST"
                                    action="{{ route('admin.attributes.destroy', $attribute) }}"
                                    class="inline"
                                    data-confirm="Xoá thuộc tính này?"
                                    data-confirm-tone="danger"
                                    data-confirm-ok="Xoá"
                                >
                                    @csrf
                                    @method ('DELETE')
                                    <x-admin.delete-button icon-only />
                                </form>
                            </div></td>
                        </tr>
                    @empty
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                            <td colspan="7" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-400">
                                Chưa có thuộc tính.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </x-admin.table>
        </div>

        @if ($attributes->hasPages())
            <x-admin.pagination :paginator="$attributes" />
        @endif
    </div>
@endsection
```

## File: resources/views/admin/brands/create.blade.php
```php
{{-- Mẫu giao diện tạo mới thương hiệu trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Thêm thương hiệu')
@section ('page_title', 'Thêm thương hiệu')

@section ('content')
<x-admin.form-page title="Thêm thương hiệu" :back-url="route('admin.brands.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form
            method="POST"
            action="{{ route('admin.brands.store') }}"
            enctype="multipart/form-data"
        >
            @csrf
            @include ('admin.brands._form')
        </form>
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/categories/create.blade.php
```php
{{-- Mẫu giao diện tạo mới danh mục trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Thêm danh mục')
@section ('page_title', 'Thêm danh mục')

@section ('content')
<x-admin.form-page title="Thêm danh mục" :back-url="route('admin.categories.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form
            method="POST"
            action="{{ route('admin.categories.store') }}"
            enctype="multipart/form-data"
        >
            @csrf
            @include ('admin.categories._form')
        </form>
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/coupons/_form.blade.php
```php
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
```

## File: resources/views/admin/coupons/usages.blade.php
```php
{{-- Lịch sử vẫn hiển thị nếu tài khoản hoặc đơn hàng liên kết không còn. --}}
@extends ('layouts.admin')

@section ('title', 'Lượt dùng mã ' . $coupon->code)
@section ('page_title', 'Lượt dùng mã ' . $coupon->code)

@section ('content')
    <div class="mb-3 sm:mb-6 flex gap-2 sm:gap-3 flex-col sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-bold text-base sm:text-xl">
                Lượt dùng mã
                <span
                    class="font-mono text-indigo-700"
                    >{{ $coupon->code }}</span
                >
            </h1>
            <p class="text-gray-500 text-xs sm:text-sm">
                {{ $coupon->name }} - tổng {{ $coupon->usages()->count() }} lượt
            </p>
        </div>
        <x-admin.edit-link :href="route('admin.coupons.edit', $coupon)" />
    </div>

    <div class="overflow-visible bg-transparent">
        @if ($usages->isEmpty())
            <div class="p-8 text-center text-gray-500">
                Chưa có lượt dùng nào.
            </div>
        @else
            <x-admin.table class="w-full text-xs sm:text-sm">
                <thead
                    class="hidden md:table-header-group bg-gray-50 text-left uppercase text-gray-500 text-xs sm:text-sm"
                >
                    <tr>
                        <th class="px-4 py-2 w-12">#</th>
                        <th class="px-4 py-2">Người dùng</th>
                        <th class="px-4 py-2 w-40">Mã đơn</th>
                        <th class="px-4 py-2 w-32 text-right">Tổng đơn</th>
                        <th class="px-4 py-2 w-32">Trạng thái</th>
                        <th class="px-4 py-2 w-40">Ngày dùng</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    @foreach ($usages as $u)
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-500"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">#</span>
                                {{ $u->id }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Người dùng</span>
                                <div class="font-medium">
                                    {{ $u->user?->full_name ?? 'Guest' }}
                                </div>
                                <div class="text-gray-500 text-xs sm:text-sm">
                                    {{ $u->user?->email ?? '-' }}
                                </div>
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Mã đơn</span>
                                @if ($u->order)
                                    <a
                                        href="{{ route('admin.orders.show', $u->order) }}"
                                        class="font-mono text-indigo-600 hover:underline"
                                    >
                                        {{ $u->order->order_number }}
                                    </a>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tổng đơn</span>
                                {{ $u->order ? number_format($u->order->total, 0, ',', '.') . 'đ' : '-' }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                                @if ($u->order)
                                    <span
                                        class="text-xs sm:text-sm"
                                        >{{ $u->order->status }}</span
                                    >
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td
                                class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600 md:whitespace-nowrap text-xs sm:text-sm"
                            ><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Ngày dùng</span>
                                {{ $u->used_at?->format('d/m/Y H:i') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-admin.table>
            <x-admin.pagination :paginator="$usages" bordered />
        @endif
    </div>
@endsection
```

## File: resources/views/admin/import_receipts/index.blade.php
```php
{{-- Mẫu giao diện danh sách phiếu nhập kho trong trang quản trị. --}}
@extends('layouts.admin')
@section ('page_title', 'Phiếu nhập kho')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách phiếu nhập kho" :count="$receipts->total()"
        :create-href="route('admin.import_receipts.create')" create-label="Thêm phiếu nhập" />

    <form method="GET" action="{{ route('admin.import_receipts.index') }}"
        class="flex flex-col items-stretch gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow md:flex-row md:items-end md:flex-wrap">
        <div class="w-full flex-1 md:min-w-[220px]">
            <x-admin.label for="receipt-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input id="receipt-search" name="q" value="{{ request('q') }}" placeholder="Mã phiếu / số hoá đơn"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
        </div>
        <div>
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Trạng thái</x-admin.label>
            <x-admin.select name="status" class="rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 w-full md:w-60 text-sm">
                <option value="">Tất cả</option>
                @foreach (\App\Models\ImportReceipt::STATUSES as $k => $label)
                <option value="{{ $k }}" @selected(request('status')===$k)>{{ $label }}</option>
                @endforeach
            </x-admin.select>
        </div>
        <div>
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Nhà cung cấp</x-admin.label>
            <x-admin.select name="supplier" class="rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 w-full md:w-60 text-sm">
                <option value="">Tất cả</option>
                @foreach ($suppliers as $s)
                <option value="{{ $s->id }}" @selected((string) request('supplier')===(string) $s->id)>
                    {{ $s->name }}
                </option>
                @endforeach
            </x-admin.select>
        </div>
        <button type="submit" class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
            Lọc
        </button>
        @if (request()->hasAny(['q', 'status', 'supplier']))
        <a href="{{ route('admin.import_receipts.index') }}"
            class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto">Xoá lọc</a>
        @endif
    </form>

    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Mã" :column="0" /></th>
                    <th class="px-4 py-3 text-left">NCC</th>
                    <th class="px-4 py-3 text-left">Kho</th>
                    <th class="px-4 py-3 text-right"><x-admin.sort-button label="Tổng" :column="3" /></th>
                    <th class="px-4 py-3 text-center"><x-admin.sort-button label="Trạng thái" :column="4" /></th>
                    <th class="px-4 py-3 text-center"><x-admin.sort-button label="Ngày tạo" :column="5" /></th>
                    <th class="px-4 py-3 text-right">Hành động</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                @forelse ($receipts as $r)
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Mã</span>
                        <div class="font-medium">{{ $r->code }}</div>
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">NCC</span>
                        {{ $r->supplier?->name ?? '-' }}
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Kho</span>
                        {{ $r->warehouse?->name ?? '-' }}
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tổng</span>
                        <div class="font-semibold">{{ vnd($r->total) }}</div>
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        @php
                        $map = ['completed' => 'bg-neutral-800 text-white', 'cancelled' => 'bg-red-600 text-white'];
                        @endphp
                        <span
                            class="px-2 py-0.5 rounded-lg sm:rounded-xl {{ $map[$r->status] ?? 'bg-gray-200 text-gray-700' }} text-xs sm:text-sm">{{ \App\Models\ImportReceipt::STATUSES[$r->status] }}</span>
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Ngày tạo</span>
                        {{ $r->created_at?->format('d/m/Y H:i') }}
                    </td>
                    <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                        @if ($r->isDraft())
                        <x-admin.edit-link :href="route('admin.import_receipts.edit', $r)" icon-only />
                        @endif
                        <x-admin.action-button :href="route('admin.import_receipts.show', $r)" label="Xem"
                            icon="view" icon-only />
                    </div></td>
                </tr>
                @empty
                <x-admin.table-empty-row colspan="7" message="Không có phiếu nhập kho." />
                @endforelse
            </tbody>
        </x-admin.table>
    </div>

    @if ($receipts->hasPages())
    <x-admin.pagination :paginator="$receipts" />
    @endif
</div>
@endsection
```

## File: resources/views/admin/orders/index.blade.php
```php
{{-- Mẫu giao diện danh sách đơn hàng trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Đơn hàng')
@section ('title', 'Đơn hàng')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách đơn hàng" :count="$orders->total()" />

    {{-- ==================== FILTER ==================== --}}
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow">
        <form method="GET" action="{{ route('admin.orders.index') }}"
            class="grid grid-cols-1 gap-2 sm:grid-cols-3 sm:gap-3 2xl:grid-cols-6">
            <div>
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Trạng thái đơn
                </x-admin.label>
                <x-admin.select name="status" class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm">
                    <option value="">Tất cả</option>
                    @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected (($filters['status'] ?? '' )===$key)>
                        {{ $label }}
                    </option>
                    @endforeach
                </x-admin.select>
            </div>

            <div>
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Thanh toán
                </x-admin.label>
                <x-admin.select name="payment_status"
                    class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm">
                    <option value="">Tất cả</option>
                    @foreach ($paymentStatuses as $key => $label)
                    <option value="{{ $key }}" @selected (($filters['payment_status'] ?? '' )===$key)>
                        {{ $label }}
                    </option>
                    @endforeach
                </x-admin.select>
            </div>

            <div class="min-w-0">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
                <x-admin.input type="text" name="search" value="{{ $filters['search'] ?? '' }}"
                    placeholder="Mã đơn / SĐT / Tên / Email"
                    class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm" />
            </div>

            <div class="min-w-0">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Từ ngày</x-admin.label>
                <x-admin.input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}"
                    class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm" />
            </div>

            <div class="min-w-0">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Đến ngày</x-admin.label>
                <x-admin.input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}"
                    class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm" />
            </div>

            <div class="flex items-end">
                <button type="submit"
                    class="w-full px-3 py-1.5 rounded-lg sm:rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 sm:w-auto">
                    Lọc
                </button>
            </div>
        </form>

        @if (array_filter($filters ?? []))
        <div class="mt-2 text-xs sm:text-sm">
            <a href="{{ route('admin.orders.index') }}"
                class="inline-flex items-center gap-1 text-indigo-600 hover:underline">
                <x-icon name="x-mark" /> Xoá bộ lọc
            </a>
        </div>
        @endif
    </div>

    {{-- ==================== TABLE ==================== --}}
    <div class="overflow-visible bg-transparent">
        <div class="overflow-visible bg-transparent">
            <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 text-left">
                            <x-admin.sort-button label="Mã đơn" :column="0" />
                        </th>
                        <th class="px-4 py-3 text-left">
                            <x-admin.sort-button label="Khách hàng" :column="1" />
                        </th>
                        <th class="px-4 py-3 text-right">
                            <x-admin.sort-button label="Tổng tiền" :column="2" />
                        </th>
                        <th class="px-4 py-3 text-center">
                            <x-admin.sort-button label="Trạng thái" :column="3" />
                        </th>
                        <th class="px-4 py-3 text-center">
                            <x-admin.sort-button label="Thanh toán" :column="4" />
                        </th>
                        <th class="px-4 py-3 text-center">
                            <x-admin.sort-button label="Ngày tạo" :column="5" />
                        </th>
                        <th class="px-4 py-3 text-right">Hành động</th>
                    </tr>
                </thead>
                <tbody class="admin-mobile-list block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    @forelse ($orders as $o)
                    @php
                    $statusColors = [
                    'pending' => 'bg-yellow-300 text-ink',
                    'confirmed' => 'bg-orange-100 text-orange-800',
                    'shipping' => 'bg-orange-400 text-ink',
                    'completed' => 'bg-neutral-800 text-white',
                    'cancelled' => 'bg-red-600 text-white',
                    ];
                    $payColors = [
                    'unpaid' => 'bg-white text-gray-600 ring-1 ring-inset ring-gray-300',
                    'paid' => 'bg-white text-indigo-700 ring-1 ring-inset ring-indigo-600',
                    'refunded' => 'bg-yellow-50 text-ink ring-1 ring-inset ring-yellow-500',
                    ];
                    @endphp
                    <tr
                        class="admin-order-mobile-row grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td class="hidden md:table-cell md:min-w-0 px-4 py-3 font-mono font-medium text-indigo-700">
                            {{ $o->order_number }}
                        </td>
                        <td data-sort-value="{{ $o->recipient_name }}" class="hidden md:table-cell px-4 py-3">
                            <div class="font-medium">
                                {{ $o->recipient_name }}
                            </div>
                            <div class="text-gray-500 text-xs sm:text-sm">
                                {{ $o->recipient_phone }}
                            </div>
                            @if ($o->user)
                            <div class="text-gray-400 text-xs sm:text-sm">
                                TK: {{ $o->user->email }}
                            </div>
                            @else
                            <div class="text-gray-400 text-xs sm:text-sm">
                                Khách vãng lai
                            </div>
                            @endif
                        </td>
                        <td data-sort-value="{{ $o->total }}"
                            class="hidden md:table-cell px-4 py-3 text-right font-medium">
                            {{ number_format($o->total, 0, ',', '.') }} ₫
                        </td>
                        <td data-sort-value="{{ $o->status }}" class="hidden md:table-cell px-4 py-3 text-center">
                            <span
                                class="inline-block w-32 px-2 py-0.5 text-center rounded-lg sm:rounded-xl {{ $statusColors[$o->status] ?? 'bg-gray-100 text-gray-700' }} text-xs sm:text-sm">
                                {{ $statuses[$o->status] ?? $o->status }}
                            </span>
                        </td>
                        <td data-sort-value="{{ $o->payment_status }}"
                            class="hidden md:table-cell px-4 py-3 text-center">
                            <span
                                class="inline-block w-32 px-2 py-0.5 text-center rounded-lg sm:rounded-xl {{ $payColors[$o->payment_status] ?? 'bg-gray-100 text-gray-700' }} text-xs sm:text-sm">
                                {{ $paymentStatuses[$o->payment_status] ?? $o->payment_status }}
                            </span>
                            <div class="text-gray-500 mt-1 uppercase text-xs sm:text-sm">
                                {{ $o->payment_method }}
                            </div>
                        </td>
                        <td data-sort-value="{{ $o->created_at?->format('Y-m-d H:i:s') }}"
                            class="hidden md:table-cell px-4 py-3 text-center text-gray-500 text-xs sm:text-sm">
                            {{ $o->created_at->format('d/m/Y H:i') }}
                        </td>
                        <td class="hidden md:table-cell px-4 py-3 text-right whitespace-nowrap">
                            <div class="flex justify-end gap-1">
                                <x-admin.action-button :href="route('admin.orders.show', $o)" label="Xem" icon="view"
                                    icon-only />
                            </div>
                        </td>
                        <td class="admin-order-mobile-cell hidden md:hidden" colspan="7">
                            <div class="rounded-xl border border-gray-200 bg-white p-3 shadow-sm">
                                <div class="grid grid-cols-3 gap-2">
                                    <div class="min-w-0">
                                        <!-- <div class="text-[10px] font-medium text-gray-500">Mã đơn</div> -->
                                        <a href="{{ route('admin.orders.show', $o) }}"
                                            class="mt-1 block truncate font-mono text-sm font-bold text-indigo-700"
                                            title="{{ $o->order_number }}">
                                            {{ $o->order_number }}
                                        </a>
                                    </div>
                                    <div
                                        class="min-w-0 border-l border-gray-100 pl-2 justify-center flex flex-col items-center">
                                        <!-- <div class="text-[10px] font-medium text-gray-500 text-center">Trạng thái</div> -->
                                        <span
                                            class=" mt-1 inline-flex max-w-full truncate rounded-full px-1.5 py-0.5 text-[11px] font-semibold text-center {{ $statusColors[$o->status] ?? 'bg-gray-100 text-gray-700' }}"
                                            title="{{ $statuses[$o->status] ?? $o->status }}">
                                            {{ $statuses[$o->status] ?? $o->status }}
                                        </span>
                                    </div>
                                    <div
                                        class="min-w-0 border-l border-gray-100 pl-2 justify-center flex flex-col items-center">
                                        <!-- <div class="text-[10px] font-medium text-gray-500 text-center">Thanh toán</div> -->
                                        <span
                                            class="justify-center mt-1 inline-flex max-w-full truncate rounded-full px-1.5 py-0.5 text-[11px] font-semibold text-center {{ $payColors[$o->payment_status] ?? 'bg-gray-100 text-gray-700' }}"
                                            title="{{ $paymentStatuses[$o->payment_status] ?? $o->payment_status }}">
                                            {{ $paymentStatuses[$o->payment_status] ?? $o->payment_status }}
                                        </span>
                                    </div>
                                </div>

                                <div class="mt-3 grid grid-cols-3 gap-2 border-t border-gray-100 pt-3">
                                    <div class="min-w-0">
                                        <div class="text-[10px] font-medium text-gray-500">Khách hàng</div>
                                        <div class="mt-1 truncate text-xs font-medium text-gray-900"
                                            title="{{ $o->recipient_name }}">
                                            {{ $o->recipient_name }}
                                        </div>
                                    </div>
                                    <div class="min-w-0 border-l border-gray-100 pl-2">
                                        <div class="text-[10px] font-medium text-gray-500">Số điện thoại</div>
                                        <div class="mt-1 truncate text-xs text-gray-700"
                                            title="{{ $o->recipient_phone }}">
                                            {{ $o->recipient_phone }}
                                        </div>
                                    </div>
                                    <div class="min-w-0 border-l border-gray-100 pl-2">
                                        <div class="text-[10px] font-medium text-gray-500">Ngày tạo</div>
                                        <div class="mt-1 text-xs text-gray-700">
                                            {{ $o->created_at->format('d/m/Y') }}
                                            <span class="block">{{ $o->created_at->format('H:i') }}</span>
                                        </div>
                                    </div>
                                </div>

                                <div
                                    class="mt-3 flex min-h-10 items-center justify-between gap-3 border-t border-gray-100 pt-3">
                                    <div class="min-w-0">
                                        <div class="text-[10px] font-medium text-gray-500">Tổng tiền</div>
                                        <div class="mt-0.5 text-base font-bold text-gray-900">
                                            {{ number_format($o->total, 0, ',', '.') }} ₫
                                        </div>
                                    </div>
                                    <x-admin.action-button :href="route('admin.orders.show', $o)" label="Xem"
                                        icon="view" />
                                </div>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <x-admin.table-empty-row colspan="7" message="Chưa có đơn hàng nào." />
                    @endforelse
                </tbody>
            </x-admin.table>
        </div>
    </div>

    @if ($orders->hasPages())
    <x-admin.pagination :paginator="$orders" />
    @endif
</div>
@endsection
```

## File: resources/views/admin/pages/create.blade.php
```php
{{-- Mẫu giao diện tạo mới trang tĩnh trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Thêm trang')
@section ('page_title', 'Thêm trang tĩnh')

@section ('content')
<x-admin.form-page title="Thêm trang tĩnh" :back-url="route('admin.pages.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        @include ('admin.pages._form')
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/post_categories/create.blade.php
```php
{{-- Mẫu giao diện tạo mới danh mục bài viết trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Thêm danh mục blog')
@section ('page_title', 'Thêm danh mục blog')

@section ('content')
<x-admin.form-page title="Thêm danh mục blog" :back-url="route('admin.post_categories.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        @include ('admin.post_categories._form')
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/post_categories/index.blade.php
```php
{{-- Mẫu giao diện danh sách danh mục bài viết trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Danh mục blog')
@section ('page_title', 'Quản lý danh mục blog')

@section ('content')
    <div class="space-y-3 sm:space-y-6">
        <x-admin.list-page-header title="Danh sách danh mục blog" :count="$categories->total()"
            :create-href="route('admin.post_categories.create')" create-label="Thêm danh mục blog" />

        <form
            method="GET"
            class="bg-white rounded-lg sm:rounded-xl shadow p-3 sm:p-4 flex items-end gap-2 sm:gap-3 flex-col md:flex-row md:flex-wrap"
        >
            <div class="flex-1 md:min-w-[220px] w-full">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm"
                    >Tìm kiếm</x-admin.label>
                <x-admin.input
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Tên hoặc slug..."
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                />
            </div>
            <div>
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm"
                    >Trạng thái</x-admin.label>
                <x-admin.select
                    name="status"
                    class="rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                >
                    <option value="">Tất cả</option>
                    <option
                        value="active"
                        {{ request('status') === 'active' ? 'selected' : '' }}
                    >
                        Đang hiển thị
                    </option>
                    <option
                        value="inactive"
                        {{ request('status') === 'inactive' ? 'selected' : '' }}
                    >
                        Đang ẩn
                    </option>
                </x-admin.select>
            </div>
            <button
                type="submit"
                class="px-4 py-2 rounded-lg sm:rounded-xl bg-gray-800 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto"
            >
                Lọc
            </button>
            @if (request()->hasAny(['q', 'status']))
                <a
                    href="{{ route('admin.post_categories.index') }}"
                    class="px-4 py-2 rounded-lg sm:rounded-xl border border-gray-300 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto"
                >
                    Xoá lọc
                </a>
            @endif
        </form>

        <div class="overflow-visible bg-transparent">
            <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-gray-600 uppercase text-xs sm:text-sm">
                    <tr>
                        <th class="px-4 py-3 text-left">ID</th>
                        <th class="px-4 py-3 text-left"><x-admin.sort-button label="Tên" :column="1" /></th>
                        <th class="px-4 py-3 text-left">Slug</th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Số bài" :column="3" /></th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Thứ tự" :column="4" /></th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Trạng thái" :column="5" /></th>
                        <th class="px-4 py-3 text-right">Hành động</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 divide-gray-100 md:table-row-group">
                    @forelse ($categories as $category)
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 hover:bg-gray-50">
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">ID</span>
                                #{{ $category->id }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium text-gray-800"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên</span>
                                {{ $category->name }}
                            </td>
                            <td
                                class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-600 text-xs sm:text-sm"
                            ><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Slug</span>
                                {{ $category->slug }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-700"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Số bài</span>
                                {{ $category->posts_count }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-700"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thứ tự</span>
                                {{ $category->sort_order }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                                @if ($category->is_active)
                                    <x-admin.badge class="bg-orange-100 text-orange-800">Hiển thị</x-admin.badge>
                                @else
                                    <x-admin.badge class="bg-gray-200 text-gray-600">Đang ẩn</x-admin.badge>
                                @endif
                            </td>
                            <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                                <div class="inline-flex items-center gap-2">
                                    <x-admin.edit-link :href="route('admin.post_categories.edit', $category)" icon-only />
                                    <form
                                        method="POST"
                                        action="{{ route('admin.post_categories.destroy', $category) }}"
                                        data-confirm="Xoá danh mục &quot;{{ $category->name }}&quot;? Các bài viết sẽ chuyển sang &quot;Chưa phân loại&quot;."
                                        data-confirm-tone="danger"
                                        data-confirm-ok="Xoá"
                                        class="inline"
                                    >
                                        @csrf
                                        @method ('DELETE')
                                        <x-admin.delete-button icon-only />
                                    </form>
                                </div>
                            </div></td>
                        </tr>
                    @empty
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                            <td
                                colspan="7"
                                class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-500 text-xs sm:text-sm"
                            >
                                Chưa có danh mục nào.
                                <div class="mt-2">
                                    <x-admin.create-button :href="route('admin.post_categories.create')"
                                        label="Thêm danh mục đầu tiên" />
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </x-admin.table>
        </div>

        @if ($categories->hasPages())
            <x-admin.pagination :paginator="$categories" />
        @endif
    </div>
@endsection
```

## File: resources/views/admin/posts/_form.blade.php
```php
{{-- Mẫu giao diện form bài viết trong trang quản trị. --}}
@php
    $isEdit = isset($post) && $post->exists;
    $action = $isEdit ? route('admin.posts.update', $post) : route('admin.posts.store');
    $method = $isEdit ? 'PUT' : 'POST';
@endphp

<form
    method="POST"
    action="{{ $action }}"
    enctype="multipart/form-data"
    class="space-y-5"
>
    @csrf
    @method ($method)

    {{-- Title --}}
    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm">
            Tiêu đề <span class="text-red-500">*</span>
        </x-admin.label>
        <x-admin.input
            type="text"
            name="title"
            value="{{ old('title', $post->title ?? '') }}"
            class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            placeholder="VD: Top 5 smartphone đáng mua nhất 2026"
        />
        @error ('title')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Slug --}}
    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm">
            Slug (URL)
            <span class="text-gray-400 font-normal text-xs sm:text-sm"
                >- để trống sẽ tự sinh từ tiêu đề</span
            >
        </x-admin.label>
        <div class="flex items-center gap-2">
            <span class="text-gray-500 text-xs sm:text-sm">/blog/</span>
            <x-admin.input
                type="text"
                name="slug"
                value="{{ old('slug', $post->slug ?? '') }}"
                class="flex-1 rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 font-mono text-sm"
                placeholder="top-5-smartphone-2026"
            />
        </div>
        @error ('slug')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Row: category + status --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
                >Danh mục</x-admin.label>
            <x-admin.select
                name="post_category_id"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            >
                <option value="">- Chưa phân loại -</option>
                @foreach ($categories as $cat)
                    <option
                        value="{{ $cat->id }}"
                        {{ (int) old('post_category_id', $post->post_category_id ?? 0) === $cat->id ? 'selected' : '' }}
                    >
                        {{ $cat->name }}
                    </option>
                @endforeach
            </x-admin.select>
            @error ('post_category_id')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div>
            <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
                >Trạng thái</x-admin.label>
            <x-admin.select
                name="status"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            >
                @foreach (\App\Models\Post::STATUSES as $value => $label)
                    <option
                        value="{{ $value }}"
                        {{ old('status', $post->status ?? 'draft') === $value ? 'selected' : '' }}
                    >
                        {{ $label }}
                    </option>
                @endforeach
            </x-admin.select>
            @error ('status')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    {{-- published_at --}}
    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm">
            Ngày đăng
            <span class="text-gray-400 font-normal text-xs sm:text-sm"
                >- để trống sẽ tự lấy thời điểm hiện tại khi đăng</span
            >
        </x-admin.label>
        <x-admin.input
            type="datetime-local"
            name="published_at"
            value="{{ old('published_at', $post->published_at?->format('Y-m-d\TH:i') ?? '') }}"
            class="rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
        />
        @error ('published_at')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Excerpt --}}
    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
            >Tóm tắt</x-admin.label>
        <textarea
            name="excerpt"
            rows="2"
            class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            placeholder="Tối đa 500 ký tự"
            >{{ old('excerpt', $post->excerpt ?? '') }}</textarea
        >
        @error ('excerpt')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Body --}}
    <div>
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm">
            Nội dung (HTML) <span class="text-red-500">*</span>
        </x-admin.label>
        <p class="text-gray-500 mb-2 text-xs sm:text-sm">Được phép dùng HTML cơ bản: <code class="bg-gray-100 px-1 rounded-lg sm:rounded-xl">&lt;h2&gt;</code>, <code class="bg-gray-100 px-1 rounded-lg sm:rounded-xl">&lt;p&gt;</code>, <code class="bg-gray-100 px-1 rounded-lg sm:rounded-xl">&lt;ul&gt;&lt;li&gt;</code>, <code class="bg-gray-100 px-1 rounded-lg sm:rounded-xl">&lt;strong&gt;</code>, <code class="bg-gray-100 px-1 rounded-lg sm:rounded-xl">&lt;a href="..."&gt;</code>.</p>
        <textarea
            name="body"
            rows="14"
            class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 font-mono text-sm"
            placeholder="<p>Nội dung bài viết...</p>"
            >{{ old('body', $post->body ?? '') }}</textarea
        >
        @error ('body')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    {{-- Thumbnail --}}
    <div class="border-t pt-4">
        <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
            >Thumbnail</x-admin.label>
        <p class="text-gray-500 mb-2 text-xs sm:text-sm">Upload file ảnh <strong>HOẶC</strong> dán URL external. Nếu cả 2 trống và đang edit thì giữ ảnh cũ.</p>

        @if ($isEdit && $post->thumbnail)
            <div class="mb-3 p-2 bg-gray-50 rounded-lg sm:rounded-xl inline-block">
                <img
                    src="{{ $post->thumbnail_url }}"
                    alt="thumbnail"
                    class="h-20 w-20 object-cover rounded-lg sm:h-32 sm:w-32 sm:rounded-xl border"
                />
                <p class="text-gray-500 mt-1 font-mono break-all text-xs sm:text-sm">
                    Hiện tại: {{ $post->thumbnail }}
                </p>
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
            <div>
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm"
                    >Upload file (max 2MB)</x-admin.label>
                <x-admin.input
                    type="file"
                    name="thumbnail_file"
                    accept="image/*"
                    data-image-preview-target="#post-thumbnail-file-preview"
                    class="w-full text-sm"
                />
                <div id="post-thumbnail-file-preview" class="mt-2 flex flex-wrap gap-2 hidden"
                    aria-live="polite"></div>
                @error ('thumbnail_file')
                    <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>
            <div>
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm"
                    >Hoặc URL external</x-admin.label>
                <x-admin.input
                    type="text"
                    name="thumbnail_url"
                    id="post-thumbnail-url-input"
                    value="{{ old('thumbnail_url') }}"
                    data-image-preview-url-target="#post-thumbnail-url-preview-image"
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 font-mono text-sm"
                    placeholder="https://picsum.photos/..."
                />
                <div data-image-preview-container @class (['mt-2 hidden' => ! old('thumbnail_url')])>
                    <div class="flex items-start gap-2">
                        <img id="post-thumbnail-url-preview-image" @if (old('thumbnail_url')) src="{{ old('thumbnail_url') }}" @endif
                            alt="Xem trước ảnh thumbnail" class="h-20 w-20 rounded-lg border object-cover" />
                        <button type="button" data-image-preview-url-clear="#post-thumbnail-url-input"
                            class="rounded-lg bg-red-600 px-2 py-1 text-xs font-medium text-white hover:bg-red-700">
                            Gỡ ảnh
                        </button>
                    </div>
                </div>
                @error ('thumbnail_url')
                    <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>
        </div>
    </div>

    {{-- Meta --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4 border-t pt-4">
        <div>
            <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
                >Meta title (SEO)</x-admin.label>
            <x-admin.input
                type="text"
                name="meta_title"
                value="{{ old('meta_title', $post->meta_title ?? '') }}"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
            />
            @error ('meta_title')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div>
            <x-admin.label class="block font-medium text-gray-700 mb-1 text-xs sm:text-sm"
                >Meta description (SEO)</x-admin.label>
            <x-admin.input
                type="text"
                name="meta_description"
                value="{{ old('meta_description', $post->meta_description ?? '') }}"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                placeholder="Tối đa 500 ký tự"
            />
            @error ('meta_description')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    {{-- Actions --}}
    <div class="pt-3 border-t flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
        <button
            type="submit"
            class="px-4 py-2 rounded-lg sm:rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto"
        >
            {{ $isEdit ? 'Cập nhật' : 'Thêm bài viết' }}
        </button>
        <a
            href="{{ route('admin.posts.index') }}"
            class="px-4 py-2 rounded-lg sm:rounded-xl border border-gray-300 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto"
        >
            Huỷ
        </a>
    </div>
</form>
```

## File: resources/views/admin/posts/create.blade.php
```php
{{-- Mẫu giao diện tạo mới bài viết trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Thêm bài viết')
@section ('page_title', 'Thêm bài viết')

@section ('content')
<x-admin.form-page title="Thêm bài viết" :back-url="route('admin.posts.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        @include ('admin.posts._form')
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/products/create.blade.php
```php
{{-- Mẫu giao diện tạo mới sản phẩm trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Thêm sản phẩm')
@section ('page_title', 'Thêm sản phẩm')

@section ('content')
<x-admin.form-page title="Thêm sản phẩm" :back-url="route('admin.products.index')" wide>
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
            @csrf
            @include ('admin.products._form')
        </form>
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/suppliers/index.blade.php
```php
{{-- Mẫu giao diện danh sách nhà cung cấp trong trang quản trị. --}}
@extends('layouts.admin')
@section ('page_title', 'Nhà cung cấp')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách nhà cung cấp" :count="$suppliers->total()"
        :create-href="route('admin.suppliers.create')" create-label="Thêm nhà cung cấp" />

    <form method="GET" action="{{ route('admin.suppliers.index') }}"
        class="flex flex-col items-stretch gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow md:flex-row md:items-end md:flex-wrap">
        <div class="w-full flex-1 md:min-w-[220px]">
            <x-admin.label for="supplier-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input id="supplier-search" name="q" value="{{ request('q') }}" placeholder="Tên, MST, SĐT hoặc email"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
        </div>
        <div>
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Trạng thái</x-admin.label>
            <x-admin.select name="status" class="rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 w-full md:w-60 text-sm">
                <option value="">Tất cả</option>
                <option value="active" @selected(request('status')==='active' )>Đang hoạt động</option>
                <option value="inactive" @selected(request('status')==='inactive' )>Ngừng hoạt động</option>
            </x-admin.select>
        </div>
        <button type="submit" class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
            Lọc
        </button>
        @if (request()->hasAny(['q', 'status']))
        <a href="{{ route('admin.suppliers.index') }}"
            class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto">Xoá lọc</a>
        @endif
    </form>

    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Tên nhà cung cấp" :column="0" /></th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="MST" :column="1" /></th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Liên hệ" :column="2" /></th>
                    <th class="px-4 py-3 text-left">Địa chỉ</th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Trạng thái" :column="4" /></th>
                    <th class="px-4 py-3 text-right">Hành động</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                @forelse ($suppliers as $supplier)
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên nhà cung cấp</span>
                        <div class="font-medium">{{ $supplier->name }}</div>
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">MST</span>
                        <div class="text-gray-500 text-xs sm:text-sm">{{ $supplier->tax_code ?: '-' }}</div>
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Liên hệ</span>
                        @if ($supplier->phone)
                        <div>{{ $supplier->phone }}</div>
                        @endif
                        @if ($supplier->email)
                        <div class="text-gray-500 text-xs sm:text-sm">{{ $supplier->email }}</div>
                        @endif
                        @if (! $supplier->phone && ! $supplier->email)
                        <span class="text-gray-400">-</span>
                        @endif
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Địa chỉ</span>
                        {{ $supplier->address ?: '-' }}
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        @if ($supplier->is_active)
                        <x-admin.badge class="bg-orange-100 text-orange-800">Hoạt động</x-admin.badge>
                        @else
                        <x-admin.badge class="bg-gray-200 text-gray-700">Ngừng hoạt động</x-admin.badge>
                        @endif
                    </td>
                    <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                        <x-admin.edit-link :href="route('admin.suppliers.edit', $supplier)" icon-only />
                        <form method="POST" action="{{ route('admin.suppliers.destroy', $supplier) }}" class="inline"
                            data-confirm="Bạn có chắc muốn xoá nhà cung cấp này?" data-confirm-tone="danger" data-confirm-ok="Xoá">
                            @csrf
                            @method ('DELETE')
                            <x-admin.delete-button icon-only />
                        </form>
                    </div></td>
                </tr>
                @empty
                <x-admin.table-empty-row colspan="6" message="Chưa có nhà cung cấp nào." />
                @endforelse
            </tbody>
        </x-admin.table>
    </div>

    @if ($suppliers->hasPages())
    <x-admin.pagination :paginator="$suppliers" />
    @endif
</div>
@endsection
```

## File: resources/views/admin/warehouses/create.blade.php
```php
{{-- Mẫu giao diện tạo mới kho hàng trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Thêm kho')
@section ('page_title', 'Thêm kho')

@section ('content')
<x-admin.form-page title="Thêm kho" :back-url="route('admin.warehouses.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form method="POST" action="{{ route('admin.warehouses.store') }}">
            @csrf
            @include ('admin.warehouses._form')
        </form>
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/banners/index.blade.php
```php
{{-- Mẫu giao diện danh sách banner trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Banner')
@section ('page_title', 'Quản lý Banner')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách banner" :count="$banners->total()"
        :create-href="route('admin.banners.create')" create-label="Thêm banner" />

    <form method="GET" action="{{ route('admin.banners.index') }}"
        class="flex items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow flex-col md:flex-row md:flex-wrap">
        @if ($position)
        <x-admin.input type="hidden" name="position" value="{{ $position }}" />
        @endif
        <div class="md:min-w-[220px] w-full flex-1">
            <x-admin.label for="banner-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input id="banner-search" type="text" name="q" value="{{ $keyword }}" placeholder="Tiêu đề hoặc liên kết..."
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
        </div>
        <button type="submit" class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
            Tìm
        </button>
        @if ($keyword !== '')
        <a href="{{ route('admin.banners.index', $position ? ['position' => $position] : []) }}"
            class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm">
            Xoá lọc
        </a>
        @endif
    </form>

    {{-- Filter tabs --}}
    <div class="flex flex-wrap items-center gap-2 text-xs sm:text-sm">
        <a href="{{ route('admin.banners.index', array_filter(['q' => $keyword ?: null])) }}"
            class="px-3 py-1.5 rounded-full border {{ !$position ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
            Tất cả
            <span class="ml-1 opacity-75 text-xs sm:text-sm">({{ $counts['all'] }})</span>
        </a>
        @foreach (\App\Models\Banner::POSITIONS as $key => $label)
        @php $active = $position === $key; @endphp
        <a href="{{ route('admin.banners.index', array_filter(['position' => $key, 'q' => $keyword])) }}"
            class="px-3 py-1.5 rounded-full border {{ $active ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}">
            {{ $label }}
        </a>
        @endforeach
    </div>

    <div class="text-gray-500 text-xs sm:text-sm">
        Hiển thị:
        <span class="font-semibold text-green-700">{{ $counts['active'] }}</span>
        · Ẩn:
        <span class="font-semibold text-gray-700">{{ $counts['inactive'] }}</span>
    </div>

    {{-- Table --}}
    <div class="overflow-visible bg-transparent">
        @if ($banners->isEmpty())
        <div class="p-8 text-center text-gray-500">
            Không có banner nào.
        </div>
        @else
        <div class="overflow-visible bg-transparent">
            <x-admin.table class="w-full text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-left uppercase text-gray-500 text-xs sm:text-sm">
                    <tr>
                        <th class="px-3 py-2 w-16">#</th>
                        <th class="px-3 py-2 w-44">Ảnh</th>
                        <th class="px-3 py-2 w-64"><x-admin.sort-button label="Tiêu đề / Link" :column="2" /></th>
                        <th class="px-3 py-2 w-32 text-center"><x-admin.sort-button label="Vị trí" :column="3" /></th>
                        <th class="px-3 py-2 w-12 text-center"><x-admin.sort-button label="Sort" :column="4" /></th>
                        <th class="px-3 py-2 w-24 text-center">
                            Hiển thị
                        </th>
                        <th class="px-3 py-2 w-40">Hành động</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    @foreach ($banners as $b)
                    <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-500"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">#</span>
                            {{ $b->id }}
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Ảnh</span>
                            <img src="{{ $b->image_url }}" alt="{{ $b->title }}"
                                class="w-32 h-12 object-cover rounded-lg sm:rounded-xl border" />
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tiêu đề / Link</span>
                            <div class="font-medium text-gray-900">
                                {{ $b->title ?: '(không tiêu đề)' }}
                            </div>
                            @if ($b->link)
                            <div class="text-gray-500 mt-1 text-xs sm:text-sm">
                                <span class="text-gray-400">Link:</span>
                                <code>{{ $b->link }}</code>
                            </div>
                            @endif
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Vị trí</span>
                            <x-admin.badge class="bg-indigo-50 text-indigo-700">
                                {{ $b->position_label }}
                            </x-admin.badge>
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-700"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sort</span>
                            {{ $b->sort_order }}
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hiển thị</span>
                            @if ($b->is_active)
                            <x-admin.badge
                                class="bg-orange-100 text-orange-800">Hiện</x-admin.badge>
                            @else
                            <x-admin.badge class="bg-gray-100 text-gray-700">Ẩn</x-admin.badge>
                            @endif
                        </td>
                        <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                            <div class="flex items-center gap-2">
                                <x-admin.edit-link :href="route('admin.banners.edit', $b)" icon-only />
                                <form method="POST" action="{{ route('admin.banners.destroy', $b) }}"
                                    data-confirm="Xoá banner #{{ $b->id }}?" data-confirm-tone="danger" data-confirm-ok="Xoá">
                                    @csrf
                                    @method ('DELETE')
                                    <x-admin.delete-button icon-only />
                                </form>
                            </div>
                        </div></td>
                    </tr>
                    @endforeach
                </tbody>
            </x-admin.table>
        </div>
        <x-admin.pagination :paginator="$banners" bordered />
        @endif
    </div>
</div>
@endsection
```

## File: resources/views/admin/brands/index.blade.php
```php
{{-- Mẫu giao diện danh sách thương hiệu trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Thương hiệu')

@section ('content')
    <div class="space-y-3 sm:space-y-6">
        <x-admin.list-page-header title="Danh sách thương hiệu" :count="$brands->total()"
            :create-href="route('admin.brands.create')" create-label="Thêm thương hiệu" />

        <form
            method="GET"
            action="{{ route('admin.brands.index') }}"
            class="flex items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow flex-col md:flex-row md:flex-wrap"
        >
            <div class="md:min-w-[220px] w-full flex-1">
                <x-admin.label
                    for="brand-search"
                    class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm"
                    >Tìm kiếm</x-admin.label>
                <x-admin.input
                    id="brand-search"
                    type="text"
                    name="q"
                    value="{{ $keyword }}"
                    placeholder="Tên hoặc slug..."
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                />
            </div>
            <button
                type="submit"
                class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto"
            >
                Tìm
            </button>
            @if ($keyword !== '')
                <a
                    href="{{ route('admin.brands.index') }}"
                    class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto"
                >
                    Xoá lọc
                </a>
            @endif
        </form>

        <div class="overflow-visible bg-transparent">
            <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Logo</th>
                        <th class="px-4 py-3 text-left"><x-admin.sort-button label="Tên" :column="1" /></th>
                        <th class="px-4 py-3 text-left">Slug</th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Sản phẩm" :column="3" /></th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Trạng thái" :column="4" /></th>
                        <th class="px-4 py-3 text-right">Hành động</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    @forelse ($brands as $b)
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Logo</span>
                                @if ($b->logo_url)
                                    @if ($b->logo_url_full)
                                        <img
                                            src="{{ $b->logo_url_full }}"
                                            class="h-10 rounded-lg sm:rounded-xl object-contain"
                                        />
                                    @else
                                        <span class="text-gray-400 text-xs sm:text-sm"
                                            >-</span
                                        >
                                    @endif
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên</span>
                                {{ $b->name }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Slug</span>
                                {{ $b->slug }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm</span>
                                {{ $b->products_count }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                                <span
                                    class="px-2 py-0.5 rounded-lg sm:rounded-xl {{ $b->is_active ? 'bg-orange-100 text-orange-800' : 'bg-gray-200 text-gray-600' }} text-xs sm:text-sm"
                                >
                                    {{ $b->is_active ? 'Hoạt động' : 'Ẩn' }}
                                </span>
                            </td>
                            <td
                                class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"
                            ><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                                <x-admin.edit-link :href="route('admin.brands.edit', $b)" icon-only />
                                <form
                                    method="POST"
                                    action="{{ route('admin.brands.destroy', $b) }}"
                                    class="inline"
                                    data-confirm="Xoá thương hiệu này?"
                                    data-confirm-tone="danger"
                                    data-confirm-ok="Xoá"
                                >
                                    @csrf
                                    @method ('DELETE')
                                    <x-admin.delete-button icon-only />
                                </form>
                            </div></td>
                        </tr>
                    @empty
                        <x-admin.table-empty-row colspan="6" message="Chưa có thương hiệu." />
                    @endforelse
                </tbody>
            </x-admin.table>
        </div>

        @if ($brands->hasPages())
            <x-admin.pagination :paginator="$brands" />
        @endif
    </div>
@endsection
```

## File: resources/views/admin/categories/_form.blade.php
```php
{{-- Mẫu giao diện form danh mục trong trang quản trị. --}}
<div class="space-y-5">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium mb-1">Tên danh mục <span class="text-red-500">*</span></x-admin.label>
            <x-admin.input type="text" name="name" value="{{ old('name', $category->name) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                required />
            @error ('name')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div>
            <x-admin.label class="block font-medium mb-1">Slug
                <span class="text-gray-500 text-xs sm:text-sm">(để trống tự sinh)</span></x-admin.label>
            <x-admin.input type="text" name="slug" value="{{ old('slug', $category->slug) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
            @error ('slug')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium mb-1">Danh mục cha</x-admin.label>
            <x-admin.select name="parent_id" id="parent_id"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                <option value="">Không có (danh mục gốc)</option>
                @foreach ($categories as $cat)
                <option value="{{ $cat->id }}" @selected (old('parent_id', $category->parent_id) == $cat->id)
                    >
                    {{ $cat->display_name }}
                </option>
                @endforeach
            </x-admin.select>
            @error ('parent_id')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div>
            <x-admin.label class="block font-medium mb-1">Thứ tự</x-admin.label>
            <x-admin.input type="number" name="sort_order" min="0" value="{{ old('sort_order', $category->sort_order ?? 0) }}"
                class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
            @error ('sort_order')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    <div>
        <x-admin.label class="block font-medium mb-1">Mô tả</x-admin.label>
        <textarea name="description" rows="3"
            class="w-full border rounded-lg sm:rounded-xl px-3 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-500 text-sm">{{ old('description', $category->description) }}</textarea>
        @error ('description')
        <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
        <div>
            <x-admin.label class="block font-medium mb-1">Ảnh</x-admin.label>
            <x-admin.input type="file" name="image" accept="image/*"
                data-image-preview-target="#category-image-preview"
                class="w-full file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:text-indigo-700 text-sm" />
            <div id="category-image-preview" class="mt-2 flex flex-wrap gap-2 hidden"
                aria-live="polite"></div>
            @if ($category->image_url)
            <div class="mt-2 flex items-center gap-2">
                <img src="{{ asset('storage/' . $category->image_url) }}" class="h-20 w-20 object-cover rounded-lg sm:h-32 sm:w-32 sm:rounded-xl border" />
                <span class="text-gray-500 text-xs sm:text-sm">Ảnh hiện tại</span>
            </div>
            @endif
            @error ('image')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div class="flex items-end pb-2">
            <x-admin.label class="inline-flex items-center gap-2 cursor-pointer">
                <x-admin.input type="hidden" name="is_active" value="0" />
                <x-admin.input type="checkbox" name="is_active" value="1" :checked="old('is_active', $category->is_active ??
                true)"
                class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600"
                />
                <span class="text-xs sm:text-sm">Đang hoạt động</span>
            </x-admin.label>
        </div>
    </div>

    <div class="pt-3 border-t flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
        <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg sm:rounded-xl font-medium min-h-10 w-full sm:w-auto">
            Lưu
        </button>
        <a href="{{ route('admin.categories.index') }}"
            class="px-5 py-2 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg sm:rounded-xl">Huỷ</a>
    </div>
</div>
```

## File: resources/views/admin/categories/index.blade.php
```php
{{-- Mẫu giao diện danh sách danh mục trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Danh mục')
@section ('title', 'Danh mục')

@section ('content')
    <div class="space-y-3 sm:space-y-6">
        <x-admin.list-page-header title="Danh sách danh mục" :count="$categories->total()"
            :create-href="route('admin.categories.create')" create-label="Thêm danh mục" />

        <form
            method="GET"
            action="{{ route('admin.categories.index') }}"
            class="flex items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow flex-col md:flex-row md:flex-wrap"
        >
            <div class="md:min-w-[220px] w-full flex-1">
                <x-admin.label
                    for="category-search"
                    class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm"
                    >Tìm kiếm</x-admin.label>
                <x-admin.input
                    id="category-search"
                    type="text"
                    name="q"
                    value="{{ $keyword }}"
                    placeholder="Tên hoặc slug..."
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                />
            </div>
            <button
                type="submit"
                class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto"
            >
                Tìm
            </button>
            @if ($keyword !== '')
                <a
                    href="{{ route('admin.categories.index') }}"
                    class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto"
                >
                    Xoá lọc
                </a>
            @endif
        </form>

        <div class="overflow-visible bg-transparent">
            <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 text-left">#</th>
                        <th class="px-4 py-3 text-left"><x-admin.sort-button label="Tên" :column="1" /></th>
                        <th class="px-4 py-3 text-left">Danh mục cha</th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Sản phẩm" :column="3" /></th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Thứ tự" :column="4" /></th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Trạng thái" :column="5" /></th>
                        <th class="px-4 py-3 text-right">Hành động</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    @forelse ($categories as $c)
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">#</span>{{ $c->id }}</td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên</span>
                                {{ $c->name }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Danh mục cha</span>
                                {{ $c->parent?->name ?? '-' }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm</span>
                                {{ $c->products_count }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thứ tự</span>
                                {{ $c->sort_order }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                                <span
                                    class="px-2 py-0.5 rounded-lg sm:rounded-xl {{ $c->is_active ? 'bg-orange-100 text-orange-800' : 'bg-gray-200 text-gray-600' }} text-xs sm:text-sm"
                                >
                                    {{ $c->is_active ? 'Hoạt động' : 'Ẩn' }}
                                </span>
                            </td>
                            <td
                                class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"
                            ><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                                <x-admin.edit-link :href="route('admin.categories.edit', $c)" icon-only />
                                <form
                                    method="POST"
                                    action="{{ route('admin.categories.destroy', $c) }}"
                                    class="inline"
                                    data-confirm="Xoá danh mục này?"
                                    data-confirm-tone="danger"
                                    data-confirm-ok="Xoá"
                                >
                                    @csrf
                                    @method ('DELETE')
                                    <x-admin.delete-button icon-only />
                                </form>
                            </div></td>
                        </tr>
                    @empty
                        <x-admin.table-empty-row colspan="7" message="Chưa có danh mục." />
                    @endforelse
                </tbody>
            </x-admin.table>
        </div>

        @if ($categories->hasPages())
            <x-admin.pagination :paginator="$categories" />
        @endif
    </div>
@endsection
```

## File: resources/views/admin/faqs/index.blade.php
```php
{{-- Mẫu giao diện danh sách câu hỏi thường gặp trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'FAQ')
@section ('page_title', 'Câu hỏi thường gặp')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách câu hỏi thường gặp" :count="$counts['all']"
        :create-href="route('admin.faqs.create')" create-label="Thêm FAQ" />

    {{-- Filter --}}
    <form method="GET" action="{{ route('admin.faqs.index') }}"
        class="flex items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow flex-col md:flex-row md:flex-wrap">
        <div class="md:min-w-[220px] w-full flex-1">
            <x-admin.label for="faq-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input type="text" name="q" value="{{ $search }}" placeholder="Tìm câu hỏi / câu trả lời..." id="faq-search"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
        </div>
        <div>
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Danh mục</x-admin.label>
            <x-admin.select name="category" class="border rounded-lg sm:rounded-xl px-3 py-2 w-full md:w-60 text-sm">
                <option value="">Tất cả danh mục</option>
                @foreach (\App\Models\Faq::categories() as $key => $label)
                <option value="{{ $key }}" @selected ($category===$key)>
                    {{ $label }}
                </option>
                @endforeach
            </x-admin.select>
        </div>
        <button type="submit" class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
            Tìm
        </button>
        @if ($search || $category)
        <a href="{{ route('admin.faqs.index') }}"
            class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto">
            Xoá lọc
        </a>
        @endif
    </form>

    <div class="text-gray-500 text-xs sm:text-sm">
        Hiển thị:
        <span class="font-semibold text-green-700">{{ $counts['active'] }}</span>
        · Ẩn:
        <span class="font-semibold text-gray-700">{{ $counts['inactive'] }}</span>
    </div>

    {{-- Table --}}
    <div class="overflow-visible bg-transparent">
        @if ($faqs->isEmpty())
        <div class="p-8 text-center text-gray-500">
            Không có FAQ nào.
        </div>
        @else
        <div class="overflow-visible bg-transparent">
            <x-admin.table class="w-full text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-left uppercase text-gray-500 text-xs sm:text-sm">
                    <tr>
                        <th class="px-3 py-2 w-20 text-center"><x-admin.sort-button label="Sort" :column="0" /></th>
                        <th class="px-3 py-2"><x-admin.sort-button label="Câu hỏi" :column="1" /></th>
                        <th class="px-3 py-2 w-48">Danh mục</th>
                        <th class="px-3 py-2 w-32 text-center">
                            Hiển thị
                        </th>
                        <th class="px-3 py-2 w-32">Hành động</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    @foreach ($faqs as $faq)
                    <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-700"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sort</span>
                            {{ $faq->sort_order }}
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Câu hỏi</span>
                            <div class="font-medium text-gray-900">
                                {{ $faq->question }}
                            </div>
                            <div class="text-gray-500 mt-1 text-xs sm:text-sm">
                                {{ \Illuminate\Support\Str::limit($faq->answer, 100) }}
                            </div>
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Danh mục</span>
                            <x-admin.badge class="bg-indigo-50 text-indigo-700">
                                {{ $faq->category_label }}
                            </x-admin.badge>
                        </td>
                        <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hiển thị</span>
                            @if ($faq->is_active)
                            <x-admin.badge
                                class="bg-orange-100 text-orange-800">Hiện</x-admin.badge>
                            @else
                            <x-admin.badge class="bg-gray-100 text-gray-700">Ẩn</x-admin.badge>
                            @endif
                        </td>
                        <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                            <div class="flex items-center gap-2">
                                <x-admin.edit-link :href="route('admin.faqs.edit', $faq)" icon-only />
                                <form method="POST" action="{{ route('admin.faqs.destroy', $faq) }}"
                                    data-confirm="Xoá FAQ #{{ $faq->id }}?" data-confirm-tone="danger" data-confirm-ok="Xoá">
                                    @csrf
                                    @method ('DELETE')
                                    <x-admin.delete-button icon-only />
                                </form>
                            </div>
                        </div></td>
                    </tr>
                    @endforeach
                </tbody>
            </x-admin.table>
        </div>
        <x-admin.pagination :paginator="$faqs" bordered />
        @endif
    </div>
</div>
@endsection
```

## File: resources/views/admin/posts/index.blade.php
```php
{{-- Mẫu giao diện danh sách bài viết trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Bài viết')
@section ('page_title', 'Quản lý bài viết')

@section ('content')
    <div class="space-y-3 sm:space-y-6">
        <x-admin.list-page-header title="Danh sách bài viết blog" :count="$posts->total()"
            :create-href="route('admin.posts.create')" create-label="Thêm bài viết" />

        <form
            method="GET"
            class="bg-white rounded-lg sm:rounded-xl shadow p-3 sm:p-4 flex items-end gap-2 sm:gap-3 flex-col md:flex-row md:flex-wrap"
        >
            <div class="flex-1 md:min-w-[200px] w-full">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm"
                    >Tìm kiếm</x-admin.label>
                <x-admin.input
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Tiêu đề hoặc slug..."
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                />
            </div>
            <div>
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm"
                    >Danh mục</x-admin.label>
                <x-admin.select
                    name="category"
                    class="rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                >
                    <option value="">Tất cả</option>
                    @foreach ($categories as $cat)
                        <option
                            value="{{ $cat->id }}"
                            {{ (int) request('category') === $cat->id ? 'selected' : '' }}
                        >
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </x-admin.select>
            </div>
            <div>
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm"
                    >Trạng thái</x-admin.label>
                <x-admin.select
                    name="status"
                    class="rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                >
                    <option value="">Tất cả</option>
                    @foreach (\App\Models\Post::STATUSES as $value => $label)
                        <option
                            value="{{ $value }}"
                            {{ request('status') === $value ? 'selected' : '' }}
                        >
                            {{ $label }}
                        </option>
                    @endforeach
                </x-admin.select>
            </div>
            <button
                type="submit"
                class="px-4 py-2 rounded-lg sm:rounded-xl bg-gray-800 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto"
            >
                Lọc
            </button>
            @if (request()->hasAny(['q', 'category', 'status']))
                <a
                    href="{{ route('admin.posts.index') }}"
                    class="px-4 py-2 rounded-lg sm:rounded-xl border border-gray-300 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto"
                >
                    Xoá lọc
                </a>
            @endif
        </form>

        <div class="overflow-visible bg-transparent">
            <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-gray-600 uppercase text-xs sm:text-sm">
                    <tr>
                        <th class="px-4 py-3 text-left">ID</th>
                        <th class="px-4 py-3 text-left">Thumbnail</th>
                        <th class="px-4 py-3 text-left"><x-admin.sort-button label="Tiêu đề" :column="2" /></th>
                        <th class="px-4 py-3 text-left">Danh mục</th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Trạng thái" :column="4" /></th>
                        <th class="px-4 py-3 text-center"><x-admin.sort-button label="Views" :column="5" /></th>
                        <th class="px-4 py-3 text-left"><x-admin.sort-button label="Ngày đăng" :column="6" /></th>
                        <th class="px-4 py-3 text-right">Hành động</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 divide-gray-100 md:table-row-group">
                    @forelse ($posts as $post)
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 hover:bg-gray-50">
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">ID</span>
                                #{{ $post->id }}
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thumbnail</span>
                                @if ($post->thumbnail)
                                    <img
                                        src="{{ $post->thumbnail_url }}"
                                        alt=""
                                        class="w-16 h-10 object-cover rounded-lg sm:rounded-xl border"
                                    />
                                @else
                                    <span class="text-gray-300 text-xs sm:text-sm">-</span>
                                @endif
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tiêu đề</span>
                                <div
                                    class="font-medium text-gray-800 max-w-xs truncate"
                                    title="{{ $post->title }}"
                                >
                                    {{ $post->title }}
                                </div>
                                <div
                                    class="font-mono text-gray-500 truncate text-xs sm:text-sm"
                                    title="{{ $post->slug }}"
                                >
                                    /blog/{{ $post->slug }}
                                </div>
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600 text-xs sm:text-sm"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Danh mục</span>
                                {{ $post->category->name ?? '-' }}
                            </td>
                            <td data-sort-value="{{ $post->status }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                                @if ($post->status === \App\Models\Post::STATUS_PUBLISHED)
                                    <x-admin.badge
                                        class="bg-orange-100 text-orange-800"
                                    >
                                        Đã đăng
                                    </x-admin.badge>
                                @else
                                    <x-admin.badge
                                        class="bg-gray-200 text-gray-600"
                                    >
                                        Nháp
                                    </x-admin.badge>
                                @endif
                            </td>
                            <td data-sort-value="{{ $post->view_count }}"
                                class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-600 text-xs sm:text-sm"
                            ><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Views</span>
                                {{ number_format($post->view_count) }}
                            </td>
                            <td data-sort-value="{{ $post->published_at?->format('Y-m-d H:i:s') ?? '' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500 text-xs sm:text-sm"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Ngày đăng</span>
                                {{ $post->published_at?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                            <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                                <div class="inline-flex items-center gap-2">
                                    @if ($post->status === \App\Models\Post::STATUS_PUBLISHED)
                                        <x-admin.action-button :href="route('blog.show', $post)" target="_blank"
                                            label="Xem" icon="view" icon-only />
                                    @endif
                                    <x-admin.edit-link :href="route('admin.posts.edit', $post)" icon-only />
                                    <form
                                        method="POST"
                                        action="{{ route('admin.posts.destroy', $post) }}"
                                        data-confirm="Xoá bài viết &quot;{{ $post->title }}&quot;?"
                                        data-confirm-tone="danger"
                                        data-confirm-ok="Xoá"
                                        class="inline"
                                    >
                                        @csrf
                                        @method ('DELETE')
                                        <x-admin.delete-button icon-only />
                                    </form>
                                </div>
                            </div></td>
                        </tr>
                    @empty
                        <x-admin.table-empty-row colspan="8" message="Chưa có bài viết nào.">
                            <x-admin.create-button :href="route('admin.posts.create')"
                                label="Thêm bài viết đầu tiên" />
                        </x-admin.table-empty-row>
                    @endforelse
                </tbody>
            </x-admin.table>
        </div>

        @if ($posts->hasPages())
            <x-admin.pagination :paginator="$posts" />
        @endif
    </div>
@endsection
```

## File: resources/views/admin/products/_form.blade.php
```php
{{-- Mẫu giao diện form sản phẩm trong trang quản trị. --}}
@php
// Tính toán sẵn dữ liệu ở PHP để JS không bị lỗi cú pháp và trình soạn thảo không báo đỏ
$initialSelectedAttributes = array_map(
    'intval',
    (array) old('attribute_ids', array_keys($assignedAttributeSettings ?? []))
);
$attributeMapData = [];
$colorAttributeMapData = [];
$colorImageOptions = [];
foreach ($attributes as $attr) {
    $attributeMapData[$attr->id] = $attr->values->map(function ($value) {
        return ['id' => (int) $value->id, 'value' => $value->value];
    })->toArray();

    if ($attr->type === 'color') {
        $colorAttributeMapData[$attr->id] = $attributeMapData[$attr->id];

        foreach ($attr->values as $value) {
            $colorImageOptions[] = ['id' => (int) $value->id, 'label' => $value->value];
        }
    }
}
$defaultPrimaryImage = $product->images->firstWhere('is_primary', true) ?? $product->images->first();
$selectedPrimaryImage = old(
    'primary_image',
    $defaultPrimaryImage ? 'existing:'.$defaultPrimaryImage->id : ''
);
@endphp

@if ($errors->any())
<div class="mb-3 sm:mb-4 p-3 rounded-lg sm:rounded-xl bg-red-100 text-red-800 text-xs sm:text-sm">
    <ul class="list-disc list-inside">
        @foreach ($errors->all() as $e)
        <li>{{ $e }}</li>
        @endforeach
    </ul>
</div>
@endif

{{-- Bọc toàn bộ bằng Alpine để share data giữa các cột và bảng biến thể --}}
<div data-selected-attributes='@json($initialSelectedAttributes)'
    data-existing-variants='@json($existingVariants ?? [])' data-attribute-map='@json($attributeMapData)'
    data-color-attribute-map='@json($colorAttributeMapData)'
    x-data="variantMatrix($el.dataset)" x-init="init()"
    @submit="validateImageColorMappings($event)"
    @change="handleImageColorChange($event)"
    @image-preview-updated="syncImageColorSelections()">

    <div class="grid grid-cols-1 md:grid-cols-3 gap-2 sm:gap-4">
        {{-- CỘT TRÁI: THÔNG TIN CHÍNH --}}
        <div class="md:col-span-2 space-y-5">
            <div>
                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Tên sản phẩm *</x-admin.label>
                <x-admin.input type="text" name="name" value="{{ old('name', $product->name) }}"
                    class="w-full border rounded-lg sm:rounded-xl px-3 py-2" required />
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
                <div>
                    <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Slug</x-admin.label>
                    <x-admin.input type="text" name="slug" value="{{ old('slug', $product->slug) }}"
                        class="w-full border rounded-lg sm:rounded-xl px-3 py-2" />
                </div>
                <div>
                    <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">SKU</x-admin.label>
                    <x-admin.input type="text" name="sku" value="{{ old('sku', $product->sku) }}"
                        class="w-full border rounded-lg sm:rounded-xl px-3 py-2" />
                </div>
            </div>

            <div>
                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Mô tả ngắn</x-admin.label>
                <textarea name="short_description" rows="2"
                    class="w-full border rounded-lg sm:rounded-xl px-3 py-2 text-sm">{{ old('short_description', $product->short_description) }}</textarea>
            </div>

            <div x-data="{ 
                aiLoading: false,
                genDescription() {
                    let name = document.querySelector('input[name=name]').value;
                    let catSelect = document.querySelector('select[name=category_id]');
                    let category = catSelect.options[catSelect.selectedIndex]?.text || 'Sản phẩm';
                    if(!name) { window.notify.warning('Vui lòng nhập tên sản phẩm trước!'); return; }
                    this.aiLoading = true;
                    fetch('{{ route('admin.products.generate-description') }}', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                        body: JSON.stringify({ name: name, category: category })
                    })
                    .then(res => res.json())
                    .then(data => {
                        if(data.ok) {
                            document.querySelector('textarea[name=description]').value = data.description;
                            window.notify.success('Đã tạo mô tả sản phẩm bằng AI.');
                        }
                        else { window.notify.error('Lỗi: ' + data.message); }
                        this.aiLoading = false;
                    })
                    .catch(err => { window.notify.error('Lỗi mạng!'); this.aiLoading = false; });
                }
            }">
                <div class="flex mb-1 flex-col sm:flex-row sm:items-center sm:justify-between">
                    <x-admin.label class="block font-medium text-xs sm:text-sm">Mô tả chi tiết</x-admin.label>
                    <button type="button" @click="genDescription()" :disabled="aiLoading"
                        class="px-3 py-1 bg-indigo-100 text-indigo-700 font-semibold rounded-lg sm:rounded-xl hover:bg-indigo-200 transition disabled:opacity-50 flex items-center gap-1 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                        <span x-show="!aiLoading" class="inline-flex items-center gap-1"><x-icon name="sparkles" /> Viết bằng AI</span>
                        <span x-show="aiLoading">Đang viết...</span>
                    </button>
                </div>
                <textarea name="description" rows="6"
                    class="w-full border rounded-lg sm:rounded-xl px-3 py-2 text-sm">{{ old('description', $product->description) }}</textarea>
            </div>

            {{-- CÁC CHỈ SỐ CHUNG --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-2 sm:gap-4">
                <div>
                    <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Giá bán *</x-admin.label>
                    <x-admin.input type="number" name="price" min="0" step="1"
                        value="{{ old('price', (int) $product->price) }}"
                        class="w-full border rounded-lg sm:rounded-xl px-3 py-2" required />
                </div>
                <div>
                    <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Giá khuyến mãi</x-admin.label>
                    <x-admin.input type="number" name="sale_price" min="0" step="1"
                        value="{{ old('sale_price', $product->sale_price === null ? '' : (int) $product->sale_price) }}"
                        class="w-full border rounded-lg sm:rounded-xl px-3 py-2" />
                </div>
                <div>
                    <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Giá vốn</x-admin.label>
                    <x-admin.input type="number" name="cost_price" min="0" step="0.01"
                        value="{{ old('cost_price', $product->cost_price) }}" class="w-full border rounded-lg sm:rounded-xl px-3 py-2" />
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-2 sm:gap-4">
                <div>
                    <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Cân nặng (g)</x-admin.label>
                    <x-admin.input type="number" name="weight_gram" min="0"
                        value="{{ old('weight_gram', $product->weight_gram) }}"
                        class="w-full border rounded-lg sm:rounded-xl px-3 py-2" />
                </div>
                <div>
                    <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Dài (cm)</x-admin.label>
                    <x-admin.input type="number" name="length_cm" min="0" step="0.01"
                        value="{{ old('length_cm', $product->length_cm) }}" class="w-full border rounded-lg sm:rounded-xl px-3 py-2" />
                </div>
                <div>
                    <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Rộng (cm)</x-admin.label>
                    <x-admin.input type="number" name="width_cm" min="0" step="0.01"
                        value="{{ old('width_cm', $product->width_cm) }}" class="w-full border rounded-lg sm:rounded-xl px-3 py-2" />
                </div>
                <div>
                    <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Cao (cm)</x-admin.label>
                    <x-admin.input type="number" name="height_cm" min="0" step="0.01"
                        value="{{ old('height_cm', $product->height_cm) }}" class="w-full border rounded-lg sm:rounded-xl px-3 py-2" />
                </div>
            </div>

        </div>

        {{-- CỘT PHẢI: THUỘC TÍNH VÀ CÀI ĐẶT --}}
        <div class="space-y-5">
            <div>
                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Danh mục</x-admin.label>
                <x-admin.select name="category_id" class="w-full border rounded-lg sm:rounded-xl px-3 py-2">
                    <option value="">- Chưa chọn -</option>
                    @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected (old('category_id', $product->category_id) == $c->id)>
                        {{ $c->name }}
                    </option>
                    @endforeach
                </x-admin.select>
            </div>

            <div>
                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Thương hiệu</x-admin.label>
                <x-admin.select name="brand_id" class="w-full border rounded-lg sm:rounded-xl px-3 py-2">
                    <option value="">- Chưa chọn -</option>
                    @foreach ($brands as $b)
                    <option value="{{ $b->id }}" @selected (old('brand_id', $product->brand_id) == $b->id)>
                        {{ $b->name }}
                    </option>
                    @endforeach
                </x-admin.select>
            </div>

            {{-- KHỐI CHỌN THUỘC TÍNH --}}
            <div class="space-y-3 bg-gray-50 p-3 sm:p-4 rounded-lg sm:rounded-xl border">
                <div>
                    <h3 class="font-semibold text-gray-800 text-base sm:text-xl">Chọn Thuộc tính</h3>
                    <p class="text-gray-500 text-xs sm:text-sm">Tích các giá trị để tạo ma trận biến thể.</p>
                </div>

                @foreach ($attributes as $attribute)
                <div class="rounded-lg sm:rounded-xl border border-gray-200 p-3 bg-white">
                    <x-admin.label class="flex items-center gap-2 font-medium cursor-pointer text-xs sm:text-sm">
                        <x-admin.input type="checkbox" name="attribute_ids[]" value="{{ $attribute->id }}"
                            x-model.number="selectedAttributes"
                            @change="generateVariants()" />
                        <span>{{ $attribute->name }}</span>
                    </x-admin.label>

                    <div class="ml-6 mt-2 flex flex-wrap gap-2 sm:gap-3"
                        x-show="selectedAttributes.includes({{ $attribute->id }})">
                        @foreach ($attribute->values as $value)
                        <x-admin.label
                            class="inline-flex items-center gap-1 text-gray-700 cursor-pointer bg-gray-50 px-2 py-1 rounded-lg sm:rounded-xl border text-xs sm:text-sm">
                            <x-admin.input type="checkbox" value="{{ $value->id }}" x-model.number="selectedValues"
                                @change="generateVariants()" />
                            {{ $value->value }}
                        </x-admin.label>
                        @endforeach
                    </div>
                    <x-admin.input type="hidden" name="variation_attribute_ids[]" value="{{ $attribute->id }}"
                        x-bind:disabled="!selectedAttributes.includes({{ $attribute->id }})" />
                </div>
                @endforeach
            </div>

            <div>
                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Trạng thái *</x-admin.label>
                <x-admin.select name="status" class="w-full border rounded-lg sm:rounded-xl px-3 py-2">
                    @foreach (['draft'=>'Nháp','active'=>'Đang bán','inactive'=>'Ẩn'] as $k=>$v)
                    <option value="{{ $k }}" @selected (old('status', $product->status) === $k)>
                        {{ $v }}
                    </option>
                    @endforeach
                </x-admin.select>
            </div>

            <x-admin.label class="inline-flex items-center gap-2">
                <x-admin.input type="hidden" name="is_featured" value="0" />
                <x-admin.input type="checkbox" name="is_featured" value="1" :checked="old('is_featured', $product->is_featured)"
                />
                <span class="text-xs sm:text-sm">Sản phẩm nổi bật</span>
            </x-admin.label>
        </div>
    </div>

    <div class="mt-6 space-y-5">
        <div>
            <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Ảnh (tối đa 8)</x-admin.label>
            <x-admin.input
                type="file"
                name="images[]"
                multiple
                accept="image/*"
                data-image-preview-target="#product-image-preview"
                data-image-preview-template="#product-image-preview-template"
                class="w-full text-sm"
            />
            <div id="product-image-preview" class="mt-2 hidden" aria-live="polite">
                <div data-image-preview-grid class="grid grid-cols-1 gap-2 lg:grid-cols-2"></div>
            </div>
            <p x-show="imageColorError" x-text="imageColorError" x-cloak
                class="mt-1 text-xs text-red-600" role="alert"></p>
            @error ('images')
                <x-admin.error class="mt-1 text-xs text-red-600">{{ $message }}</x-admin.error>
            @enderror
            @error ('new_image_attribute_value_ids')
                <x-admin.error class="mt-1 text-xs text-red-600">{{ $message }}</x-admin.error>
            @enderror
            @error ('existing_image_attribute_value_ids')
                <x-admin.error class="mt-1 text-xs text-red-600">{{ $message }}</x-admin.error>
            @enderror
            @error ('primary_image')
                <x-admin.error class="mt-1 text-xs text-red-600">{{ $message }}</x-admin.error>
            @enderror
            @foreach ($errors->getMessages() as $field => $messages)
                @if (str_starts_with($field, 'images.') || str_starts_with($field, 'new_image_attribute_value_ids.') || str_starts_with($field, 'existing_image_attribute_value_ids.'))
                    @foreach ($messages as $message)
                        <x-admin.error class="mt-1 text-xs text-red-600">{{ $message }}</x-admin.error>
                    @endforeach
                @endif
            @endforeach
        </div>

        <template id="product-image-preview-template">
            <div class="flex items-start gap-3 rounded-lg border bg-white p-2">
                <img data-image-preview-image alt=""
                    class="h-20 w-20 shrink-0 rounded-lg border object-cover" />
                <div class="min-w-0 flex-1">
                    <div class="flex items-start justify-between gap-2">
                        <p data-image-preview-filename class="truncate text-sm font-medium"></p>
                        <button type="button" data-image-preview-remove
                            class="shrink-0 rounded-lg bg-red-600 px-2 py-1 text-xs font-medium text-white hover:bg-red-700">
                            Gỡ ảnh
                        </button>
                    </div>
                    <label class="mt-2 block text-xs font-medium text-gray-700">
                    Màu áp dụng
                    <select data-image-color-value
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                            <option value="">Ảnh dùng chung</option>
                        @foreach ($colorImageOptions as $colorImageOption)
                            <option value="{{ $colorImageOption['id'] }}">{{ $colorImageOption['label'] }}</option>
                        @endforeach
                        </select>
                    </label>
                    <label class="mt-2 inline-flex items-center gap-2 text-xs font-medium text-gray-700">
                    <input type="radio" name="primary_image" value="" data-image-primary
                        class="border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    <span>Chọn làm ảnh chính</span>
                    </label>
                </div>
            </div>
        </template>

        @if ($product->exists && $product->images->count())
        <div>
            <div class="mb-2">
                <div class="font-medium text-xs sm:text-sm">Ảnh hiện có</div>
                <p class="mt-1 text-xs text-gray-500">Ảnh được xóa khi lưu sản phẩm.</p>
            </div>
            <div class="grid grid-cols-1 gap-2 lg:grid-cols-2">
                @foreach ($product->images as $img)
                <div x-data="{ markedForRemoval: false }"
                    @click="if ($event.target.matches('[data-remove-existing-image]')) { $nextTick(() => syncPrimaryImageSelection()) }"
                    :class="{ 'opacity-60 border-red-300 bg-red-50': markedForRemoval }"
                    class="relative flex items-start gap-3 overflow-hidden rounded-lg border p-2 sm:rounded-xl">
                    <img src="{{ $img->url }}" alt="{{ $img->alt ?: $product->name }}"
                        class="h-20 w-20 shrink-0 rounded-lg border object-cover sm:h-24 sm:w-24" />
                    <div class="min-w-0 flex-1">
                        <div class="flex items-start justify-between gap-2">
                            <label for="existing-image-color-values-{{ $img->id }}"
                                class="block text-xs font-medium text-gray-700">
                                Màu áp dụng
                            </label>
                            <button type="button" data-remove-existing-image
                                @click="markedForRemoval = !markedForRemoval"
                                :aria-pressed="markedForRemoval"
                                class="shrink-0 rounded-lg border border-red-200 px-2 py-1 text-xs font-medium text-red-700 hover:bg-red-50">
                                <span x-text="markedForRemoval ? 'Hoàn tác' : 'Xóa ảnh'">Xóa ảnh</span>
                            </button>
                        </div>
                        @php($selectedImageColorId = old(
                            "existing_image_attribute_value_ids.{$img->id}",
                            $img->attribute_value_id ?? ''
                        ))
                        <select id="existing-image-color-values-{{ $img->id }}"
                            name="existing_image_attribute_value_ids[{{ $img->id }}]"
                            data-image-color-value
                            x-bind:disabled="markedForRemoval"
                            class="mt-1 w-full rounded-lg border-gray-300 text-sm">
                            <option value="">Ảnh dùng chung</option>
                            @foreach ($colorImageOptions as $colorImageOption)
                                <option value="{{ $colorImageOption['id'] }}"
                                    @selected((string) $selectedImageColorId === (string) $colorImageOption['id'])>
                                    {{ $colorImageOption['label'] }}
                                </option>
                            @endforeach
                        </select>
                        <label class="mt-2 inline-flex items-center gap-2 text-xs font-medium text-gray-700">
                            <input type="radio" name="primary_image" value="existing:{{ $img->id }}"
                                data-image-primary
                                @checked($selectedPrimaryImage === 'existing:'.$img->id)
                                x-bind:disabled="markedForRemoval"
                                class="border-gray-300 text-indigo-600 focus:ring-indigo-500">
                            <span>Chọn làm ảnh chính</span>
                        </label>
                        <x-admin.input type="hidden" name="remove_images[]" value="{{ $img->id }}"
                            x-bind:disabled="!markedForRemoval" />
                    </div>
                </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>

    {{-- BẢNG MA TRẬN BIẾN THỂ --}}
    <div class="mt-8 border-t pt-5" x-show="variants.length > 0" x-cloak>
        <div class="flex mb-3 flex-col sm:flex-row sm:items-center sm:justify-between">
            <h4 class="font-bold text-gray-800 text-base sm:text-xl">Danh sách biến thể được tạo</h4>
            <button type="button" @click="syncParentValues()"
                class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 bg-yellow-100 text-yellow-800 font-semibold rounded-lg sm:rounded-xl border border-yellow-300 hover:bg-yellow-200 transition text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                <x-icon name="bolt" /> Áp dụng chỉ số phía trên cho tất cả
            </button>
        </div>
        <div class="overflow-visible bg-transparent">
            <x-admin.table class="w-full md:min-w-full text-left text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-100 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 border-b">Phân loại</th>
                        <th class="px-4 py-3 border-b">SKU *</th>
                        <th class="px-4 py-3 border-b">Giá bán *</th>
                        <th class="px-4 py-3 border-b">Giá KM</th>
                        <th class="px-4 py-3 border-b">Giá vốn</th>
                        <th class="px-4 py-3 border-b">Cân nặng (g)</th>
                        <th class="px-4 py-3 border-b text-center">Trạng thái</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    <template x-for="(variant, index) in variants" :key="index">
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 hover:bg-gray-50">
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Phân loại</span>
                                <span class="font-medium text-gray-800" x-text="variant.name"></span>
                                <x-admin.input type="hidden" x-bind:name="`variants[${index}][id]`"
                                    x-bind:value="variant.id" />
                                <x-admin.input type="hidden" x-bind:name="`variants[${index}][name]`"
                                    x-bind:value="variant.name" />
                                <template x-for="valId in variant.attribute_value_ids" :key="valId">
                                    <x-admin.input type="hidden" x-bind:name="`variants[${index}][attribute_value_ids][]`"
                                        x-bind:value="valId" />
                                </template>
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SKU *</span>
                                <x-admin.input type="text" x-bind:name="`variants[${index}][sku]`" x-model="variant.sku" required
                                    class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5" placeholder="Mã SKU" />
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Giá bán *</span>
                                <x-admin.input type="number" x-bind:name="`variants[${index}][price]`" x-model="variant.price"
                                    min="0" step="1" required class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5" />
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Giá KM</span>
                                <x-admin.input type="number" x-bind:name="`variants[${index}][sale_price]`"
                                    x-model="variant.sale_price" min="0" step="1"
                                    class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5" />
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Giá vốn</span>
                                <x-admin.input type="number" x-bind:name="`variants[${index}][cost_price]`"
                                    x-model="variant.cost_price" min="0" step="0.01"
                                    class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5" />
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Cân nặng (g)</span>
                                <x-admin.input type="number" x-bind:name="`variants[${index}][weight_gram]`"
                                    x-model="variant.weight_gram" class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5" />
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                                <x-admin.select x-bind:name="`variants[${index}][status]`" x-model="variant.status"
                                    class="border rounded-lg sm:rounded-xl px-2 py-1.5">
                                    <option value="active">Đang bán</option>
                                    <option value="inactive">Ẩn</option>
                                </x-admin.select>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </x-admin.table>
        </div>
    </div>
</div>

<div class="mt-3 sm:mt-6 flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
    <button class="px-5 py-2 rounded-lg sm:rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 font-medium min-h-10 w-full sm:w-auto">
        Lưu sản phẩm
    </button>
    <a href="{{ route('admin.products.index') }}" class="px-5 py-2 rounded-lg sm:rounded-xl border hover:bg-gray-50 font-medium inline-flex min-h-10 w-full items-center justify-center sm:w-auto">Huỷ</a>
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('variantMatrix', (dataset) => ({
            selectedAttributes: JSON.parse(dataset.selectedAttributes),
            selectedValues: [],
            imageColorError: '',
            variants: [],
            existingVariants: JSON.parse(dataset.existingVariants),
            attributeMap: JSON.parse(dataset.attributeMap),
            colorAttributeMap: JSON.parse(dataset.colorAttributeMap),

            init() {
                if (this.existingVariants.length > 0) {
                    this.existingVariants.forEach(v => {
                        v.attribute_value_ids.forEach(id => {
                            if (!this.selectedValues.includes(id)) this.selectedValues
                                .push(id);
                        });
                    });
                    this.variants = JSON.parse(JSON.stringify(this.existingVariants));
                }
                this.syncImageColorSelections();
                this.syncPrimaryImageSelection();
            },

            colorImageOptions() {
                return this.selectedAttributes.flatMap(attributeId => {
                    const values = this.colorAttributeMap[attributeId];

                    if (!values) {
                        return [];
                    }

                    return values
                        .filter(value => this.selectedValues.includes(Number(value.id)))
                        .map(value => ({
                            id: String(value.id),
                            label: value.value,
                        }));
                });
            },

            syncImageColorSelections() {
                this.imageColorError = '';
                const selects = Array.from(this.$root.querySelectorAll('[data-image-color-value]'))
                    .filter(select => !select.disabled);
                const selectedValues = selects
                    .map(select => String(select.value))
                    .filter(value => value !== '');
                const options = this.colorImageOptions();

                selects.forEach(select => {
                    const selectedValue = String(select.value);
                    const valuesUsedByOtherImages = new Set(
                        selectedValues.filter(value => value !== selectedValue)
                    );
                    select.replaceChildren(new Option('Ảnh dùng chung', ''));

                    options.forEach(({ id, label }) => {
                        if (!valuesUsedByOtherImages.has(id) || id === selectedValue) {
                            select.add(new Option(label, id));
                        }
                    });

                    select.value = options.some(option => option.id === selectedValue)
                        ? selectedValue
                        : '';
                });
            },

            handleImageColorChange(event) {
                if (event.target.matches('[data-image-color-value]')) {
                    this.imageColorError = '';
                    this.syncImageColorSelections();
                }
            },

            validateImageColorMappings(event) {
                this.imageColorError = '';
                const allowedValues = new Set(this.colorImageOptions().map(option => option.id));
                const usedValues = new Set();

                for (const select of this.$root.querySelectorAll('[data-image-color-value]')) {
                    if (select.disabled || select.value === '') {
                        continue;
                    }

                    if (!allowedValues.has(String(select.value))) {
                        this.imageColorError = 'Chỉ chọn màu đang được dùng trong biến thể.';
                        event.preventDefault();
                        return;
                    }

                    if (usedValues.has(String(select.value))) {
                        this.imageColorError = 'Mỗi màu chỉ được liên kết với một ảnh.';
                        event.preventDefault();
                        return;
                    }

                    usedValues.add(String(select.value));
                }
            },

            syncPrimaryImageSelection() {
                const availablePrimaryInputs = Array.from(
                    this.$root.querySelectorAll('input[name="primary_image"]:not(:disabled)')
                );

                if (!availablePrimaryInputs.some(input => input.checked) && availablePrimaryInputs.length > 0) {
                    const existingImage = availablePrimaryInputs.find(input =>
                        input.value.startsWith('existing:')
                    );
                    (existingImage || availablePrimaryInputs[0]).checked = true;
                }
            },

            getParentVal(selector) {
                let el = document.querySelector(selector);
                return el ? el.value : '';
            },

            syncParentValues() {
                let price = this.getParentVal('input[name=price]');
                let salePrice = this.getParentVal('input[name=sale_price]');
                let costPrice = this.getParentVal('input[name=cost_price]');
                let weight = this.getParentVal('input[name=weight_gram]');

                this.variants.forEach(v => {
                    if (price !== '') v.price = price;
                    if (salePrice !== '') v.sale_price = salePrice;
                    if (costPrice !== '') v.cost_price = costPrice;
                    if (weight !== '') v.weight_gram = weight;
                });
            },

            generateVariants() {
                let valueGroups = [];
                let selectedAttrs = this.selectedAttributes.map(Number);
                let selectedVals = this.selectedValues.map(Number);

                selectedAttrs.forEach(attrId => {
                    let vals = (this.attributeMap[attrId] ?? []).filter(v => selectedVals.includes(v
                        .id));
                    if (vals.length > 0) valueGroups.push(vals);
                });

                let combinations = valueGroups.reduce(
                    (combinations, group) => combinations.flatMap(combo =>
                        group.map(value => [...combo, value])
                    ),
                    [[]]
                );

                if (valueGroups.length === 0) {
                    combinations = [];
                }

                let newVariants = [];
                let defaultPrice = this.getParentVal('input[name=price]') || 0;
                let defaultSale = this.getParentVal('input[name=sale_price]');
                let defaultCost = this.getParentVal('input[name=cost_price]');
                let defaultWeight = this.getParentVal('input[name=weight_gram]');

                combinations.forEach(combo => {
                    let valIds = combo.map(c => c.id);
                    let name = combo.map(c => c.value).join(' / ');

                    let existing = this.variants.find(v =>
                        v.attribute_value_ids.length === valIds.length &&
                        v.attribute_value_ids.every(id => valIds.includes(id))
                    );

                    if (existing) {
                        newVariants.push(existing);
                    } else {
                        let newSku = '{{ $product->sku ?: "P" }}' + '-' + Math.random()
                            .toString(36).substring(2, 6).toUpperCase();
                        newVariants.push({
                            id: '',
                            name: name,
                            sku: newSku,
                            price: defaultPrice,
                            sale_price: defaultSale,
                            cost_price: defaultCost,
                            weight_gram: defaultWeight,
                            status: 'active',
                            attribute_value_ids: valIds
                        });
                    }
                });
                this.variants = newVariants;
                this.syncImageColorSelections();
            }
        }));
    });
</script>
```

## File: resources/views/admin/products/edit.blade.php
```php
{{-- Mẫu giao diện chỉnh sửa sản phẩm trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Chỉnh sửa sản phẩm')
@section ('page_title', 'Chỉnh sửa sản phẩm')

@section ('content')
<x-admin.form-page title="Chỉnh sửa sản phẩm" :back-url="route('admin.products.index')" wide>
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form
            id="product-edit-form"
            method="POST"
            action="{{ route('admin.products.update', $product) }}"
            enctype="multipart/form-data"
        >
            @csrf
            @method ('PUT')
            @include ('admin.products._form')
        </form>
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/returns/index.blade.php
```php
{{-- Danh sách yêu cầu trả hàng trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Trả hàng / Hoàn tiền')
@section ('title', 'Trả hàng / Hoàn tiền')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách trả hàng / hoàn tiền" :count="$returns->total()" />

    {{-- FILTER --}}
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow">
        <form method="GET" action="{{ route('admin.orders.returns.index') }}"
            class="grid grid-cols-1 gap-2 sm:gap-3 items-end md:grid-cols-12">
            <div class="md:col-span-3">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Trạng thái</x-admin.label>
                <x-admin.select name="status" class="w-full rounded-lg sm:rounded-xl border px-3 py-2 text-sm">
                    <option value="">Tất cả</option>
                    @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected (request('status')===$key)>
                        {{ $label }}
                    </option>
                    @endforeach
                </x-admin.select>
            </div>

            <div class="md:col-span-6">
                <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Tìm theo mã đơn</x-admin.label>
                <x-admin.input type="text" name="search" value="{{ request('search') }}" placeholder="VD: ORD-20261009-0001"
                    class="w-full rounded-lg sm:rounded-xl border px-3 py-2 text-sm" />
            </div>

            <div class="flex justify-end gap-2 md:col-span-3 flex-col sm:flex-row sm:justify-end">
                <button type="submit" class="rounded-lg sm:rounded-xl bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                    Lọc
                </button>
                @if (request()->hasAny(['status', 'search']))
                <a href="{{ route('admin.orders.returns.index') }}"
                    class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto">
                    Xoá lọc
                </a>
                @endif
            </div>
        </form>
    </div>

    {{-- TABLE --}}
    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 border-b text-gray-600 text-left">
                <tr>
                    <th class="px-4 py-3">#</th>
                    <th class="px-4 py-3"><x-admin.sort-button label="Mã đơn" :column="1" /></th>
                    <th class="px-4 py-3">Khách hàng</th>
                    <th class="px-4 py-3 text-right"><x-admin.sort-button label="Tổng đơn" :column="3" /></th>
                    <th class="px-4 py-3"><x-admin.sort-button label="Trạng thái" :column="4" /></th>
                    <th class="px-4 py-3"><x-admin.sort-button label="Ngày yêu cầu" :column="5" /></th>
                    <th class="px-4 py-3">Hành động</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                @forelse ($returns as $r)
                @php
                $st = [
                'pending' => 'bg-yellow-300 text-ink',
                'approved' => 'bg-orange-100 text-orange-800',
                'rejected' => 'bg-red-600 text-white',
                'refunded' => 'bg-neutral-800 text-white',
                ][$r->status] ?? 'bg-gray-100 text-gray-700';
                @endphp
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 hover:bg-gray-50">
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">#</span>{{ $r->id }}</td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Mã đơn</span>
                        {{ $r->order?->order_number ?? '-' }}
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Khách hàng</span>
                        <div class="font-medium">
                            {{ $r->user?->full_name ?? 'Guest' }}
                        </div>
                        <div class="text-gray-500 text-xs sm:text-sm">
                            {{ $r->user?->email ?? '-' }}
                        </div>
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tổng đơn</span>
                        {{ number_format($r->order?->total ?? 0, 0, ',', '.') }} ₫
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        <x-admin.badge class="{{ $st }}">
                            {{ $statuses[$r->status] ?? $r->status }}
                        </x-admin.badge>
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500 md:whitespace-nowrap text-xs sm:text-sm"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Ngày yêu cầu</span>
                        {{ $r->requested_at?->format('d/m/Y H:i') }}
                    </td>
                    <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                        <x-admin.action-button :href="route('admin.orders.returns.show', $r)" label="Xem"
                            icon="view" icon-only />
                    </div></td>
                </tr>
                @empty
                <x-admin.table-empty-row colspan="7" message="Chưa có yêu cầu trả hàng nào." />
                @endforelse
            </tbody>
        </x-admin.table>

        @if ($returns->hasPages())
        <x-admin.pagination :paginator="$returns" bordered />
        @endif
    </div>
</div>
@endsection
```

## File: resources/views/admin/returns/show.blade.php
```php
{{-- Chi tiết yêu cầu trả hàng trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Chi tiết yêu cầu trả hàng #' . $return->id)
@section ('title', 'Chi tiết yêu cầu trả hàng')

@section ('content')
<x-admin.form-page title="Chi tiết đổi trả" :back-url="route('admin.orders.returns.index')" wide>
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">


        @php
        $statusColors = [
        'pending' => 'bg-yellow-300 text-ink',
        'approved' => 'bg-orange-100 text-orange-800',
        'rejected' => 'bg-red-600 text-white',
        'refunded' => 'bg-neutral-800 text-white',
        ];
        $st = $statusColors[$return->status] ?? 'bg-gray-100 text-gray-700';
        @endphp

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-2 sm:gap-4">
            {{-- LEFT: order + reason --}}
            <div class="lg:col-span-2 space-y-3 sm:space-y-6">
                <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
                    <div class="flex mb-3 flex-col sm:flex-row sm:items-center sm:justify-between">
                        <h2 class="font-semibold">Đơn hàng liên quan</h2>
                        <x-admin.badge
                            class="{{ $st }}">{{ $statuses[$return->status] ?? $return->status }}</x-admin.badge>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-3 text-xs sm:text-sm">
                        <div>
                            <div class="text-gray-500 text-xs sm:text-sm">Mã đơn</div>
                            <a href="{{ route('admin.orders.show', $return->order) }}"
                                class="font-mono text-indigo-600 hover:underline">
                                {{ $return->order->order_number }}
                            </a>
                        </div>
                        <div>
                            <div class="text-gray-500 text-xs sm:text-sm">Tổng tiền</div>
                            <div class="font-medium">
                                {{ number_format($return->order->total, 0, ',', '.') }} ₫
                            </div>
                        </div>
                        <div>
                            <div class="text-gray-500 text-xs sm:text-sm">Khách hàng</div>
                            <div class="font-medium">
                                {{ $return->user?->full_name ?? 'Guest' }}
                            </div>
                            <div class="text-gray-500 text-xs sm:text-sm">
                                {{ $return->user?->email ?? '-' }}
                            </div>
                        </div>
                        <div>
                            <div class="text-gray-500 text-xs sm:text-sm">Ngày đặt</div>
                            <div>
                                {{ $return->order->placed_at?->format('d/m/Y H:i') }}
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 pt-3 border-t">
                        <h3 class="font-medium mb-2 text-base sm:text-xl">Sản phẩm trong đơn</h3>
                        <x-admin.table class="w-full text-xs sm:text-sm">
                            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                                @foreach ($return->order->items as $item)
                                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm</span>
                                        {{ $item->product_name }}
                                        @if ($item->variant_name)
                                        <span class="text-gray-500">({{ $item->variant_name }})</span>
                                        @endif
                                    </td>
                                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Số lượng</span>
                                        x{{ $item->quantity }}
                                    </td>
                                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thành tiền</span>
                                        {{ number_format($item->line_total, 0, ',', '.') }} ₫
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </x-admin.table>
                    </div>
                </div>

                <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
                    <h2 class="font-semibold mb-3">Lý do yêu cầu</h2>
                    <p class="whitespace-pre-wrap text-xs sm:text-sm">{{ $return->reason }}</p>
                    <div class="text-gray-500 mt-3 text-xs sm:text-sm">
                        Gửi lúc: {{ $return->requested_at?->format('d/m/Y H:i') }}
                    </div>
                </div>

                @if ($return->admin_note)
                <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
                    <h2 class="font-semibold mb-3">Phản hồi của shop</h2>
                    <p class="whitespace-pre-wrap text-xs sm:text-sm">{{ $return->admin_note }}</p>
                    @if ($return->processedBy)
                    <div class="text-gray-500 mt-3 text-xs sm:text-sm">
                        Xử lý bởi: {{ $return->processedBy->full_name }}
                        @if ($return->processed_at) -{{ $return->processed_at->format('d/m/Y H:i') }} @endif
                    </div>
                    @endif
                </div>
                @endif
            </div>

            {{-- RIGHT: actions --}}
            <div class="space-y-3 sm:space-y-6">
                @if ($return->refund_amount)
                <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
                    <h2 class="font-semibold mb-3">Thông tin hoàn tiền</h2>
                    <div class="space-y-1 text-xs sm:text-sm">
                        <div>
                            <span class="text-gray-500">Số tiền:</span>
                            <span
                                class="font-medium text-green-700">{{ number_format($return->refund_amount, 0, ',', '.') }}
                                ₫</span>
                        </div>
                        <div>
                            <span class="text-gray-500">Hình thức:</span>
                            {{ $refundMethods[$return->refund_method] ?? $return->refund_method }}
                        </div>
                        @if ($return->refunded_at)
                        <div>
                            <span class="text-gray-500">Đã hoàn lúc:</span>
                            {{ $return->refunded_at->format('d/m/Y H:i') }}
                        </div>
                        @endif
                    </div>
                </div>
                @endif

                @if ($return->status === 'pending')
                {{-- APPROVE --}}
                <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
                    <h2 class="mb-3 flex items-center gap-1.5 font-semibold text-green-700">
                        <x-icon name="check" class="h-5 w-5" /> Chấp nhận
                    </h2>
                    <form method="POST" action="{{ route('admin.orders.returns.approve', $return) }}" class="space-y-3">
                        @csrf
                        @method ('PATCH')

                        <div>
                            <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Số tiền hoàn (₫) *</x-admin.label>
                            <x-admin.input type="number" name="refund_amount"
                                value="{{ old('refund_amount', $return->order->total) }}" min="0"
                                max="{{ $return->order->total }}" required
                                class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm" />
                            @error ('refund_amount')
                            <div class="text-red-600 mt-1 text-xs sm:text-sm">
                                {{ $message }}
                            </div>
                            @enderror
                        </div>

                        <div>
                            <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Hình thức *</x-admin.label>
                            <x-admin.select name="refund_method" class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm" required>
                                @foreach ($refundMethods as $k => $v)
                                <option value="{{ $k }}" @selected (old('refund_method')===$k)>
                                    {{ $v }}
                                </option>
                                @endforeach
                            </x-admin.select>
                            @error ('refund_method')
                            <div class="text-red-600 mt-1 text-xs sm:text-sm">
                                {{ $message }}
                            </div>
                            @enderror
                        </div>

                        <div>
                            <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Ghi chú (tuỳ chọn)</x-admin.label>
                            <textarea name="admin_note" rows="2" maxlength="1000"
                                class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm">{{ old('admin_note') }}</textarea>
                        </div>

                        <button type="submit"
                            class="w-full px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-lg sm:rounded-xl text-xs sm:text-sm min-h-10 sm:w-auto">
                            Chấp nhận
                        </button>
                    </form>
                </div>

                {{-- REJECT --}}
                <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
                    <h2 class="font-semibold mb-3 text-red-700">✘ Từ chối</h2>
                    <form method="POST" action="{{ route('admin.orders.returns.reject', $return) }}" class="space-y-3">
                        @csrf
                        @method ('PATCH')

                        <div>
                            <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Lý do từ chối *</x-admin.label>
                            <textarea name="admin_note" rows="3" required minlength="5" maxlength="1000"
                                class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm">{{ old('admin_note') }}</textarea>
                            @error ('admin_note')
                            <div class="text-red-600 mt-1 text-xs sm:text-sm">
                                {{ $message }}
                            </div>
                            @enderror
                        </div>

                        <button type="submit"
                            class="w-full px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg sm:rounded-xl text-xs sm:text-sm min-h-10 sm:w-auto">
                            Từ chối
                        </button>
                    </form>
                </div>
                @endif

                @if ($return->status === 'approved')
                <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
                    <h2 class="font-semibold mb-3 text-blue-700">
                        Đánh dấu đã hoàn tiền
                    </h2>
                    @if ($return->order->payment_status === 'paid')
                        <p class="text-gray-500 mb-3 text-xs sm:text-sm">Sau khi chuyển khoản / hoàn tiền mặt cho khách, bấm nút dưới
                            để đánh dấu đơn đã hoàn.</p>
                        <form method="POST" action="{{ route('admin.orders.returns.markRefunded', $return) }}">
                            @csrf
                            @method ('PATCH')
                            <button type="submit"
                                class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg sm:rounded-xl text-xs sm:text-sm min-h-10 sm:w-auto">
                                Đã hoàn tiền
                            </button>
                        </form>
                    @else
                        <p class="text-red-600 mb-3 text-xs sm:text-sm">
                            Không thể hoàn tiền vì đơn hàng chưa thanh toán.
                        </p>
                        <button type="button" disabled
                            class="w-full px-4 py-2 bg-gray-300 text-gray-500 rounded-lg sm:rounded-xl text-xs sm:text-sm min-h-10 sm:w-auto cursor-not-allowed">
                            Đã hoàn tiền
                        </button>
                    @endif
                </div>
                @endif
            </div>
        </div>
    </div>
</x-admin.form-page>
@endsection
```

## File: resources/views/admin/reviews/index.blade.php
```php
{{-- Mẫu giao diện danh sách đánh giá trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Đánh giá')
@section ('page_title', 'Đánh giá sản phẩm')

@section ('content')
    <div class="space-y-3 sm:space-y-6">
        <div class="flex gap-2 sm:gap-4 flex-col sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-gray-800 text-base sm:text-xl">
                Danh sách đánh giá sản phẩm
                <span class="text-gray-500">({{ $counts['all'] }})</span>
            </h2>
        </div>

        <form
            method="GET"
            action="{{ route('admin.reviews.index') }}"
            class="flex items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow flex-col md:flex-row md:flex-wrap"
        >
            <div class="md:min-w-[220px] w-full flex-1">
                <x-admin.label
                    for="review-search"
                    class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm"
                    >Tìm kiếm</x-admin.label>
                <x-admin.input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Tìm theo sản phẩm / user..."
                    id="review-search"
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                />
            </div>
            @if ($visibility)
                <x-admin.input type="hidden" name="visibility" value="{{ $visibility }}" />
            @endif
            <button
                type="submit"
                class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto"
            >
                Tìm
            </button>
            @if ($search)
                <a
                    href="{{ route('admin.reviews.index', $visibility ? ['visibility' => $visibility] : []) }}"
                    class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm"
                    >Xoá lọc</a
                >
            @endif
        </form>

        {{-- Filter tabs --}}
        <div class="flex flex-wrap gap-2 text-xs sm:text-sm">
            @php
        $tabs = [
            ''        => ['all', 'Tất cả'],
            'visible' => ['visible', 'Đang hiển thị'],
            'hidden'  => ['hidden', 'Đã ẩn'],
        ];
    @endphp
            @foreach ($tabs as $key => [$countKey, $label])
                @php $active = ($visibility ?? '') === $key; @endphp
                <a
                    href="{{ route('admin.reviews.index', array_filter(['visibility' => $key ?: null, 'q' => $search ?: null])) }}"
                    class="px-3 py-1.5 rounded-full border {{ $active ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}"
                >
                    {{ $label }}
                    <span
                        class="ml-1 {{ $active ? 'text-indigo-100' : 'text-gray-500' }} text-xs sm:text-sm"
                    >
                        ({{ $counts[$countKey] }})
                    </span>
                </a>
            @endforeach
        </div>

        {{-- Table --}}
        <div class="overflow-visible bg-transparent">
            @if ($reviews->isEmpty())
                <div class="p-8 text-center text-gray-500">
                    Không có đánh giá nào.
                </div>
            @else
                <div class="max-w-full overflow-x-auto">
                    <x-admin.table class="w-full md:min-w-[960px] md:table-fixed text-xs sm:text-sm">
                        <colgroup>
                            <col class="md:w-[5%]" />
                            <col class="md:w-[17%]" />
                            <col class="md:w-[15%]" />
                            <col class="md:w-[12%]" />
                            <col class="md:w-[27%]" />
                            <col class="md:w-[11%]" />
                            <col class="md:w-[13%]" />
                        </colgroup>
                        <thead
                            class="hidden md:table-header-group bg-gray-50 text-left uppercase text-gray-500 text-xs sm:text-sm"
                        >
                            <tr>
                                <th class="px-3 py-2">#</th>
                                <th class="px-3 py-2"><x-admin.sort-button label="Sản phẩm" :column="1" /></th>
                                <th class="px-3 py-2"><x-admin.sort-button label="Người viết" :column="2" /></th>
                                <th class="px-3 py-2"><x-admin.sort-button label="Sao" :column="3" /></th>
                                <th class="px-3 py-2">Nội dung</th>
                                <th class="px-3 py-2"><x-admin.sort-button label="Hiển thị" :column="5" /></th>
                                <th class="px-3 py-2">Hành động</th>
                            </tr>
                        </thead>
                        <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 align-top md:table-row-group">
                            @foreach ($reviews as $rv)
                                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                                    <td
                                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-500"
                                    ><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">#</span>
                                        {{ $rv->id }}
                                    </td>
                                    <td data-sort-value="{{ $rv->product?->name ?? '(đã xoá)' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm</span>
                                        <div class="font-medium text-gray-900">
                                            {{ $rv->product?->name ?? '(đã xoá)' }}
                                        </div>
                                        <div class="text-gray-500 text-xs sm:text-sm">
                                            Đơn:
                                            <span
                                                class="font-mono"
                                                >{{ $rv->order?->order_number }}</span
                                            >
                                        </div>
                                    </td>
                                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Người viết</span>
                                        <div class="font-medium">
                                            {{ $rv->user?->full_name ?? '(ẩn danh)' }}
                                        </div>
                                        <div class="text-gray-500 text-xs sm:text-sm">
                                            {{ $rv->user?->email }}
                                        </div>
                                    </td>
                                    <td
                                        class="col-span-2 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:whitespace-normal text-yellow-500"
                                    ><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sao</span>
                                        <x-rating-stars :rating="$rv->rating" class="align-middle" />
                                        <span class="text-gray-500 text-xs sm:text-sm"
                                            >({{ $rv->rating }}/5)</span
                                        >
                                    </td>
                                    <td class="col-span-2 block min-w-0 px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-700"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Nội dung</span>
                                        <div class="whitespace-normal break-words">
                                            {{ \Illuminate\Support\Str::limit($rv->comment, 120) ?: '-' }}
                                        </div>
                                    </td>
                                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hiển thị</span>
                                        <span
                                            class="inline-block rounded-lg sm:rounded-xl px-2 py-0.5 font-medium {{ $rv->is_visible ? 'bg-orange-100 text-orange-800' : 'bg-gray-100 text-gray-700' }} text-xs sm:text-sm"
                                        >
                                            {{ $rv->is_visible ? 'Đang hiển thị' : 'Đã ẩn' }}
                                        </span>
                                    </td>
                                    <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                                        <form
                                            method="POST"
                                            action="{{ route($rv->is_visible ? 'admin.reviews.hide' : 'admin.reviews.show', $rv) }}"
                                        >
                                            @csrf
                                            @method ('PATCH')
                                            <button
                                                class="rounded-lg sm:rounded-xl px-3 py-1 font-medium whitespace-nowrap {{ $rv->is_visible ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-green-50 text-green-700 hover:bg-green-100' }} text-xs sm:text-sm min-h-10 w-full sm:w-auto"
                                            >
                                                {{ $rv->is_visible ? 'Ẩn đánh giá' : 'Hiện đánh giá' }}
                                            </button>
                                        </form>
                                    </div></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-admin.table>
                </div>
                <x-admin.pagination :paginator="$reviews" bordered />
            @endif
        </div>
    </div>
@endsection
```

## File: resources/views/admin/coupons/index.blade.php
```php
{{-- Mẫu giao diện danh sách mã giảm giá trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Mã giảm giá')
@section ('page_title', 'Mã giảm giá')

@section ('content')
    <div class="space-y-3 sm:space-y-6">
        <x-admin.list-page-header title="Danh sách mã giảm giá" :count="$counts['all']"
            :create-href="route('admin.coupons.create')" create-label="Thêm mã giảm giá" />

        <form
            method="GET"
            action="{{ route('admin.coupons.index') }}"
            class="flex items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow flex-col md:flex-row md:flex-wrap"
        >
            @if ($status)
                <x-admin.input type="hidden" name="status" value="{{ $status }}" />
            @endif
            <div class="md:min-w-[220px] w-full flex-1">
                <x-admin.label
                    for="coupon-search"
                    class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm"
                    >Tìm kiếm</x-admin.label>
                <x-admin.input
                    id="coupon-search"
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Mã hoặc tên..."
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                />
            </div>
            <button
                type="submit"
                class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto"
            >
                Tìm
            </button>
            @if (request('q'))
                <a
                    href="{{ route('admin.coupons.index', $status ? ['status' => $status] : []) }}"
                    class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm"
                    >Xoá lọc</a
                >
            @endif
        </form>

        {{-- Filter tabs --}}
        <div class="flex flex-wrap items-center gap-2 text-xs sm:text-sm">
            @php
        $tabs = [
            ''         => ['all', 'Tất cả'],
            'active'   => ['active', 'Đang chạy'],
            'inactive' => ['inactive', 'Đã tắt'],
            'expired'  => [null, 'Hết hạn'],
            'upcoming' => [null, 'Sắp chạy'],
        ];
    @endphp
            @foreach ($tabs as $key => [$countKey, $label])
                @php $isActive = ($status ?? '') === $key; @endphp
                <a
                    href="{{ route('admin.coupons.index', array_filter(['status' => $key ?: null, 'q' => request('q') ?: null])) }}"
                    class="px-3 py-1.5 rounded-full border {{ $isActive ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50' }}"
                >
                    {{ $label }}
                    @if ($countKey)
                        <span
                            class="ml-1 {{ $isActive ? 'text-indigo-100' : 'text-gray-500' }} text-xs sm:text-sm"
                            >({{ $counts[$countKey] }})</span
                        >
                    @endif
                </a>
            @endforeach
        </div>

        {{-- Table --}}
        <div class="overflow-visible bg-transparent">
            @if ($coupons->isEmpty())
                <div class="p-8 text-center text-gray-500">
                    Không có mã giảm giá nào.
                </div>
            @else
                <div class="overflow-visible bg-transparent">
                    <x-admin.table class="w-full text-xs sm:text-sm">
                        <thead
                            class="hidden md:table-header-group bg-gray-50 text-left uppercase text-gray-500 text-xs sm:text-sm"
                        >
                            <tr>
                                <th class="px-3 py-2 w-12">#</th>
                                <th class="px-3 py-2 w-32"><x-admin.sort-button label="Mã" :column="1" /></th>
                                <th class="px-3 py-2"><x-admin.sort-button label="Tên" :column="2" /></th>
                                <th class="px-3 py-2 w-40"><x-admin.sort-button label="Giá trị" :column="3" /></th>
                                <th class="px-3 py-2 w-32 text-center">
                                    Điều kiện
                                </th>
                                <th class="px-3 py-2 w-28 text-center">
                                    <x-admin.sort-button label="Lượt dùng" :column="5" />
                                </th>
                                <th class="px-3 py-2 w-44"><x-admin.sort-button label="Thời gian" :column="6" /></th>
                                <th class="px-3 py-2 w-20 text-center"><x-admin.sort-button label="Bật" :column="7" /></th>
                                <th class="px-3 py-2 w-40">Hành động</th>
                            </tr>
                        </thead>
                        <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 align-top md:table-row-group">
                            @foreach ($coupons as $c)
                                @php
                            $now = now();
                            $isExpired = $c->ends_at && $c->ends_at < $now;
                            $isUpcoming = $c->starts_at && $c->starts_at > $now;
                            $isOutOfQuota = $c->usage_limit !== null && $c->used_count >= $c->usage_limit;
                            $isRunning = $c->is_active && !$isExpired && !$isUpcoming && !$isOutOfQuota;
                        @endphp
                                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                                    <td
                                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-500"
                                    ><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">#</span>
                                        {{ $c->id }}
                                    </td>
                                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Mã</span>
                                        <span
                                            class="font-mono font-bold text-indigo-700"
                                            >{{ $c->code }}</span
                                        >
                                    </td>
                                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên</span>
                                        <div class="font-medium text-gray-900">
                                            {{ $c->name }}
                                        </div>
                                        @if ($c->description)
                                            <div
                                                class="text-gray-500 mt-0.5 text-xs sm:text-sm"
                                            >
                                                {{ \Illuminate\Support\Str::limit($c->description, 60) }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Giá trị</span>
                                        @if ($c->type === 'percent')
                                            <x-admin.badge class="bg-yellow-300 text-ink">%</x-admin.badge>
                                            <strong>{{ $c->value }}%</strong>
                                            @if ($c->max_discount_amount)
                                                <div
                                                    class="text-gray-500 text-xs sm:text-sm"
                                                >
                                                    tối đa {{ number_format($c->max_discount_amount, 0, ',', '.') }}đ
                                                </div>
                                            @endif
                                        @else
                                            <x-admin.badge class="bg-neutral-800 text-white">₫</x-admin.badge>
                                            <strong
                                                >{{ number_format($c->value, 0, ',', '.') }}đ</strong
                                            >
                                        @endif
                                    </td>
                                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-xs sm:text-sm"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Điều kiện</span>
                                        @if ($c->min_order_amount > 0)
                                            <div>
                                                Từ {{ number_format($c->min_order_amount, 0, ',', '.') }}đ
                                            </div>
                                        @else
                                            <div class="text-gray-400">
                                                Không
                                            </div>
                                        @endif
                                        @if ($c->usage_limit_per_user)
                                            <div class="text-gray-500">
                                                / {{ $c->usage_limit_per_user }} lượt/user
                                            </div>
                                        @endif
                                    </td>
                                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Lượt dùng</span>
                                        <span
                                            class="font-medium text-gray-800"
                                            >{{ $c->used_count }}</span
                                        >
                                        <span class="text-gray-400"
                                            >/ {{ $c->usage_limit ?? '∞' }}</span
                                        >
                                        <div class="text-gray-500 text-xs sm:text-sm">
                                            {{ $c->usages_count }} giao dịch
                                        </div>
                                    </td>
                                    <td
                                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600 md:whitespace-nowrap text-xs sm:text-sm"
                                    ><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thời gian</span>
                                        <div>
                                            BĐ: {{ $c->starts_at?->format('d/m/Y H:i') ?? '-' }}
                                        </div>
                                        <div>
                                            KT: {{ $c->ends_at?->format('d/m/Y H:i') ?? '-' }}
                                        </div>
                                    </td>
                                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Bật</span>
                                        @if ($isRunning)
                                            <x-admin.badge class="bg-neutral-800 text-white">Chạy</x-admin.badge>
                                        @elseif ($isExpired)
                                            <x-admin.badge class="bg-red-100 text-red-800">Hết hạn</x-admin.badge>
                                        @elseif ($isUpcoming)
                                            <x-admin.badge class="bg-yellow-300 text-ink">Sắp chạy</x-admin.badge>
                                        @elseif ($isOutOfQuota)
                                            <x-admin.badge class="bg-orange-100 text-orange-800">Hết lượt</x-admin.badge>
                                        @else
                                            <x-admin.badge class="bg-gray-100 text-gray-600">Tắt</x-admin.badge>
                                        @endif
                                    </td>
                                    <td class="col-span-2 block min-w-0 break-words px-0 py-0 md:col-span-1 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span>
                                        <div class="flex flex-wrap items-center justify-end gap-2 text-xs sm:text-sm">
                                            <x-admin.edit-link :href="route('admin.coupons.edit', $c)" />
                                            <x-admin.action-button
                                                :href="route('admin.coupons.usages', $c)"
                                                label="Lượt dùng"
                                                icon="view"
                                            />
                                            <form
                                                method="POST"
                                                action="{{ route('admin.coupons.destroy', $c) }}"
                                                data-confirm="Xoá mã {{ $c->code }}?"
                                                data-confirm-tone="danger"
                                                data-confirm-ok="Xoá"
                                            >
                                                @csrf
                                                @method ('DELETE')
                                                <x-admin.delete-button />
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-admin.table>
                </div>
                <x-admin.pagination :paginator="$coupons" bordered />
            @endif
        </div>
    </div>
@endsection
```

## File: resources/views/admin/import_receipts/_form.blade.php
```php
@php
$r = $receipt ?? null;
$isDraft = ! $r || $r->isDraft();
$rawOldDetails = old('details');

if (is_array($rawOldDetails)) {
$variantMap = ($variants ?? collect())->keyBy('id');
$bootDetails = collect($rawOldDetails)->map(function ($row) use ($variantMap) {
$vid = (int) ($row['product_variant_id'] ?? 0);
$v = $variantMap->get($vid);
$prodName = $v?->product?->name ?? 'Biến thể #' . $vid;
$varName = $v?->name ?? '';

return [
'product_variant_id' => $vid,
'product_name' => $prodName,
'variant_name' => $varName,
'sku' => $v?->sku ?? '',
'quantity' => (int) ($row['quantity'] ?? 1),
'unit_cost' => (int) ($row['unit_cost'] ?? 0),
'discount_amount' => (int) ($row['discount_amount'] ?? 0),
'tax_rate' => array_key_exists('tax_rate', $row) && $row['tax_rate'] !== null && $row['tax_rate'] !== ''
? (string) $row['tax_rate']
: '',
];
})->values();
} else {
$bootDetails = collect($initialDetails ?? [])->values();
}
@endphp

@if ($errors->any())
<div class="mb-3 sm:mb-4 p-3 bg-red-50 border border-red-200 text-red-700 rounded-lg sm:rounded-xl text-xs sm:text-sm">
    <ul class="list-disc pl-5 space-y-1">
        @foreach ($errors->all() as $e)
        <li>{{ $e }}</li>
        @endforeach
    </ul>
</div>
@endif

<div x-data="importReceiptForm({
        products: @js($products ?? []),
        initialItems: @js($bootDetails),
        headerDiscount: @js((int) old('discount_amount', $r->discount_amount ?? 0)),
        headerShipping: @js((int) old('shipping_fee', $r->shipping_fee ?? 0)),
        warehouseId: @js((string) old('warehouse_id', $r->warehouse_id ?? '')),
    })" class="space-y-3 sm:space-y-6">
    {{-- 1. Thông tin phiếu nhập --}}
    <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4 space-y-3 sm:space-y-6">
        <h2 class="font-semibold text-gray-800 text-base sm:text-xl">Thông tin phiếu nhập</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
            <div>
                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="supplier_id">
                    Nhà cung cấp <span class="text-red-500">*</span>
                </x-admin.label>
                <x-admin.select name="supplier_id" id="supplier_id" :disabled="! $isDraft"
                    class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                    required>
                    <option value="">Chọn nhà cung cấp</option>
                    @foreach ($suppliers as $s)
                    <option value="{{ $s->id }}" @selected((string) old('supplier_id', $r->supplier_id ?? '') ===
                        (string) $s->id)>
                        {{ $s->name }}
                    </option>
                    @endforeach
                </x-admin.select>
                @error('supplier_id')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>

            <div>
                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="warehouse_id">
                    Kho nhập <span class="text-red-500">*</span>
                </x-admin.label>
                <x-admin.select name="warehouse_id" id="warehouse_id" x-model="warehouseId" :disabled="! $isDraft"
                    class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm"
                    required>
                    <option value="">Chọn kho nhập</option>
                    @foreach ($warehouses as $w)
                    <option value="{{ $w->id }}" @selected((string) old('warehouse_id', $r->warehouse_id ?? '') ===
                        (string) $w->id)>
                        {{ $w->name }}
                    </option>
                    @endforeach
                </x-admin.select>
                @error('warehouse_id')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-2 sm:gap-4 md:grid-cols-3">
            <div class="min-w-0">
                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="invoice_symbol">Ký hiệu hoá đơn</x-admin.label>
                <x-admin.input type="text" name="invoice_symbol" id="invoice_symbol" :disabled="! $isDraft"
                    value="{{ old('invoice_symbol', $r->invoice_symbol ?? '') }}" maxlength="20"
                    class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                @error('invoice_symbol')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>

            <div class="min-w-0">
                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="invoice_number">Số hoá đơn</x-admin.label>
                <x-admin.input type="text" name="invoice_number" id="invoice_number" :disabled="! $isDraft"
                    value="{{ old('invoice_number', $r->invoice_number ?? '') }}" maxlength="50"
                    class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                @error('invoice_number')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>

            <div class="min-w-0">
                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="invoice_date">Ngày hoá đơn</x-admin.label>
                <x-admin.input type="date" name="invoice_date" id="invoice_date" :disabled="! $isDraft"
                    value="{{ old('invoice_date', optional($r?->invoice_date)->format('Y-m-d')) }}"
                    class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                @error('invoice_date')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>
        </div>

        <div>
            <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="note">Ghi chú phiếu</x-admin.label>
            <x-admin.input type="text" name="note" id="note" :disabled="! $isDraft" value="{{ old('note', $r->note ?? '') }}"
                maxlength="2000"
                class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
            @error('note')
            <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
    </div>

    {{-- 2. Chọn sản phẩm để thêm biến thể --}}
    @if ($isDraft)
    <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4 space-y-3 sm:space-y-6">
        <div class="grid grid-cols-1 items-end gap-2 sm:grid-cols-[minmax(0,1fr)_auto] sm:gap-4">
            <div class="w-full md:min-w-[240px]">
                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="picker_product">
                    Chọn sản phẩm để lấy biến thể
                </x-admin.label>
                <x-admin.select id="picker_product" x-model="selectedProductId" @change="onProductChange()"
                    class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    <option value="">Chọn sản phẩm</option>
                    <template x-for="p in products" :key="p.id">
                        <option x-bind:value="String(p.id)" x-text="p.name"></option>
                    </template>
                </x-admin.select>
            </div>

            <div class="flex items-center gap-2" x-show="currentVariants.length > 0">
                <button type="button" @click="addSelectedVariants()"
                    class="inline-flex h-10 items-center justify-center gap-1.5 px-4 py-2 rounded-lg sm:rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 text-xs sm:text-sm w-full sm:w-auto">
                    <x-icon name="plus" />
                    Thêm biến thể đã chọn
                </button>
            </div>
        </div>

        <template x-if="selectedProductId && currentVariants.length === 0">
            <p class="text-gray-500 text-xs sm:text-sm">Sản phẩm này chưa có biến thể nào.</p>
        </template>

        <div class="overflow-visible bg-transparent" x-show="currentVariants.length > 0">
            <x-admin.table class="w-full text-left text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-gray-600 border-b">
                    <tr>
                        <th class="px-3 py-2 w-10"><x-admin.input type="checkbox" @change="toggleAllVariants()"
                                x-bind:checked="isAllVariantsSelected" class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600" /></th>
                        <th class="px-3 py-2">SKU</th>
                        <th class="px-3 py-2">Biến thể</th>
                        <th class="px-3 py-2 w-36 text-right">Tồn kho tại kho nhập</th>
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    <template x-for="v in currentVariants" :key="v.id">
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 hover:bg-gray-50">
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Chọn</span>
                                <x-admin.input type="checkbox" x-model="draftMap[v.id].selected"
                                    class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-xs sm:text-sm"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SKU</span><div x-text="v.sku"></div></td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Biến thể</span><div x-text="v.name || 'Mặc định'"></div></td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right font-medium"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tồn kho tại kho nhập</span><div x-text="stockOf(v.id)"></div></td>
                        </tr>
                    </template>
                </tbody>
            </x-admin.table>
        </div>
    </div>
    @endif

    {{-- 3. Danh sách dòng biến thể trong phiếu --}}
    <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4 space-y-3 sm:space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
            <h2 class="font-semibold text-gray-800 text-base sm:text-xl">
                Chi tiết hàng nhập (<span x-text="items.length"></span> dòng)
            </h2>
        </div>

        @error('details')
        <x-admin.error class="text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror
        @error('details.*')
        <x-admin.error class="text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
        @enderror

        <div class="overflow-visible bg-transparent">
            <x-admin.table class="w-full text-left text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-gray-600 border-b">
                    <tr>
                        <th class="px-3 py-2">Sản phẩm / Biến thể</th>
                        <th class="px-3 py-2">SKU</th>
                        <th class="px-3 py-2 w-28 text-right">SL *</th>
                        <th class="px-3 py-2 w-36 text-right">Đơn giá *</th>
                        <th class="px-3 py-2 w-32 text-right">Giảm dòng</th>
                        <th class="px-3 py-2 w-28">VAT</th>
                        <th class="px-3 py-2 w-36 text-right">Thành tiền</th>
                        @if ($isDraft)
                        <th class="px-3 py-2 w-16"></th>
                        @endif
                    </tr>
                </thead>
                <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                    <template x-for="(row, idx) in items" :key="row.product_variant_id">
                        <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 hover:bg-gray-50">
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm / Biến thể</span>
                                <div class="font-medium text-gray-900" x-text="row.product_name"></div>
                                <div class="text-gray-500 text-xs sm:text-sm" x-text="row.variant_name" x-show="row.variant_name">
                                </div>
                                <x-admin.input type="hidden" x-bind:name="`details[${idx}][product_variant_id]`"
                                    x-bind:value="row.product_variant_id" />
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-xs sm:text-sm"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SKU</span><div x-text="row.sku"></div></td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SL *</span>
                                <x-admin.input type="number" min="1" max="1000000" required :disabled="! $isDraft"
                                    x-bind:name="`details[${idx}][quantity]`" x-model.number="row.quantity"
                                    class="w-full border-gray-300 rounded-lg sm:rounded-xl text-right py-1 px-2 text-sm" />
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Đơn giá *</span>
                                <x-admin.input type="number" min="0" step="1" required :disabled="! $isDraft"
                                    x-bind:name="`details[${idx}][unit_cost]`" x-model="row.unit_cost"
                                    class="w-full border-gray-300 rounded-lg sm:rounded-xl text-right py-1 px-2 text-sm" />
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Giảm dòng</span>
                                <x-admin.input type="number" min="0" step="1" :disabled="! $isDraft"
                                    x-bind:name="`details[${idx}][discount_amount]`" x-model.number="row.discount_amount"
                                    class="w-full border-gray-300 rounded-lg sm:rounded-xl text-right py-1 px-2 text-sm" />
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">VAT</span>
                                <x-admin.select :disabled="! $isDraft" x-bind:name="`details[${idx}][tax_rate]`" x-model="row.tax_rate"
                                    class="w-full border-gray-300 rounded-lg sm:rounded-xl py-1 px-2 text-sm">
                                    <option value="">KCT</option>
                                    <option value="0">0%</option>
                                    <option value="5">5%</option>
                                    <option value="8">8%</option>
                                    <option value="10">10%</option>
                                </x-admin.select>
                            </td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right font-medium"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thành tiền</span><div x-text="formatMoney(lineTotal(row))"></div></td>
                            @if ($isDraft)
                            <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                                <x-admin.action-button type="button" @click="removeItem(idx)" label="Xoá" icon="delete" icon-only />
                            </div></td>
                            @endif
                        </tr>
                    </template>
                    <tr x-show="items.length === 0" class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td colspan="{{ $isDraft ? 8 : 7 }}" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-500 text-xs sm:text-sm">
                            Chưa có biến thể nào trong phiếu. Hãy chọn sản phẩm ở phía trên để thêm.
                        </td>
                    </tr>
                </tbody>
            </x-admin.table>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4 pt-2">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-2 sm:gap-4">
                <div>
                    <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="discount_amount">Giảm giá phiếu (đ)</x-admin.label>
                    <x-admin.input type="number" min="0" step="1" name="discount_amount" id="discount_amount" :disabled="!
                        $isDraft" x-model.number="headerDiscount"
                        class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                </div>

                <div>
                    <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="shipping_fee">Phí vận chuyển (đ)</x-admin.label>
                    <x-admin.input type="number" min="0" step="1" name="shipping_fee" id="shipping_fee" :disabled="! $isDraft"
                        x-model.number="headerShipping"
                        class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                </div>
            </div>

            <div class="bg-gray-50 rounded-lg sm:rounded-xl p-3 sm:p-4 space-y-1.5 text-xs sm:text-sm">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-gray-600">Tạm tính:</span>
                    <span class="font-medium" x-text="formatMoney(subtotal())"></span>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-gray-600">Giảm giá dòng:</span>
                    <span x-text="'-' + formatMoney(lineDiscountTotal())"></span>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-gray-600">Giảm giá phiếu:</span>
                    <span x-text="'-' + formatMoney(Math.max(0, Number(headerDiscount) || 0))"></span>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-gray-600">Phí vận chuyển:</span>
                    <span x-text="'+' + formatMoney(Math.max(0, Number(headerShipping) || 0))"></span>
                </div>
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-gray-600">VAT ước tính:</span>
                    <span x-text="'+' + formatMoney(estimatedTax())"></span>
                </div>
                <div class="flex pt-2 border-t font-semibold text-xs sm:text-sm flex-col sm:flex-row sm:items-center sm:justify-between">
                    <span>Tổng ước tính:</span>
                    <span x-text="formatMoney(estimatedTotal())"></span>
                </div>
            </div>
        </div>
    </div>

    {{-- Chỉ 1 bộ nút hành động ở cuối form --}}
    @if ($isDraft)
    <div class="flex items-center gap-2 sm:gap-3">
        <button type="submit" class="px-4 py-2 rounded-lg sm:rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
            Lưu phiếu nháp
        </button>
        <a href="{{ route('admin.import_receipts.index') }}"
            class="px-4 py-2 rounded-lg sm:rounded-xl border bg-white hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto">
            Huỷ
        </a>
    </div>
    @endif
</div>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('importReceiptForm', ({
            products,
            initialItems,
            headerDiscount,
            headerShipping,
            warehouseId,
        }) => ({
            products: products || [],
            selectedProductId: '',
            currentVariants: [],
            draftMap: {},
            items: initialItems || [],
            headerDiscount: Number(headerDiscount) || 0,
            headerShipping: Number(headerShipping) || 0,
            warehouseId: String(warehouseId || ''),

            stockOf(variantId) {
                if (!this.warehouseId) return 0;
                const all = this.products.flatMap(p => p.variants || []);
                const v = all.find(v => String(v.id) === String(variantId));
                if (!v || !v.stocks) return 0;
                return Number(v.stocks[this.warehouseId] || 0);
            },

            onProductChange() {
                const prod = this.products.find(p => String(p.id) === String(this.selectedProductId));
                this.currentVariants = prod ? prod.variants : [];
                const nextMap = {};
                this.currentVariants.forEach(v => {
                    nextMap[v.id] = { selected: false };
                });
                this.draftMap = nextMap;
            },

            toggleAllVariants() {
                const allSelected = this.currentVariants.length > 0 &&
                    this.currentVariants.every(v => !!this.draftMap[v.id]?.selected);
                this.currentVariants.forEach(v => {
                    if (this.draftMap[v.id]) {
                        this.draftMap[v.id].selected = !allSelected;
                    }
                });
            },

            addSelectedVariants() {
                const prod = this.products.find(p => String(p.id) === String(this.selectedProductId));
                const productName = prod ? prod.name : 'Sản phẩm';

                this.currentVariants.forEach(v => {
                    const draft = this.draftMap[v.id];
                    if (!draft || !draft.selected) return;

                    const existing = this.items.find(it => Number(it.product_variant_id) ===
                        Number(v.id));
                    if (existing) {
                        draft.selected = false;
                        return;
                    } else {
                        this.items.push({
                            product_variant_id: Number(v.id),
                            product_name: productName,
                            variant_name: v.name || '',
                            sku: v.sku || '',
                            quantity: 1,
                            unit_cost: Number(v.cost_price) || 0,
                            discount_amount: 0,
                            tax_rate: '',
                        });
                    }

                    draft.selected = false;
                });
            },

            removeItem(idx) {
                this.items.splice(idx, 1);
            },

            lineGross(row) {
                const qty = Math.max(0, Number(row.quantity) || 0);
                const cost = Math.max(0, Number(row.unit_cost) || 0);
                return qty * cost;
            },

            lineTaxable(row) {
                return Math.max(0, this.lineGross(row) - Math.max(0, Number(row.discount_amount) || 0));
            },

            lineTax(row) {
                if (row.tax_rate === '' || row.tax_rate === null || row.tax_rate === undefined) {
                    return 0;
                }
                const rate = Number(row.tax_rate) || 0;
                return Math.round(this.lineTaxable(row) * rate / 100);
            },

            lineTotal(row) {
                return this.lineTaxable(row) + this.lineTax(row);
            },

            subtotal() {
                return this.items.reduce((sum, r) => sum + this.lineGross(r), 0);
            },

            lineDiscountTotal() {
                return this.items.reduce((sum, r) => sum + Math.max(0, Number(r.discount_amount) || 0),
                    0);
            },

            estimatedTax() {
                return this.items.reduce((sum, r) => sum + this.lineTax(r), 0);
            },

            estimatedTotal() {
                const sub = this.subtotal();
                const lineDisc = this.lineDiscountTotal();
                const headDisc = Math.max(0, Number(this.headerDiscount) || 0);
                const ship = Math.max(0, Number(this.headerShipping) || 0);
                return Math.max(0, sub - lineDisc - headDisc) + ship + this.estimatedTax();
            },

            formatMoney(val) {
                return (Number(val) || 0).toLocaleString('vi-VN') + 'đ';
            },
            get isAllVariantsSelected() {
                return this.currentVariants.length > 0 &&
                    this.currentVariants.every(v => !!this.draftMap[v.id]?.selected);
            },
        }));
    });
</script>
```

## File: resources/views/admin/orders/show.blade.php
```php
{{-- Mẫu giao diện chi tiết đơn hàng trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Đơn ' . $order->order_number)
@section ('title', 'Chi tiết đơn hàng')

@section ('content')
{{-- ==================== HEADER ==================== --}}
<div class="mb-3 rounded-lg bg-white p-3 shadow-sm sm:mb-4 sm:rounded-xl sm:p-4">
    @php
    $statusColors = [
    'pending' => 'bg-yellow-300 text-ink',
    'confirmed' => 'bg-orange-100 text-orange-800',
    'shipping' => 'bg-orange-400 text-ink',
    'completed' => 'bg-neutral-800 text-white',
    'cancelled' => 'bg-red-600 text-white',
    ];
    $payColors = [
    'unpaid' => 'bg-white text-gray-600 ring-1 ring-inset ring-gray-300',
    'paid' => 'bg-white text-indigo-700 ring-1 ring-inset ring-indigo-600',
    'refunded' => 'bg-yellow-50 text-ink ring-1 ring-inset ring-yellow-500',
    ];
    @endphp

    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <h1 class="font-bold font-mono text-indigo-700 text-base sm:text-xl">
                {{ $order->order_number }}
            </h1>
            <p class="mt-1 text-xs text-gray-500 sm:text-sm">
                Đặt lúc {{ $order->created_at->format('d/m/Y H:i') }}
                @if ($order->placed_at)
                · Ghi nhận: {{ $order->placed_at->format('d/m/Y H:i') }}
                @endif
            </p>
        </div>
        <div class="hidden items-center gap-3 md:flex">
            <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank"
                class="text-xs text-indigo-600 hover:text-indigo-800 sm:text-sm">
                🖨 In hóa đơn
            </a>
            <x-admin.badge class="{{ $statusColors[$order->status] ?? 'bg-gray-100 text-gray-700' }}">
                {{ $statuses[$order->status] ?? $order->status }}
            </x-admin.badge>
            <x-admin.badge class="{{ $payColors[$order->payment_status] ?? 'bg-gray-100 text-gray-700' }}">
                {{ $paymentStatuses[$order->payment_status] ?? $order->payment_status }}
            </x-admin.badge>
            <x-admin.back-button :href="route('admin.orders.index')" />
        </div>
    </div>

    <div class="mt-3 grid w-full grid-cols-3 gap-2 md:hidden">
        <a href="{{ route('admin.orders.invoice', $order) }}" target="_blank"
            class="flex min-h-14 min-w-0 flex-col items-center justify-center gap-1 rounded-lg border border-gray-300 bg-white px-2 text-xs font-semibold text-gray-800 shadow-sm transition hover:border-indigo-400 hover:bg-indigo-50 hover:text-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500">
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"
                aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round"
                    d="M6 9V2h12v7M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2m-12 0h12v4H6v-4Z" />
            </svg>
            <span>In hóa đơn</span>
        </a>

        <a href="#order-status"
            class="flex min-h-14 min-w-0 flex-col items-center justify-center rounded-lg border px-2 py-2 text-center text-xs font-semibold shadow-sm {{ $statusColors[$order->status] ?? 'bg-gray-100 text-gray-700' }}">
            <span class="max-w-full truncate">{{ $statuses[$order->status] ?? $order->status }}</span>
        </a>

        <a href="#order-payment"
            class="flex min-h-14 min-w-0 flex-col items-center justify-center rounded-lg border px-2 py-2 text-center text-xs font-semibold shadow-sm {{ $payColors[$order->payment_status] ?? 'bg-gray-100 text-gray-700' }}">
            <span
                class="max-w-full truncate">{{ $paymentStatuses[$order->payment_status] ?? $order->payment_status }}</span>
        </a>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-2 sm:gap-4">
    {{-- ==================== CỘT TRÁI (2/3) ==================== --}}
    <div class="lg:col-span-2 space-y-3 sm:space-y-6">
        @if ($itemsMissingVariant->isNotEmpty())
        <div
            class="rounded-lg sm:rounded-xl border border-amber-300 bg-amber-50 p-3 sm:p-4 text-amber-900 text-xs sm:text-sm">
            <p class="font-semibold">
                Không thể giao đơn vì sản phẩm chưa được liên kết với biến thể hợp lệ để quản lý tồn kho:
            </p>
            <ul class="mt-1 list-inside list-disc">
                @foreach ($itemsMissingVariant as $productName)
                <li>{{ $productName }}</li>
                @endforeach
            </ul>
            <p class="mt-2">
                Đơn cần có biến thể hợp lệ được liên kết trước khi chọn kho xuất.
            </p>
        </div>
        @endif

        {{-- Thông tin khách hàng --}}
        <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
            <h2 class="mb-2 font-semibold sm:mb-3">Thông tin người nhận</h2>
            <dl class="grid grid-cols-2 gap-x-3 gap-y-2 text-xs sm:text-sm md:grid-cols-2 md:gap-x-6">
                <div>
                    <dt class="text-gray-500">Họ tên</dt>
                    <dd class="font-medium">
                        {{ $order->recipient_name }}
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-500">Số điện thoại</dt>
                    <dd class="font-medium">
                        {{ $order->recipient_phone }}
                    </dd>
                </div>
                <div class="block">
                    <dt class="text-gray-500">Email</dt>
                    <dd class="font-medium">
                        {{ $order->recipient_email ?? '-' }}
                    </dd>
                </div>
                <div class="block">
                    <dt class="text-gray-500">Tài khoản</dt>
                    <dd class="font-medium">
                        @if ($order->user)
                        {{ $order->user->full_name }}
                        <span class="text-gray-400">({{ $order->user->email }})</span>
                        @else
                        Khách vãng lai
                        @endif
                    </dd>
                </div>
                <div class="col-span-2 md:col-span-2">
                    <dt class="text-gray-500">Địa chỉ giao hàng</dt>
                    <dd class="font-medium">
                        {{ $order->shipping_address }}
                    </dd>
                </div>
                @if ($order->note)
                <div class="col-span-2 md:col-span-2">
                    <dt class="text-gray-500">Ghi chú</dt>
                    <dd class="italic text-gray-700">
                        {{ $order->note }}
                    </dd>
                </div>
                @endif
            </dl>
        </div>

        {{-- Sản phẩm --}}
        <div class="overflow-visible bg-transparent">
            <div class="px-1 py-2 sm:px-5 sm:py-4 md:border-b">
                <h2 class="font-semibold">
                    Sản phẩm ({{ $order->items->count() }})
                </h2>
            </div>
            <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
                <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                    <tr>
                        <th class="px-4 py-3 text-left">Sản phẩm</th>
                        <th class="px-4 py-3 text-left">SKU</th>
                        <th class="px-4 py-3 text-right">Đơn giá</th>
                        <th class="px-4 py-3 text-center">SL</th>
                        <th class="px-4 py-3 text-right">Thành tiền</th>
                    </tr>
                </thead>
                <tbody class="block space-y-2 p-0 md:space-y-0 md:p-0 md:table-row-group">
                    @foreach ($order->items as $item)
                    <tr
                        class="grid grid-cols-3 gap-x-2 gap-y-2 rounded-lg border border-gray-200 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                        <td
                            class="col-span-3 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm</span>
                            <div class="font-medium">
                                {{ $item->product_name }}
                            </div>
                            @if ($item->variant_name)
                            <div class="text-gray-500 text-xs sm:text-sm">
                                Phân loại: {{ $item->variant_name }}
                            </div>
                            @endif
                        </td>
                        <td
                            class="hidden md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-500 text-xs sm:text-sm">
                            <span class="mb-1 hidden text-gray-500 md:block text-xs sm:text-sm">SKU</span>
                            {{ $item->sku ?? '-' }}
                        </td>
                        <td
                            class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Đơn giá</span>
                            {{ number_format($item->unit_price, 0, ',', '.') }} ₫
                        </td>
                        <td
                            class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SL</span>
                            {{ $item->quantity }}
                        </td>
                        <td
                            class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right font-medium">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thành tiền</span>
                            {{ number_format($item->line_total, 0, ',', '.') }} ₫
                        </td>
                    </tr>
                    @endforeach
                </tbody>
                <tfoot
                    class="order-summary-tfoot block space-y-1 p-0 md:space-y-0 md:p-0 bg-gray-50 md:table-footer-group text-xs sm:text-sm">
                    <tr
                        class="flex items-center justify-between rounded-lg border border-gray-200 bg-white px-3 py-2 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:shadow-none">
                        <td colspan="4" class="hidden md:table-cell md:px-4 md:py-3 md:text-right text-gray-600">
                            Tạm tính:
                        </td>
                        <td
                            class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right">
                            <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tạm tính</span>
                            {{ number_format($order->subtotal, 0, ',', '.') }} ₫
                        </td>
                    </tr>
                    @if ($order->discount_amount > 0)
                    <tr
                        class="flex items-center justify-between rounded-lg border border-dashed border-gray-300 bg-white px-3 py-2 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:shadow-none">
                        <td colspan="4" class="hidden md:table-cell md:px-4 md:py-3 md:text-right text-red-600">
                            Giảm giá
                            @if ($order->coupon_code) ({{ $order->coupon_code }}) @endif
                            :
                        </td>
                        <td
                            class="flex w-full items-center justify-between px-0 py-0 text-red-600 md:table-cell md:w-auto md:px-4 md:py-3 md:text-right">
                            <span class="text-gray-500 md:hidden text-xs sm:text-sm">Giảm giá</span>
                            -{{ number_format($order->discount_amount, 0, ',', '.') }} ₫
                        </td>
                    </tr>
                    @endif
                    <tr
                        class="flex items-center justify-between rounded-lg border border-dashed border-gray-300 bg-white px-3 py-2 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:shadow-none">
                        <td colspan="4" class="hidden md:table-cell md:px-4 md:py-3 md:text-right text-gray-600">
                            Phí vận chuyển
                            @if ($order->shipping_rate_name)
                            <span class="text-xs sm:text-sm">({{ $order->shipping_rate_name }})</span>
                            @endif
                            :
                        </td>
                        <td
                            class="flex w-full items-center justify-between px-0 py-0 md:table-cell md:w-auto md:px-4 md:py-3 md:text-right">
                            <span class="text-gray-500 md:hidden text-xs sm:text-sm">Phí vận chuyển</span>
                            {{ number_format($order->shipping_fee, 0, ',', '.') }} ₫
                        </td>
                    </tr>
                    <tr
                        class="flex items-center justify-between rounded-lg border border-dashed border-gray-300 bg-white px-3 py-2 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:shadow-none md:border-t">
                        <td colspan="4" class="hidden md:table-cell md:px-4 md:py-3 md:text-right font-semibold">
                            Phí vận chuyển
                        </td>
                        <td
                            class="flex w-full items-center justify-between px-0 py-0 font-bold text-indigo-700 text-xs sm:text-sm md:table-cell md:w-auto md:px-4 md:py-3 md:text-right">
                            <span class="text-gray-500 md:hidden text-xs sm:text-sm">Tổng cộng</span>
                            {{ number_format($order->total, 0, ',', '.') }} ₫
                        </td>
                    </tr>
                </tfoot>
            </x-admin.table>
        </div>

        {{-- Vận chuyển + thanh toán --}}
        <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
            <h2 class="font-semibold mb-3">Vận chuyển & Thanh toán</h2>
            <dl class="grid grid-cols-2 gap-x-3 gap-y-2 text-xs sm:text-sm md:grid-cols-2 md:gap-x-6">
                <div>
                    <dt class="text-gray-500">Khu vực</dt>
                    <dd class="font-medium">
                        {{ $order->shippingZone?->name ?? '-' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-500">Phương thức vận chuyển</dt>
                    <dd class="font-medium">
                        {{ $order->shipping_rate_name ?? '-' }}
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-500">Phương thức thanh toán</dt>
                    <dd class="font-medium uppercase">
                        {{ $order->payment_method }}
                    </dd>
                </div>
                <div>
                    <dt class="text-gray-500">Trạng thái thanh toán</dt>
                    <dd class="font-medium">
                        {{ $paymentStatuses[$order->payment_status] ?? $order->payment_status }}
                    </dd>
                </div>
            </dl>
        </div>
    </div>

    {{-- ==================== CỘT PHẢI (1/3) ==================== --}}
    <div class="space-y-3 sm:space-y-6">
        {{-- Form đổi trạng thái --}}
        <div id="order-status" class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4 scroll-mt-16">
            <h2 class="font-semibold mb-3">Cập nhật trạng thái</h2>
            <form method="POST" action="{{ route('admin.orders.updateStatus', $order) }}"
                x-data="{ toStatus: @js(old('to_status', $order->status)) }">
                @csrf
                @method ('PATCH')

                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Trạng thái mới</x-admin.label>
                <x-admin.select name="to_status" x-model="toStatus"
                    class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 mb-3 text-sm">
                    @foreach ($availableStatuses as $key => $label)
                    <option value="{{ $key }}" @selected ($order->status === $key)
                        >
                        {{ $label }}
                        @if ($order->status === $key) (hiện tại)@endif
                    </option>
                    @endforeach
                </x-admin.select>
                @error ('to_status')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
                <p class="mb-3 hidden text-gray-500 text-xs sm:text-sm md:block">
                    Trạng thái đơn hàng phải đi theo thứ tự: Chờ xử lý → Đã xác nhận → Đang giao → Hoàn thành. Có thể
                    hủy đơn ở bất kỳ bước nào.
                </p>

                <div x-show="toStatus === 'shipping'" x-cloak class="mb-3" style="display: none">
                    <x-admin.label for="warehouse-id" class="block font-medium mb-1 text-xs sm:text-sm">Kho xuất hàng
                    </x-admin.label>
                    <x-admin.select id="warehouse-id" name="warehouse_id"
                        x-bind:required="toStatus === 'shipping' && @js($order->status !== 'shipping')"
                        class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 text-sm">
                        <option value="">Chọn kho</option>
                        @foreach ($warehouses as $warehouse)
                        <option value="{{ $warehouse->id }}" @selected ((string) old('warehouse_id')===(string)
                            $warehouse->id)
                            >
                            {{ $warehouse->name }} ({{ $warehouse->code }})
                        </option>
                        @endforeach
                    </x-admin.select>
                    @if ($warehouses->isEmpty())
                    <p class="text-red-600 mt-1 text-xs sm:text-sm">
                        Chưa có kho nào đang hoạt động.
                    </p>
                    @endif
                    @error ('warehouse_id')
                    <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                    @enderror
                </div>

                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Ghi chú (tuỳ chọn)</x-admin.label>
                <textarea name="note" rows="3" maxlength="500"
                    class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 mb-3 text-sm"
                    placeholder="VD: Đã gọi xác nhận với khách...">{{ old('note') }}</textarea>
                @error ('note')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror

                <button type="submit"
                    class="w-full px-3 py-2 rounded-lg sm:rounded-xl bg-indigo-600 text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 sm:w-auto">
                    Cập nhật
                </button>
            </form>
        </div>

        {{-- Form đổi payment status --}}
        <div id="order-payment" class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4 scroll-mt-16">
            <h2 class="font-semibold mb-3">Cập nhật thanh toán</h2>
            @can('order.refund')
            <form method="POST" action="{{ route('admin.orders.updatePaymentStatus', $order) }}">
                @csrf
                @method ('PATCH')

                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Trạng thái thanh toán</x-admin.label>
                <x-admin.select name="payment_status"
                    class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 mb-3 text-sm">
                    @foreach ($paymentStatuses as $key => $label)
                    <option value="{{ $key }}" @disabled ($key==='refunded' && $order->payment_status === 'unpaid')
                        @selected ($order->payment_status === $key)
                        >
                        {{ $label }}
                        @if ($order->payment_status === $key)
                        (hiện tại)
                        @endif
                    </option>
                    @endforeach
                </x-admin.select>
                @error ('payment_status')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror

                <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm">Ghi chú (tuỳ chọn)</x-admin.label>
                <textarea name="note" rows="2" maxlength="500"
                    class="w-full border rounded-lg sm:rounded-xl px-2 py-1.5 mb-3 text-sm"
                    placeholder="VD: Đã nhận tiền COD từ shipper...">{{ old('note') }}</textarea>
                @error ('note')
                <x-admin.error class="text-red-600 mt-1 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror

                <button type="submit"
                    class="w-full px-3 py-2 rounded-lg sm:rounded-xl bg-green-600 text-white hover:bg-green-700 text-xs sm:text-sm min-h-10 sm:w-auto">
                    Cập nhật thanh toán
                </button>
            </form>
            @else
            <div class="text-gray-500 italic text-xs sm:text-sm">
                Chỉ admin có quyền đổi trạng thái thanh toán.<br />
                Hiện tại:
                <strong
                    class="not-italic text-gray-800">{{ $paymentStatuses[$order->payment_status] ?? $order->payment_status }}</strong>
            </div>
            @endcan
        </div>

        {{-- Timeline status --}}
        <div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4">
            <h2 class="font-semibold mb-3">Lịch sử trạng thái</h2>
            <ol class="relative border-l border-gray-200 ml-2 space-y-3 sm:space-y-6">
                @forelse ($order->statusHistory as $h)
                @php $isPayment = str_starts_with($h->note ?? '', '[Payment]'); @endphp
                <li class="ml-4">
                    <span
                        class="absolute -left-1.5 mt-1.5 w-3 h-3 rounded-full {{ $isPayment ? 'bg-green-500' : 'bg-indigo-500' }}"></span>
                    <div class="text-xs sm:text-sm">
                        @if ($isPayment)
                        <div class="font-medium text-green-700">
                            💳 Thanh toán
                        </div>
                        @else
                        <div class="font-medium">
                            @if ($h->from_status)
                            <span>{{ $statuses[$h->from_status] ?? $h->from_status }}</span>
                            <x-icons.arrow direction="right" class="inline-block align-middle" />
                            @endif
                            <span class="text-indigo-700">{{ $statuses[$h->to_status] ?? $h->to_status }}</span>
                        </div>
                        @endif
                        <div class="text-gray-500 text-xs sm:text-sm">
                            {{ $h->created_at->format('d/m/Y H:i') }}
                            @if ($h->changedBy)
                            · {{ $h->changedBy->full_name }}
                            @endif
                        </div>
                        @if ($h->note)
                        <div
                            class="mt-1 {{ $isPayment ? 'text-green-700' : 'italic text-gray-600' }} text-xs sm:text-sm">
                            {{ $isPayment ? substr($h->note, 10) : $h->note }}
                        </div>
                        @endif
                    </div>
                </li>
                @empty
                <li class="ml-4 text-gray-400 text-xs sm:text-sm">
                    Chưa có lịch sử.
                </li>
                @endforelse
            </ol>
        </div>
    </div>
</div>

@endsection
```

## File: resources/views/admin/pages/index.blade.php
```php
{{-- Mẫu giao diện danh sách trang tĩnh trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Trang tĩnh')
@section ('page_title', 'Quản lý trang tĩnh')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    {{-- Header + nút thêm --}}
    <x-admin.list-page-header title="Danh sách trang tĩnh" :count="$pages->total()"
        :create-href="route('admin.pages.create')" create-label="Thêm trang" />

    {{-- Filter --}}
    <form method="GET" class="bg-white rounded-lg sm:rounded-xl shadow p-3 sm:p-4 flex items-end gap-2 sm:gap-3 flex-col md:flex-row md:flex-wrap">
        <div class="flex-1 md:min-w-[220px] w-full">
            <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input type="text" name="q" value="{{ request('q') }}" placeholder="Tiêu đề hoặc slug..."
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
        </div>
        <div>
            <x-admin.label class="block font-medium text-gray-600 mb-1 text-xs sm:text-sm">Trạng thái</x-admin.label>
            <x-admin.select name="status" class="rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                <option value="">Tất cả</option>
                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>
                    Đang hiển thị
                </option>
                <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>
                    Đang ẩn
                </option>
            </x-admin.select>
        </div>
        <button type="submit" class="px-4 py-2 rounded-lg sm:rounded-xl bg-gray-800 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
            Lọc
        </button>
        @if (request()->hasAny(['q', 'status']))
        <a href="{{ route('admin.pages.index') }}"
            class="px-4 py-2 rounded-lg sm:rounded-xl border border-gray-300 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto">
            Xoá lọc
        </a>
        @endif
    </form>

    {{-- Table --}}
    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 text-gray-600 uppercase text-xs sm:text-sm">
                <tr>
                    <th class="px-4 py-3 text-left">ID</th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Tiêu đề" :column="1" /></th>
                    <th class="px-4 py-3 text-left">Slug</th>
                    <th class="px-4 py-3 text-center"><x-admin.sort-button label="Trạng thái" :column="3" /></th>
                    <th class="px-4 py-3 text-center"><x-admin.sort-button label="Footer" :column="4" /></th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Cập nhật" :column="5" /></th>
                    <th class="px-4 py-3 text-right">Hành động</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 divide-gray-100 md:table-row-group">
                @forelse ($pages as $page)
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 hover:bg-gray-50">
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">ID</span>
                        #{{ $page->id }}
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium text-gray-800"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tiêu đề</span>
                        {{ $page->title }}
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-600 text-xs sm:text-sm"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Slug</span>
                        /page/{{ $page->slug }}
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        @if ($page->is_active)
                        <x-admin.badge class="bg-orange-100 text-orange-800">
                            Hiển thị
                        </x-admin.badge>
                        @else
                        <x-admin.badge class="bg-gray-200 text-gray-600">
                            Đang ẩn
                        </x-admin.badge>
                        @endif
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Footer</span>
                        @if ($page->show_in_footer)
                        <x-admin.badge class="bg-yellow-300 text-ink">
                            Footer #{{ $page->footer_sort }}
                        </x-admin.badge>
                        @else
                        <span class="text-gray-300 text-xs sm:text-sm">-</span>
                        @endif
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500 text-xs sm:text-sm"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Cập nhật</span>
                        {{ $page->updated_at->format('d/m/Y H:i') }}
                    </td>
                    <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                        <div class="inline-flex items-center gap-2">
                            <x-admin.action-button :href="route('page.show', $page)" target="_blank" label="Xem"
                                icon="view" icon-only />
                            <x-admin.edit-link :href="route('admin.pages.edit', $page)" icon-only />
                            <form method="POST" action="{{ route('admin.pages.destroy', $page) }}"
                                data-confirm="Xoá trang &quot;{{ $page->title }}&quot;?" data-confirm-tone="danger" data-confirm-ok="Xoá" class="inline">
                                @csrf
                                @method ('DELETE')
                                <x-admin.delete-button icon-only />
                            </form>
                        </div>
                    </div></td>
                </tr>
                @empty
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td colspan="7" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-500 text-xs sm:text-sm">
                        Chưa có trang nào.
                        <div class="mt-2">
                            <x-admin.create-button :href="route('admin.pages.create')" label="Thêm trang đầu tiên" />
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </x-admin.table>
    </div>

    {{-- Pagination --}}
    @if ($pages->hasPages())
    <x-admin.pagination :paginator="$pages" />
    @endif
</div>
@endsection
```

## File: resources/views/admin/products/index.blade.php
```php
{{-- Mẫu giao diện danh sách sản phẩm trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('page_title', 'Sản phẩm')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách sản phẩm" :count="$products->total()"
        :create-href="route('admin.products.create')" create-label="Thêm sản phẩm" />

    <form method="GET" action="{{ route('admin.products.index') }}"
        class="flex items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow flex-col md:flex-row md:flex-wrap">
        <div class="md:min-w-[220px] w-full flex-1">
            <x-admin.label for="product-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input id="product-search" name="q" value="{{ request('q') }}" placeholder="Tên hoặc SKU..."
                class="w-full rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
        </div>
        <div>
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Danh mục</x-admin.label>
            <x-admin.select name="category_id" class="rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 w-full md:w-60 text-sm">
                <option value="">Tất cả</option>
                @foreach ($categories as $c)
                <option value="{{ $c->id }}" @selected (request('category_id')==$c->id)
                    >
                    {{ $c->display_name }}
                </option>
                @endforeach
            </x-admin.select>
        </div>
        <div>
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Trạng thái</x-admin.label>
            <x-admin.select name="status" class="rounded-lg sm:rounded-xl border-gray-300 px-3 py-2 w-full md:w-60 text-sm">
                <option value="">Tất cả</option>
                @foreach (['draft' => 'Nháp', 'active' => 'Đang bán', 'inactive' => 'Ẩn'] as $k => $v)
                <option value="{{ $k }}" @selected (request('status')===$k)>
                    {{ $v }}
                </option>
                @endforeach
            </x-admin.select>
        </div>
        <button type="submit" class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
            Lọc
        </button>
        @if (request()->hasAny(['q', 'category_id', 'status']))
        <a href="{{ route('admin.products.index') }}"
            class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto">Xoá lọc</a>
        @endif
    </form>

    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left">Ảnh</th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Tên / SKU" :column="1" /></th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Danh mục" :column="2" /></th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Thương hiệu" :column="3" /></th>
                    <th class="px-4 py-3 text-right"><x-admin.sort-button label="Giá" :column="4" /></th>
                    <th class="px-4 py-3 text-center"><x-admin.sort-button label="Trạng thái" :column="5" /></th>
                    <th class="px-4 py-3 text-right">Hành động</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                @forelse ($products as $p)
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Ảnh</span>
                        @if ($p->thumbnail)
                        <img src="{{ $p->thumbnail }}" class="h-12 w-12 object-cover rounded-lg sm:rounded-xl" />
                        @else
                        <div class="h-12 w-12 bg-gray-100 rounded-lg sm:rounded-xl"></div>
                        @endif
                    </td>
                    <td data-sort-value="{{ $p->name }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên / SKU</span>
                        <div class="font-medium">{{ $p->name }}</div>
                        <div class="text-gray-500 text-xs sm:text-sm">
                            {{ $p->sku }}
                        </div>
                    </td>
                    <td data-sort-value="{{ $p->category?->name ?? '-' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Danh mục</span>
                        {{ $p->category?->name ?? '-' }}
                    </td>
                    <td data-sort-value="{{ $p->brand?->name ?? '-' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Thương hiệu</span>
                        {{ $p->brand?->name ?? '-' }}
                    </td>
                    <td data-sort-value="{{ $p->is_on_sale ? $p->sale_price : $p->price }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Giá</span>
                        @if ($p->is_on_sale)
                        <div class="line-through text-gray-400 text-xs sm:text-sm">
                            {{ number_format($p->price) }}đ
                        </div>
                        <div class="text-red-600 font-semibold">
                            {{ number_format($p->sale_price) }}đ
                        </div>
                        @else
                        <div class="font-semibold">
                            {{ number_format($p->price) }}đ
                        </div>
                        @endif
                    </td>
                    <td data-sort-value="{{ $p->status }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        @php
                        $map = ['draft'=>'bg-gray-200 text-gray-700','active'=>'bg-orange-100 text-orange-800','inactive'=>'bg-yellow-300 text-ink'];
                        @endphp
                        <x-admin.badge class="{{ $map[$p->status] }}">{{ $p->status }}</x-admin.badge>
                    </td>
                    <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                        <x-admin.edit-link :href="route('admin.products.edit', $p)" icon-only />
                        <form method="POST" action="{{ route('admin.products.destroy', $p) }}" class="inline"
                            data-confirm="Xoá sản phẩm này?" data-confirm-tone="danger" data-confirm-ok="Xoá">
                            @csrf
                            @method ('DELETE')
                            <x-admin.delete-button icon-only />
                        </form>
                    </div></td>
                </tr>
                @empty
                <x-admin.table-empty-row colspan="7" message="Không có sản phẩm." />
                @endforelse
            </tbody>
        </x-admin.table>
    </div>

    @if ($products->hasPages())
    <x-admin.pagination :paginator="$products" />
    @endif
</div>
@endsection
```

## File: resources/views/admin/warehouses/index.blade.php
```php
{{-- Mẫu giao diện danh sách kho hàng trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Kho hàng')
@section ('page_title', 'Kho hàng')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách kho hàng" :count="$warehouses->total()"
        :create-href="route('admin.warehouses.create')" create-label="Thêm kho" />

    <form method="GET" action="{{ route('admin.warehouses.index') }}"
        class="flex items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow flex-col md:flex-row md:flex-wrap">
        <div class="md:min-w-[220px] w-full flex-1">
            <x-admin.label for="warehouse-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input id="warehouse-search" type="text" name="q" value="{{ $keyword }}" placeholder="Tên hoặc mã kho..."
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
        </div>
        <button type="submit" class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
            Tìm
        </button>
        @if ($keyword !== '')
        <a href="{{ route('admin.warehouses.index') }}"
            class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto">Xoá lọc</a>
        @endif
    </form>

    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left">Mã</th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Tên kho" :column="1" /></th>
                    <th class="px-4 py-3 text-left">Điện thoại</th>
                    <th class="px-4 py-3 text-left">Địa chỉ</th>
                    <th class="px-4 py-3 text-center"><x-admin.sort-button label="Số SP" :column="4" /></th>
                    <th class="px-4 py-3 text-center"><x-admin.sort-button label="Trạng thái" :column="5" /></th>
                    <th class="px-4 py-3 text-right">Hành động</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                @forelse ($warehouses as $w)
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-mono text-gray-700"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Mã</span>
                        {{ $w->code }}
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tên kho</span>
                        {{ $w->name }}
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Điện thoại</span>
                        {{ $w->phone ?: '-' }}
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600 md:max-w-xs md:truncate" title="{{ $w->address }}"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Địa chỉ</span>
                        {{ $w->address ?: '-' }}
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Số SP</span>
                        {{ $w->inventories_count }}
                    </td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        <span
                            class="px-2 py-0.5 rounded-lg sm:rounded-xl {{ $w->is_active ? 'bg-orange-100 text-orange-800' : 'bg-gray-200 text-gray-600' }} text-xs sm:text-sm">
                            {{ $w->is_active ? 'Hoạt động' : 'Tạm dừng' }}
                        </span>
                    </td>
                    <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right md:whitespace-nowrap"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                        <x-admin.edit-link :href="route('admin.warehouses.edit', $w)" icon-only />
                        <form method="POST" action="{{ route('admin.warehouses.destroy', $w) }}"
                            class="inline-block ml-3" data-confirm="Xoá kho này?" data-confirm-tone="danger" data-confirm-ok="Xoá">
                            @csrf
                            @method ('DELETE')
                            <x-admin.delete-button icon-only />
                        </form>
                    </div></td>
                </tr>
                @empty
                <x-admin.table-empty-row colspan="7" message="Chưa có kho nào." />
                @endforelse
            </tbody>
        </x-admin.table>
    </div>
    @if ($warehouses->hasPages())
    <x-admin.pagination :paginator="$warehouses" />
    @endif
</div>
@endsection
```

## File: resources/views/admin/dashboard.blade.php
```php
@extends('layouts.admin')

@section('content')
{{-- Header --}}
<div class="mb-3 flex flex-col gap-2 sm:mb-6 sm:gap-4 md:flex-row md:items-center md:justify-between">
    <h1 class="font-bold text-lg sm:text-2xl text-gray-900">Bảng điều khiển Admin</h1>
    <p class="text-gray-700 text-xs sm:text-sm">
        Xin chào, <span class="font-medium">{{ Auth::user()->full_name }}</span> - Vai trò:
        {{ Auth::user()->getRoleNames()->implode(', ') }}
    </p>
</div>

{{-- ===== BỘ LỌC ===== --}}
<form method="GET"
    class="mb-3 flex flex-col items-stretch gap-3 rounded-lg sm:rounded-xl bg-white px-3 py-3 shadow-sm sm:mb-6 sm:px-4 md:flex-row md:flex-wrap md:items-center">
    <x-admin.input type="hidden" name="period" value="custom" />

    <x-admin.date-filter-field label="Từ ngày" name="from" value="{{ $startDate->format('Y-m-d') }}" />

    <x-admin.date-filter-field label="Đến ngày" name="to" value="{{ $endDate->format('Y-m-d') }}" />

    <button
        class="h-10 w-full rounded-lg sm:rounded-xl bg-gray-900 px-5 font-medium text-white md:w-auto text-xs sm:text-sm min-h-10 sm:w-auto hover:bg-gray-800 transition-colors">Lọc</button>

    <div class="flex w-full flex-col gap-2 md:ml-auto md:w-auto md:flex-row">
        <x-admin.filter-button href="{{ route('admin.dashboard', ['period' => 'this_month']) }}"
            :active="$period === 'this_month'">Tháng này</x-admin.filter-button>
        <x-admin.filter-button href="{{ route('admin.dashboard', ['period' => 'last_month']) }}"
            :active="$period === 'last_month'">Tháng trước</x-admin.filter-button>
        <x-admin.filter-button href="{{ route('admin.dashboard', ['period' => 'this_year']) }}"
            :active="$period === 'this_year'">Năm nay</x-admin.filter-button>
    </div>

    <span class="w-full text-gray-600 md:ml-2 md:w-auto text-xs sm:text-sm">Đang xem: <span
            class="font-medium">{{ $startDate->format('d/m/Y') }} - {{ $endDate->format('d/m/Y') }}</span></span>
</form>

{{-- ===== KPI ===== --}}
<div class="mb-3 grid grid-cols-2 gap-2 sm:mb-6 md:grid-cols-3 lg:grid-cols-6 lg:gap-4">
    <x-admin.kpi-card title="Doanh thu" value="{{ number_format($totalRevenue) }} ₫" accentColor="bg-orange-600"
        valueColor="text-orange-900" description="Hoàn thành + đã thanh toán" />

    <x-admin.kpi-card title="Giá vốn" value="{{ number_format($totalCogs) }} ₫"
        description="Giá nhập bình quân từ phiếu nhập" accentColor="bg-rose-600" valueColor="text-rose-900" />

    <x-admin.kpi-card title="Lợi nhuận" value="{{ number_format($totalProfit) }} ₫" description="Doanh thu - Giá vốn"
        accentColor="bg-amber-500" valueColor="{{ $totalProfit >= 0 ? 'text-amber-900' : 'text-red-700' }}" />

    <x-admin.kpi-card title="Tổng đơn hàng" value="{{ number_format($totalOrders) }}"
        description="Hoàn thành + đã thanh toán" accentColor="bg-gray-700" valueColor="text-gray-900" />

    <x-admin.kpi-card title="Người dùng mới" value="{{ number_format($totalUsers) }}" description="Trong kỳ đang xem"
        accentColor="bg-gray-500" valueColor="text-gray-800" />

    <x-admin.kpi-card title="Sản phẩm đã bán" value="{{ number_format($totalProductsSold) }}"
        description="Tổng số lượng bán ra" accentColor="bg-gray-400" valueColor="text-gray-800" />
</div>

{{-- ===== 4 BIỂU ĐỒ ===== --}}
<div class="mb-3 grid grid-cols-1 gap-2 sm:mb-6 sm:gap-4 lg:grid-cols-2">
    <x-admin.chart-card title="Doanh thu trong kỳ">
        <canvas id="revenueChart" data-labels='@json($revenueLabels)' data-values='@json($revenueData)'
            data-profit='@json($profitData)'></canvas>
    </x-admin.chart-card>

    <x-admin.chart-card title="Đơn theo trạng thái">
        <canvas id="statusChart" data-labels='@json($statusLabels)' data-values='@json($statusData)'></canvas>
    </x-admin.chart-card>

    <x-admin.chart-card title="Top 5 sản phẩm bán chạy" height="260px">
        <canvas id="topProductsChart" data-labels='@json($topProductsLabels)'
            data-values='@json($topProductsData)'></canvas>
    </x-admin.chart-card>

    <x-admin.chart-card title="Người dùng mới trong kỳ" height="260px">
        <canvas id="newUsersChart" data-labels='@json($userLabels)' data-values='@json($userData)'></canvas>
    </x-admin.chart-card>
</div>

{{-- ===== LOW STOCK ===== --}}
<div class="bg-transparent p-0 shadow-none">
    <h2 class="mb-3 flex items-center gap-2 font-semibold text-gray-900 text-base sm:text-xl">
        <x-icon name="warning" class="h-5 w-5 sm:h-6 sm:w-6 text-yellow-600" /> Sản phẩm sắp hết hàng
    </h2>
    @if ($lowStocks->isEmpty())
    <p class="text-gray-600 text-xs sm:text-sm">Không có sản phẩm nào sắp hết hàng.</p>
    @else
    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full text-xs sm:text-sm">
            <thead
                class="hidden md:table-header-group bg-gray-50 text-left uppercase text-gray-700 text-xs sm:text-sm font-semibold">
                <tr>
                    <th class="px-4 py-3">
                        <x-admin.sort-button label="Sản phẩm" :column="0" />
                    </th>
                    <th class="px-4 py-3">Phân loại</th>
                    <th class="px-4 py-3">Kho</th>
                    <th class="px-4 py-3 text-right">Tồn</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group text-xs sm:text-sm">
                @foreach ($lowStocks as $inv)
                <tr
                    class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0 md:shadow-none">
                    <td data-sort-value="{{ $inv->variant?->product?->name ?? '(đã xoá)' }}"
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium text-gray-900">
                        <span class="mb-1 block text-gray-600 md:hidden text-xs sm:text-sm font-normal">Sản phẩm</span>
                        {{ $inv->variant?->product?->name ?? '(đã xoá)' }}
                    </td>
                    <td
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-700">
                        <span class="mb-1 block text-gray-600 md:hidden text-xs sm:text-sm">Phân loại</span>
                        {{ $inv->variant?->display_name }}
                    </td>
                    <td
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-700">
                        <span class="mb-1 block text-gray-600 md:hidden text-xs sm:text-sm">Kho</span>
                        {{ $inv->warehouse?->name }}
                    </td>
                    <td
                        class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-semibold text-red-700 md:text-right">
                        <span class="mb-1 block font-normal text-gray-600 md:hidden text-xs sm:text-sm">Tồn</span>
                        {{ $inv->quantity }}
                    </td>
                </tr>
                @endforeach
            </tbody>
        </x-admin.table>
    </div>
    @endif
</div>

{{-- ===== Chart.js ===== --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function() {
        const readData = (id) => {
            const el = document.getElementById(id);
            if (!el) return null;
            return {
                el,
                labels: JSON.parse(el.dataset.labels || '[]'),
                values: JSON.parse(el.dataset.values || '[]'),
                profit: JSON.parse(el.dataset.profit || '[]'),
            };
        };

        const rev = readData('revenueChart');
        if (rev) {
            new Chart(rev.el, {
                type: 'line',
                data: {
                    labels: rev.labels,
                    datasets: [{
                            label: 'Doanh thu (₫)',
                            data: rev.values,
                            borderColor: 'rgb(194,65,12)',
                            backgroundColor: 'rgba(194,65,12,0.1)',
                            fill: true,
                            tension: 0.3
                        },
                        {
                            label: 'Lợi nhuận (₫)',
                            data: rev.profit,
                            borderColor: 'rgb(23,23,23)',
                            backgroundColor: 'rgba(23,23,23,0.1)',
                            fill: true,
                            tension: 0.3
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true,
                            position: 'bottom'
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                callback: (v) => Number(v).toLocaleString('vi-VN')
                            }
                        }
                    },
                },
            });
        }

        const st = readData('statusChart');
        if (st) {
            new Chart(st.el, {
                type: 'doughnut',
                data: {
                    labels: st.labels,
                    datasets: [{
                        data: st.values,
                        backgroundColor: ['#ffedd5', '#fdba74', '#f97316', '#c2410c', '#7c2d12'],
                        borderColor: '#ffffff',
                        borderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                },
            });
        }

        const tp = readData('topProductsChart');
        if (tp) {
            // Lấy context của canvas để tạo gradient
            const ctx = tp.el.getContext('2d');
            // Tạo gradient ngang (từ trái sang phải)
            const gradient = ctx.createLinearGradient(0, 0, 400, 0);
            gradient.addColorStop(0, '#fb923c'); // Màu cam nhạt (đầu cột)
            gradient.addColorStop(1, '#c2410c'); // Màu cam đậm (cuối   cột)
            new Chart(tp.el, {
                type: 'bar',
                data: {
                    labels: tp.labels,
                    datasets: [{
                        label: 'Số lượng bán',
                        data: tp.values,
                        backgroundColor: gradient,
                        borderRadius: 4,
                        maxBarThickness: 28
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        },
                        tooltip: {
                            callbacks: {
                                title: (items) => tp.labels[items[0].dataIndex]
                            }
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        },
                        y: {
                            ticks: {
                                callback(value) {
                                    const label = this.getLabelForValue(value);
                                    return label.length > 22 ? label.slice(0, 21) + '…' : label;
                                }
                            }
                        }
                    }
                },
            });
        }

        const nu = readData('newUsersChart');
        if (nu) {
            new Chart(nu.el, {
                type: 'line',
                data: {
                    labels: nu.labels,
                    datasets: [{
                        label: 'Người dùng mới',
                        data: nu.values,
                        borderColor: 'rgb(23,23,23)',
                        backgroundColor: 'rgba(23,23,23,0.1)',
                        fill: true,
                        tension: 0.3
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                precision: 0
                            }
                        }
                    }
                },
            });
        }
    })();
</script>
@endsection
```

## File: resources/views/admin/inventories/index.blade.php
```php
{{-- Mẫu giao diện danh sách tồn kho trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Tồn kho')
@section ('page_title', 'Tồn kho')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <x-admin.list-page-header title="Danh sách tồn kho" :count="$inventories->total()"
        :create-href="route('admin.inventories.create')" create-label="Thêm nhập / xuất kho" />

    <form method="GET" action="{{ route('admin.inventories.index') }}"
        class="flex items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow flex-col md:flex-row md:flex-wrap">
        <div>
            <x-admin.label class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Kho hàng</x-admin.label>
            <x-admin.select name="warehouse_id" class="rounded-lg sm:rounded-xl border-gray-300 text-sm">
                <option value="">Tất cả kho</option>
                @foreach ($warehouses as $w)
                <option value="{{ $w->id }}" @selected ((string) $warehouseId===(string) $w->id)
                    >
                    {{ $w->code }} - {{ $w->name }}
                </option>
                @endforeach
            </x-admin.select>
        </div>
        <div class="md:min-w-[220px] w-full flex-1">
            <x-admin.label for="inventory-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input id="inventory-search" type="text" name="q" value="{{ $keyword }}"
                placeholder="SKU hoặc tên sản phẩm..."
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
        </div>
        <button type="submit" class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
            Lọc
        </button>
        @if ($keyword !== '' || $warehouseId)
        <a href="{{ route('admin.inventories.index') }}"
            class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm inline-flex min-h-10 w-full items-center justify-center sm:w-auto">Xoá lọc</a>
        @endif
    </form>

    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Kho" :column="0" /></th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="SKU" :column="1" /></th>
                    <th class="px-4 py-3 text-left">Hình ảnh</th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Sản phẩm" :column="3" /></th>
                    <th class="px-4 py-3 text-center"><x-admin.sort-button label="Tồn" :column="4" /></th>
                    <th class="px-4 py-3 text-center"><x-admin.sort-button label="Trạng thái" :column="5" /></th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                @forelse ($inventories as $inv)
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td data-sort-value="{{ $inv->warehouse?->name ?? '-' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Kho</span>
                        <span class="font-mono text-gray-700">{{ $inv->warehouse?->code ?? '-' }}</span>
                        <div class="text-gray-500 text-xs sm:text-sm">
                            {{ $inv->warehouse?->name }}
                        </div>
                    </td>
                    <td data-sort-value="{{ $inv->variant?->sku ?? '-' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SKU</span>
                        <span class="text-gray-800 font-medium">
                            {{ $inv->variant->name ?? 'Không xác định' }}
                            @if ($inv->variant->is_default)
                            <span class="text-gray-500 text-xs sm:text-sm">(Mặc định)</span>
                            @endif
                        </span>
                        <div class="text-gray-400 font-mono mt-1 text-xs sm:text-sm">{{ $inv->variant?->sku ?? '-' }}</div>
                    </td>
                    <td class="block min-w-0 px-0 py-0 md:table-cell md:px-4 md:py-3">
                        <span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hình ảnh</span>
                        @if ($inv->variant?->product?->thumbnail)
                        <img
                        src="{{ $inv->variant?->product?->thumbnail }}"
                        alt="{{ $inv->variant?->product?->name ?? 'Sản phẩm' }}"
                        loading="lazy"
                        class="h-12 w-12 rounded-lg object-cover"
                        />
                        @else
                        <div class="h-12 w-12 rounded-lg bg-gray-100" role="img" aria-label="Chưa có hình ảnh"></div>
                        @endif
                    </td>
                    <td data-sort-value="{{ $inv->variant?->product?->name ?? '-' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Sản phẩm</span>
                        {{ $inv->variant?->product?->name ?? '-' }}
                        @if ($inv->variant?->is_default)
                        <span class="ml-1 text-gray-500 text-xs sm:text-sm">(Mặc định)</span>
                        @endif
                    </td>
                    <td data-sort-value="{{ $inv->quantity }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center font-semibold"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tồn</span>
                        {{ $inv->quantity }}
                    </td>
                    <td data-sort-value="{{ $inv->quantity <= 0 ? '0-hết hàng' : ($inv->is_low_stock ? '1-sắp hết' : '2-còn hàng') }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        @if ($inv->quantity <= 0) <x-admin.badge class="bg-red-100 text-red-700">Hết
                            hàng</x-admin.badge>
                            @elseif ($inv->is_low_stock)
                            <x-admin.badge class="bg-yellow-100 text-yellow-700">Sắp hết</x-admin.badge>
                            @else
                            <x-admin.badge class="bg-orange-100 text-orange-800">Còn hàng</x-admin.badge>
                            @endif
                    </td>
                </tr>
                @empty
                <x-admin.table-empty-row colspan="6" message="Chưa có tồn kho nào." />
                @endforelse
            </tbody>
        </x-admin.table>
    </div>
    @if ($inventories->hasPages())
    <x-admin.pagination :paginator="$inventories" />
    @endif
</div>
@endsection
```

## File: resources/views/admin/inventories/create.blade.php
```php
@extends ('layouts.admin')
@section ('title', 'Thêm nhập / xuất kho')
@section ('page_title', 'Thêm nhập / xuất kho')

@section ('content')
<x-admin.form-page title="Thêm nhập / xuất kho hàng loạt"
    :back-url="route('admin.import_receipts.index')" wide>
<div class="bg-white rounded-lg sm:rounded-xl shadow-sm p-3 sm:p-4 max-w-6xl" id="bulkWrap" data-products='@json($products)'
    data-type='@json(old(' type', 'in' ))' data-warehouse='@json(old(' warehouse_id', $selectedWarehouseId ?? '' ))'
    x-data="inventoryBulkForm">
    <form id="bulkForm" method="POST" action="{{ route('admin.inventories.store') }}" @submit.prevent="openConfirm()">
        @csrf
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
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Ch?n</span><x-admin.input type="checkbox" x-bind:value="variant.id"
                                    x-model="selectedVariantIds" @change="toggleVariant(variant.id)"
                                    class="rounded-lg sm:rounded-xl border-gray-300 text-indigo-600" /></td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium text-gray-800" x-text="variant.name"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Biến thể</span></td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-500 font-mono text-xs sm:text-sm" x-text="variant.sku"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">SKU</span></td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-bold"
                                :class="stockOf(variant.id) > 0 ? 'text-green-600' : 'text-gray-400'"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tồn kho</span><span
                                    x-text="stockOf(variant.id)"></span></td>
                            <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Số lượng</span><x-admin.input type="number" min="1" x-model="quantities[variant.id]"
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
                                <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center font-bold" x-text="stockOf(item.id)"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Tồn kho</span></td>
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
            <x-admin.label class="block font-medium mb-1 text-xs sm:text-sm" for="note">Ghi chú chung</x-admin.label>
            <textarea name="note" id="note" rows="2" maxlength="500"
                class="w-full border-gray-300 rounded-lg sm:rounded-xl shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">{{ old('note') }}</textarea>
        </div>

        <div class="mt-3 sm:mt-6 border-t pt-5 flex flex-col items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end sm:gap-3">
            <button type="submit" :disabled="cart.length === 0"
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
                openConfirm() {
                    if (this.cart.length === 0) return;
                    this.showConfirm = true;
                },
                confirmSubmit() {
                    this.showConfirm = false;
                    document.getElementById('bulkForm').submit();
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
                    let addedCount = 0;
                    this.selectedVariantIds.forEach(vId => {
                        vId = String(vId);
                        let qty = parseInt(this.quantities[vId]);
                        if (isNaN(qty) || qty <= 0) return;
                        let variant = product.variants.find(v => String(v.id) === vId);
                        if (!variant) return;
                        let existing = this.cart.find(c => String(c.id) === vId);
                        if (existing) {
                            existing.quantity += qty;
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
```
