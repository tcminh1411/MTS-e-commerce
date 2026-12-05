{{-- Mẫu giao diện chỉnh sửa trang tĩnh trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Chỉnh sửa trang')
@section ('page_title', 'Chỉnh sửa trang tĩnh')

@section ('content')
<x-admin.form-page title="Chỉnh sửa trang tĩnh" :back-url="route('admin.pages.index')">
    <x-slot:actions>
            <a
                href="{{ route('page.show', $page) }}"
                target="_blank"
                class="inline-flex items-center gap-1 rounded-lg sm:rounded-xl border border-gray-300 bg-white px-4 py-2 font-medium text-gray-700 hover:bg-gray-50 text-xs sm:text-sm min-h-10 w-full justify-center sm:w-auto"
            >
                <span>Xem trên storefront</span>
                <x-icons.arrow direction="external" />
            </a>
    </x-slot:actions>
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <h2 class="mb-3 sm:mb-4 font-semibold text-gray-800 text-base sm:text-xl">{{ $page->title }}</h2>
        @include ('admin.pages._form')
    </div>
</x-admin.form-page>
@endsection
