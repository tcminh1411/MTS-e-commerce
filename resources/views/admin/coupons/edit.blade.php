{{-- Mẫu giao diện chỉnh sửa mã giảm giá trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Sửa mã giảm giá')
@section ('page_title', 'Sửa mã giảm giá')

@section ('content')
<div class="mb-6 flex items-center justify-between">
    <div>
        <h1 class="text-2xl font-bold">Sửa mã "{{ $coupon->code }}"</h1>
        <p class="text-sm text-gray-500">
            <a href="{{ route('admin.coupons.index') }}"
                class="inline-flex items-center gap-1 text-sm text-indigo-600 hover:underline">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                Quay lại danh sách
            </a>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm p-6 max-w-4xl">
    <form method="POST" action="{{ route('admin.coupons.update', $coupon) }}">
        @csrf
        @method ('PUT')
        @include ('admin.coupons._form', ['coupon' => $coupon])
    </form>
</div>
@endsection