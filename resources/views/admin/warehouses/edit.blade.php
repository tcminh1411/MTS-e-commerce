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
