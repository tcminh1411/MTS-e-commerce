{{-- Mẫu giao diện tạo mới mã giảm giá trong trang quản trị. --}}
@extends ('layouts.admin')
@section ('title', 'Thêm mã giảm giá')
@section ('page_title', 'Thêm mã giảm giá')

@section ('content')
<x-admin.form-page title="Thêm mã giảm giá" :back-url="route('admin.coupons.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <form method="POST" action="{{ route('admin.coupons.store') }}">
            @csrf
            @include ('admin.coupons._form', ['coupon' => $coupon])
        </form>
    </div>
</x-admin.form-page>
@endsection