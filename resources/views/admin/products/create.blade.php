{{-- Mẫu giao diện tạo mới sản phẩm trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Thêm sản phẩm')
@section ('page_title', 'Thêm sản phẩm')

@section ('content')
<x-admin.form-page title="Thêm sản phẩm" :back-url="route('admin.products.index')" wide>
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form method="POST" action="{{ route('admin.products.store') }}" enctype="multipart/form-data">
            @csrf
            @include ('admin.products._form')
        </form>
    </div>
</x-admin.form-page>
@endsection