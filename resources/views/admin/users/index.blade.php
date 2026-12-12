{{-- Danh sách tài khoản quản trị và tài khoản người dùng. --}}
@extends ('layouts.admin')
@section ('title', 'Quản lý tài khoản')
@section ('page_title', 'Quản lý tài khoản')

@section ('content')
<div class="space-y-3 sm:space-y-6">
    <div class="flex gap-2 sm:gap-3 flex-col sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="font-semibold text-gray-800 text-base sm:text-xl">Quản lý tài khoản</h2>
        </div>
        @if ($type === 'admin' && auth()->user()->can('user.update') && auth()->user()->can('role.update'))
        <x-admin.create-button :href="route('admin.users.create')" label="Thêm tài khoản quản trị" />
        @endif
    </div>

    <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
        <a href="{{ route('admin.users.index', ['type' => 'admin']) }}"
            class="rounded-lg sm:rounded-xl px-1 sm:px-4 py-2 font-medium flex items-center justify-center text-center {{ $type === 'admin' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50' }} text-xs sm:text-sm">
            Tài khoản quản trị
        </a>
        <a href="{{ route('admin.users.index', ['type' => 'user']) }}"
            class="rounded-lg sm:rounded-xl px-1 sm:px-4 py-2 font-medium flex items-center justify-center text-center {{ $type === 'user' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50' }} text-xs sm:text-sm">
            Tài khoản người dùng
        </a>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}"
        class="grid grid-cols-2 items-end gap-2 sm:gap-3 lg:grid-cols-4 rounded-lg bg-white p-3 shadow sm:rounded-xl sm:p-4">
        <x-admin.input type="hidden" name="type" value="{{ $type }}" />
        <div class="min-w-0 lg:col-span-3">
            <x-admin.label for="account-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input id="account-search" type="text" name="q" value="{{ $keyword }}"
                placeholder="Tên, email hoặc số điện thoại..."
                class="h-10 w-full min-w-0 rounded-lg border border-gray-300 pl-2 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl pr-2" />
            @error ('q')
            <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <div class="grid min-w-0 grid-flow-col auto-cols-fr gap-2">
            <button type="submit"
                class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm bg-indigo-600 text-white hover:bg-indigo-700">
                Tìm
            </button>
            @if (request()->anyFilled(['q']))
                <a href="{{ route('admin.users.index', ['type' => $type]) }}"
                    class="inline-flex min-h-10 w-full min-w-0 items-center justify-center rounded-lg px-1 py-1.5 text-xs font-medium sm:rounded-xl sm:text-sm border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
                    Xóa lọc
                </a>
            @endif
        </div>
    </form>

    <div class="overflow-visible bg-transparent">
        <x-admin.table class="w-full md:min-w-full text-xs sm:text-sm">
            <thead class="hidden md:table-header-group bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Họ tên" :column="0" /></th>
                    <th class="px-4 py-3 text-left"><x-admin.sort-button label="Email" :column="1" /></th>
                    <th class="px-4 py-3 text-left">Điện thoại</th>
                    <th class="px-4 py-3 text-left">Vai trò</th>
                    <th class="px-4 py-3 text-center"><x-admin.sort-button label="Trạng thái" :column="4" /></th>
                    <th class="px-4 py-3 text-right">Hành động</th>
                </tr>
            </thead>
            <tbody class="block space-y-3 p-1 md:space-y-0 md:p-0 md:table-row-group">
                @forelse ($users as $user)
                <tr data-mobile-card="users" class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td data-card-field="title" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium text-gray-800"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Họ tên</span>{{ $user->full_name ?: '-' }}</td>
                    <td data-card-field="email" data-card-line="" data-sort-value="{{ $user->email ?: '-' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Email</span>{{ $user->email ?: '-' }}</td>
                    <td data-card-field="phone" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Điện thoại</span>{{ $user->phone ?: '-' }}</td>
                    <td data-card-field="role" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Vai trò</span>
                        {{ $user->getRoleNames()->implode(', ') ?: 'Người dùng' }}
                    </td>
                    <td data-card-field="state" data-sort-value="{{ $user->status }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        <span
                            class="rounded-lg sm:rounded-xl px-2 py-0.5 {{ $user->status === 'active' ? 'bg-orange-100 text-orange-800' : 'bg-gray-200 text-gray-600' }} text-xs sm:text-sm">
                            {{ $user->status === 'active' ? 'Hoạt động' : 'Đã khóa' }}
                        </span>
                    </td>
                    <td data-card-field="actions" data-card-line="" class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                        <span class="mobile-action-text"><x-admin.edit-link :href="route('admin.users.edit', ['user' => $user, 'type' => $type])" /></span><span class="desktop-action-icon"><x-admin.edit-link :href="route('admin.users.edit', ['user' => $user, 'type' => $type])" icon-only /></span>
                    </div></td>
                </tr>
                @empty
                <x-admin.table-empty-row colspan="6" message="Không tìm thấy tài khoản." />
                @endforelse
            </tbody>
        </x-admin.table>
    </div>

    @if ($users->hasPages())
    <x-admin.pagination :paginator="$users" />
    @endif
</div>
@endsection