{{-- Mẫu giao diện tạo mới câu hỏi thường gặp trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Thêm FAQ')
@section ('page_title', 'Thêm FAQ')

@section ('content')
<x-admin.form-page title="Thêm FAQ" :back-url="route('admin.faqs.index')">
    <div class="rounded-xl bg-white p-6 shadow-sm">
        @include ('admin.faqs._form', ['faq' => $faq])
    </div>
</x-admin.form-page>
@endsection
