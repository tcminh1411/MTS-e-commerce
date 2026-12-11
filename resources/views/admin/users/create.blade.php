{{-- Thêm tài khoản quản trị và gán nhanh một vai trò có sẵn. --}}
@extends ('layouts.admin')
@section ('title', 'Thêm tài khoản quản trị')
@section ('page_title', 'Thêm tài khoản quản trị')

@section ('content')
<x-admin.form-page title="Thêm tài khoản quản trị" :back-url="route('admin.users.index', ['type' => 'admin'])">
    <form method="POST" action="{{ route('admin.users.store') }}" class="space-y-3 sm:space-y-6 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        @csrf

        <div>
            <x-admin.label for="full_name" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Họ tên</x-admin.label>
            <x-admin.input id="full_name" name="full_name" type="text" value="{{ old('full_name') }}" required maxlength="150"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
            @error ('full_name')
            <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>

        <div class="grid gap-2 sm:gap-4 md:grid-cols-2">
            <div>
                <x-admin.label for="email" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Email</x-admin.label>
                <x-admin.input id="email" name="email" type="email" value="{{ old('email') }}" required maxlength="191"
                    autocomplete="email"
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                @error ('email')
                <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>
            <div>
                <x-admin.label for="phone" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Điện thoại</x-admin.label>
                <x-admin.input id="phone" name="phone" type="text" value="{{ old('phone') }}" maxlength="20"
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                @error ('phone')
                <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>
        </div>

        <div>
            <x-admin.label for="role" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Vai trò</x-admin.label>
            <x-admin.select id="role" name="role" required
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                @foreach ($roles as $role)
                <option value="{{ $role->name }}" @selected(old('role', 'staff' )===$role->name)>
                    @if ($role->name === 'admin')
                    admin - toàn quyền
                    @elseif ($role->name === 'staff')
                    staff - quyền nhân viên
                    @elseif ($role->name === 'sales')
                    sales - bán hàng / CSKH
                    @elseif ($role->name === 'catalog')
                    catalog - sản phẩm &amp; nội dung
                    @else
                    warehouse - quyền kho
                    @endif
                </option>
                @endforeach
            </x-admin.select>
            @error ('role')
            <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
            @if ($roles->contains('name', 'admin'))
            <p class="mt-1 rounded-lg sm:rounded-xl bg-amber-50 px-3 py-2 text-amber-800 text-xs sm:text-sm">
                Vai trò admin cấp toàn quyền trên hệ thống.
            </p>
            @endif
        </div>

        @if ($roles->isEmpty())
        <p class="rounded-lg sm:rounded-xl bg-red-50 px-3 py-2 text-red-700 text-xs sm:text-sm">
            Chưa có vai trò quản trị. Hãy chạy seeder phân quyền trước khi tạo tài khoản.
        </p>
        @endif

        <div class="grid gap-2 sm:gap-4 md:grid-cols-2">
            <div>
                <x-admin.label for="password" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Mật khẩu</x-admin.label>
                <x-admin.input id="password" name="password" type="password" required autocomplete="new-password"
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                @error ('password')
                <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>
            <div>
                <x-admin.label for="password_confirmation" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">
                    Nhập lại mật khẩu
                </x-admin.label>
                <x-admin.input id="password_confirmation" name="password_confirmation" type="password" required
                    autocomplete="new-password"
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
            </div>
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:justify-end">
            <button type="submit" @disabled ($roles->isEmpty())
                class="rounded-lg sm:rounded-xl bg-indigo-600 px-5 py-2 font-medium text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto
                disabled:cursor-not-allowed disabled:opacity-50">
                Thêm tài khoản
            </button>
        </div>
    </form>
</x-admin.form-page>
@endsection