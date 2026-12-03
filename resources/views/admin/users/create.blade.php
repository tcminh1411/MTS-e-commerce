{{-- Thêm tài khoản quản trị và gán nhanh một vai trò có sẵn. --}}
@extends ('layouts.admin')
@section ('title', 'Thêm tài khoản quản trị')
@section ('page_title', 'Thêm tài khoản quản trị')

@section ('content')
<x-admin.form-page title="Thêm tài khoản quản trị" :back-url="route('admin.users.index', ['type' => 'admin'])">
    <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-4 rounded-xl bg-white p-5 shadow-sm">
        @csrf

        <div>
            <label for="full_name" class="mb-1 block text-sm font-medium text-gray-700">Họ tên</label>
            <input id="full_name" name="full_name" type="text" value="{{ old('full_name') }}" required maxlength="150"
                class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
            @error ('full_name')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label for="email" class="mb-1 block text-sm font-medium text-gray-700">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="191"
                    autocomplete="email"
                    class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                @error ('email')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="phone" class="mb-1 block text-sm font-medium text-gray-700">Điện thoại</label>
                <input id="phone" name="phone" type="text" value="{{ old('phone') }}" maxlength="20"
                    class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                @error ('phone')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="role" class="mb-1 block text-sm font-medium text-gray-700">Vai trò</label>
            <select id="role" name="role" required
                class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                @foreach ($roles as $role)
                <option value="{{ $role->name }}" @selected(old('role', 'staff' )===$role->name)>
                    @if ($role->name === 'admin')
                    admin - toàn quyền
                    @elseif ($role->name === 'staff')
                    staff - quyền nhân viên
                    @else
                    warehouse - quyền kho
                    @endif
                </option>
                @endforeach
            </select>
            @error ('role')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
            @if ($roles->contains('name', 'admin'))
            <p class="mt-1 rounded bg-amber-50 px-3 py-2 text-sm text-amber-800">
                Vai trò admin cấp toàn quyền trên hệ thống.
            </p>
            @endif
        </div>

        @if ($roles->isEmpty())
        <p class="rounded bg-red-50 px-3 py-2 text-sm text-red-700">
            Chưa có vai trò quản trị. Hãy chạy seeder phân quyền trước khi tạo tài khoản.
        </p>
        @endif

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label for="password" class="mb-1 block text-sm font-medium text-gray-700">Mật khẩu</label>
                <input id="password" name="password" type="password" required autocomplete="new-password"
                    class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                @error ('password')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="password_confirmation" class="mb-1 block text-sm font-medium text-gray-700">
                    Nhập lại mật khẩu
                </label>
                <input id="password_confirmation" name="password_confirmation" type="password" required
                    autocomplete="new-password"
                    class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" @disabled ($roles->isEmpty())
                class="rounded bg-indigo-600 px-5 py-2 text-sm font-medium text-white hover:bg-indigo-700
                disabled:cursor-not-allowed disabled:opacity-50">
                Thêm tài khoản
            </button>
        </div>
    </form>
</x-admin.form-page>
@endsection