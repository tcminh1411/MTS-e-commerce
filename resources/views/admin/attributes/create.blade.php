{{-- Tạo thuộc tính sản phẩm trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Thêm thuộc tính')
@section ('page_title', 'Thêm thuộc tính')

@section ('content')
<x-admin.form-page title="Thêm thuộc tính" :back-url="route('admin.attributes.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form method="POST" action="{{ route('admin.attributes.store') }}">
            @csrf
            @include ('admin.attributes._form')
        </form>
    </div>
</x-admin.form-page>
@endsection
