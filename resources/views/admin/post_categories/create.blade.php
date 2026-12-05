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
