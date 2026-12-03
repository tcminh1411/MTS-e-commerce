{{-- Mẫu giao diện tạo mới bài viết trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Thêm bài viết')
@section ('page_title', 'Thêm bài viết')

@section ('content')
<x-admin.form-page title="Thêm bài viết" :back-url="route('admin.posts.index')">
    <div class="rounded-xl bg-white p-6 shadow-sm">
        @include ('admin.posts._form')
    </div>
</x-admin.form-page>
@endsection
