{{-- Mẫu giao diện tạo mới sản phẩm trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Thêm sản phẩm')
@section ('page_title', 'Thêm sản phẩm')

@section ('content')
    <div class="mb-6">
        <h1 class="text-2xl font-bold">Thêm sản phẩm</h1>
        <p class="text-sm text-gray-500">
            <a href="{{ route('admin.products.index') }}" class="inline-flex items-center gap-1 text-sm text-indigo-600 hover:underline">
    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" /></svg>
    Quay lại danh sách
</a>
        </p>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-6">
        <form
            method="POST"
            action="{{ route('admin.products.store') }}"
            enctype="multipart/form-data"
        >
            @csrf
            @include ('admin.products._form')
        </form>
    </div>
@endsection
