{{-- Mẫu giao diện chỉnh sửa sản phẩm trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Chỉnh sửa sản phẩm')
@section ('page_title', 'Chỉnh sửa sản phẩm')

@section ('content')
<x-admin.form-page title="Chỉnh sửa sản phẩm" :back-url="route('admin.products.index')" wide>
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form
            id="product-edit-form"
            method="POST"
            action="{{ route('admin.products.update', $product) }}"
            enctype="multipart/form-data"
        >
            @csrf
            @method ('PUT')
            @include ('admin.products._form')
        </form>
    </div>
</x-admin.form-page>
@endsection
