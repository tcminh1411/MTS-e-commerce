{{-- Mẫu giao diện tạo mới banner trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Thêm banner')
@section ('page_title', 'Thêm banner')

@section ('content')
<x-admin.form-page title="Thêm banner" :back-url="route('admin.banners.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        @include ('admin.banners._form', ['banner' => $banner])
    </div>
</x-admin.form-page>
@endsection
