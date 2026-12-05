{{-- Mẫu giao diện tạo mới trang tĩnh trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Thêm trang')
@section ('page_title', 'Thêm trang tĩnh')

@section ('content')
<x-admin.form-page title="Thêm trang tĩnh" :back-url="route('admin.pages.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        @include ('admin.pages._form')
    </div>
</x-admin.form-page>
@endsection
