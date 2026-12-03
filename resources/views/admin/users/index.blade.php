{{-- Danh sách tài khoản quản trị và tài khoản người dùng. --}}
@extends ('layouts.admin')
@section ('title', 'Quản lý tài khoản')
@section ('page_title', 'Quản lý tài khoản')

@section ('content')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-2xl font-semibold text-gray-800">Quản lý tài khoản</h2>
        </div>
        @if ($type === 'admin' && auth()->user()->can('user.update') && auth()->user()->can('role.update'))
        <x-admin.create-button :href="route('admin.users.create')" label="+ Thêm tài khoản quản trị" />
        @endif
    </div>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.users.index', ['type' => 'admin']) }}"
            class="rounded-lg px-4 py-2 text-sm font-medium {{ $type === 'admin' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50' }}">
            Tài khoản quản trị
        </a>
        <a href="{{ route('admin.users.index', ['type' => 'user']) }}"
            class="rounded-lg px-4 py-2 text-sm font-medium {{ $type === 'user' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50' }}">
            Tài khoản người dùng
        </a>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}"
        class="flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow">
        <input type="hidden" name="type" value="{{ $type }}" />
        <div class="min-w-[220px] flex-1">
            <label for="account-search" class="mb-1 block text-xs font-medium text-gray-600">Tìm kiếm</label>
            <input id="account-search" type="text" name="q" value="{{ $keyword }}"
                placeholder="Tên, email hoặc số điện thoại..."
                class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
            @error ('q')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit" class="rounded bg-gray-800 px-4 py-2 text-sm text-white hover:bg-gray-900">
            Tìm
        </button>
        @if ($keyword !== '')
        <a href="{{ route('admin.users.index', ['type' => $type]) }}"
            class="rounded border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
            Xoá lọc
        </a>
        @endif
    </form>

    <div class="overflow-x-auto rounded-xl bg-white shadow-sm">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-gray-600">
                <tr>
                    <th class="px-4 py-3 text-left">Họ tên</th>
                    <th class="px-4 py-3 text-left">Email</th>
                    <th class="px-4 py-3 text-left">Điện thoại</th>
                    <th class="px-4 py-3 text-left">Vai trò</th>
                    <th class="px-4 py-3 text-center">Trạng thái</th>
                    <th class="px-4 py-3 text-right">Hành động</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @forelse ($users as $user)
                <tr>
                    <td class="px-4 py-3 font-medium text-gray-800">{{ $user->full_name ?: '-' }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $user->email ?: '-' }}</td>
                    <td class="px-4 py-3 text-gray-600">{{ $user->phone ?: '-' }}</td>
                    <td class="px-4 py-3 text-gray-600">
                        {{ $user->getRoleNames()->implode(', ') ?: 'Người dùng' }}
                    </td>
                    <td class="px-4 py-3 text-center">
                        <span
                            class="rounded px-2 py-0.5 text-xs {{ $user->status === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600' }}">
                            {{ $user->status === 'active' ? 'Hoạt động' : 'Đã khóa' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <x-admin.edit-link :href="route('admin.users.edit', ['user' => $user, 'type' => $type])" />
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="px-4 py-6 text-center text-gray-500">
                        Không tìm thấy tài khoản.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($users->hasPages())
    <div>{{ $users->links() }}</div>
    @endif
</div>
@endsection