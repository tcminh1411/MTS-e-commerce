{{-- Mẫu giao diện chỉnh sửa bài viết trong trang quản trị. --}}
@extends ('layouts.admin')

@section ('title', 'Chỉnh sửa bài viết')
@section ('page_title', 'Chỉnh sửa bài viết')

@section ('content')
<x-admin.form-page title="Chỉnh sửa bài viết" :back-url="route('admin.posts.index')">
    <x-slot:actions>
        @if ($post->status === \App\Models\Post::STATUS_PUBLISHED)
        <a href="{{ route('blog.show', $post) }}" target="_blank"
            class="inline-flex items-center gap-1 rounded-lg sm:rounded-xl border border-gray-300 bg-white px-4 py-2 font-medium text-gray-700 hover:bg-gray-50 text-xs sm:text-sm min-h-10 w-full justify-center sm:w-auto">
            <span>Xem trên storefront</span>
            <x-icons.arrow direction="external" />
        </a>
        @endif
    </x-slot:actions>
    <div class="rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <h2 class="mb-3 sm:mb-4 font-semibold text-gray-800 text-base sm:text-xl">{{ $post->title }}</h2>
        @include ('admin.posts._form')
    </div>
</x-admin.form-page>
@endsection
