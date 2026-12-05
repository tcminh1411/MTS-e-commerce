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
