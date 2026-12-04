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
