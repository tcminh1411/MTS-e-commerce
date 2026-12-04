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
