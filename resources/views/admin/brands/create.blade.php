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
