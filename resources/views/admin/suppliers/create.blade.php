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