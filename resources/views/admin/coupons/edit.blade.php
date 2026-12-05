{{-- Mẫu giao diện chỉnh sửa mã giảm giá trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Chỉnh sửa mã giảm giá')
@section ('page_title', 'Chỉnh sửa mã giảm giá')

@section ('content')
<x-admin.form-page :title="'Chỉnh sửa mã giảm giá ' . $coupon->code" :back-url="route('admin.coupons.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form method="POST" action="{{ route('admin.coupons.update', $coupon) }}">
            @csrf
            @method ('PUT')
            @include ('admin.coupons._form', ['coupon' => $coupon])
        </form>
    </div>
</x-admin.form-page>
@endsection