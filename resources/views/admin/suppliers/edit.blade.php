{{-- Mẫu giao diện chỉnh sửa nhà cung cấp trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Cập nhật nhà cung cấp')
@section ('page_title', 'Cập nhật nhà cung cấp')

@section ('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold">Cập nhật nhà cung cấp</h1>
    <p class="text-sm text-gray-500">
        <a href="{{ route('admin.suppliers.index') }}"
            class="inline-flex items-center gap-1 text-sm text-indigo-600 hover:underline">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
            </svg>
            Quay lại danh sách
        </a>
    </p>
</div>

<div class="bg-white rounded-xl shadow-sm p-6 max-w-3xl">
    <form method="POST" action="{{ route('admin.suppliers.update', $supplier) }}">
        @csrf
        @method ('PUT')
        @include ('admin.suppliers._form', ['supplier' => $supplier])
    </form>
</div>
@endsection