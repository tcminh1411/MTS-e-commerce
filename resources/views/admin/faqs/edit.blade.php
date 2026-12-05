{{-- Mẫu giao diện chỉnh sửa câu hỏi thường gặp trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Chỉnh sửa FAQ')
@section ('page_title', 'Chỉnh sửa FAQ')

@section ('content')
<x-admin.form-page :title="'Chỉnh sửa FAQ #' . $faq->id" :back-url="route('admin.faqs.index')">
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        @include ('admin.faqs._form', ['faq' => $faq])
    </div>
</x-admin.form-page>
@endsection
