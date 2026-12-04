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
