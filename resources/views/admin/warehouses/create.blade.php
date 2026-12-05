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
