{{-- Mẫu giao diện chỉnh sửa banner trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Chỉnh sửa banner')
@section ('page_title', 'Chỉnh sửa banner')

@section ('content')
<x-admin.form-page :title="'Chỉnh sửa banner #' . $banner->id" :back-url="route('admin.banners.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        @include ('admin.banners._form', ['banner' => $banner])
    </div>
</x-admin.form-page>
@endsection
