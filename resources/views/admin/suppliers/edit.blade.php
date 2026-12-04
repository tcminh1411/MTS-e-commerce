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