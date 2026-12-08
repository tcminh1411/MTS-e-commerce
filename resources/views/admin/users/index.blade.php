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

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.users.index', ['type' => 'admin']) }}"
            class="rounded-lg sm:rounded-xl px-4 py-2 font-medium {{ $type === 'admin' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50' }} text-xs sm:text-sm">
            Tài khoản quản trị
        </a>
        <a href="{{ route('admin.users.index', ['type' => 'user']) }}"
            class="rounded-lg sm:rounded-xl px-4 py-2 font-medium {{ $type === 'user' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50' }} text-xs sm:text-sm">
            Tài khoản người dùng
        </a>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}"
        class="flex items-end gap-2 sm:gap-3 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow flex-col md:flex-row md:flex-wrap">
        <x-admin.input type="hidden" name="type" value="{{ $type }}" />
        <div class="md:min-w-[220px] w-full flex-1">
            <x-admin.label for="account-search" class="mb-1 block font-medium text-gray-600 text-xs sm:text-sm">Tìm kiếm</x-admin.label>
            <x-admin.input id="account-search" type="text" name="q" value="{{ $keyword }}"
                placeholder="Tên, email hoặc số điện thoại..."
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
            @error ('q')
            <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>
        <button type="submit" class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
            Tìm
        </button>
        @if ($keyword !== '')
        <a href="{{ route('admin.users.index', ['type' => $type]) }}"
            class="rounded-lg sm:rounded-xl border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 text-xs sm:text-sm">
            Xoá lọc
        </a>
        @endif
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
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 font-medium text-gray-800"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Họ tên</span>{{ $user->full_name ?: '-' }}</td>
                    <td data-sort-value="{{ $user->email ?: '-' }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Email</span>{{ $user->email ?: '-' }}</td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Điện thoại</span>{{ $user->phone ?: '-' }}</td>
                    <td class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 text-gray-600"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Vai trò</span>
                        {{ $user->getRoleNames()->implode(', ') ?: 'Người dùng' }}
                    </td>
                    <td data-sort-value="{{ $user->status }}" class="block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Trạng thái</span>
                        <span
                            class="rounded-lg sm:rounded-xl px-2 py-0.5 {{ $user->status === 'active' ? 'bg-orange-100 text-orange-800' : 'bg-gray-200 text-gray-600' }} text-xs sm:text-sm">
                            {{ $user->status === 'active' ? 'Hoạt động' : 'Đã khóa' }}
                        </span>
                    </td>
                    <td class="col-span-2 md:col-span-1 block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-right"><span class="mb-1 block text-gray-500 md:hidden text-xs sm:text-sm">Hành động</span><div class="flex justify-end gap-1">
                        <x-admin.edit-link :href="route('admin.users.edit', ['user' => $user, 'type' => $type])" icon-only />
                    </div></td>
                </tr>
                @empty
                <tr class="grid grid-cols-2 gap-3 rounded-lg border border-dashed border-gray-300 bg-white p-3 shadow-sm md:table-row md:rounded-none md:border-0 md:border-b md:border-dashed md:p-0">
                    <td colspan="6" class="col-span-2 md:col-span-full block min-w-0 break-words px-0 py-0 md:table-cell md:px-4 md:py-3 md:min-w-0 md:text-center text-gray-500">
                        Không tìm thấy tài khoản.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </x-admin.table>
    </div>

    @if ($users->hasPages())
    <div><div class="max-w-full overflow-x-auto">{{ $users->links() }}</div></div>
    @endif
</div>
@endsection