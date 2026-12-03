{{-- Chỉnh sửa thông tin, trạng thái và quyền của tài khoản. --}}
@extends ('layouts.admin')
@section ('title', 'Chỉnh sửa tài khoản')
@section ('page_title', 'Chỉnh sửa tài khoản')

@section ('content')
<x-admin.form-page title="Chỉnh sửa tài khoản" :back-url="route('admin.users.index', ['type' => $type])">
    <form method="POST" action="{{ route('admin.users.update', ['user' => $user, 'type' => $type]) }}"
        class="space-y-4 rounded-xl bg-white p-5 shadow-sm">
        @csrf
        @method ('PATCH')

        <h3 class="text-lg font-semibold text-gray-800">Thông tin tài khoản</h3>

        <div>
            <label for="full_name" class="mb-1 block text-sm font-medium text-gray-700">Họ tên</label>
            <input id="full_name" name="full_name" type="text" value="{{ old('full_name', $user->full_name) }}" required
                maxlength="150"
                class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
            @error ('full_name')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <div>
                <label for="email" class="mb-1 block text-sm font-medium text-gray-700">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                    maxlength="191"
                    class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                @error ('email')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div>
                <label for="phone" class="mb-1 block text-sm font-medium text-gray-700">Điện thoại</label>
                <input id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}" maxlength="20"
                    class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
                @error ('phone')
                <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div>
            <label for="status" class="mb-1 block text-sm font-medium text-gray-700">Trạng thái</label>
            @if ($isPrimaryAdmin)
            <input type="hidden" name="status" value="active" />
            <p class="rounded bg-indigo-50 px-3 py-2 text-sm text-indigo-800">
                Tài khoản admin chính luôn được giữ hoạt động.
            </p>
            @else
            <select id="status" name="status"
                class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="active" @selected (old('status', $user->status) === 'active')>Hoạt động</option>
                <option value="inactive" @selected (old('status', $user->status) === 'inactive')>Khóa tài khoản</option>
            </select>
            @endif
            @error ('status')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex justify-end">
            <button type="submit"
                class="rounded bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                Lưu thông tin
            </button>
        </div>
    </form>

    @if ($isAdminAccount)
    <section class="space-y-4 rounded-xl bg-white p-5 shadow-sm">
        <div>
            <h3 class="text-lg font-semibold text-gray-800">Quyền quản trị</h3>
            <p class="mt-1 text-sm text-gray-500">
                Vai trò được gán: {{ $user->getRoleNames()->implode(', ') ?: 'Chưa có vai trò' }}
            </p>
        </div>

        @if ($isPrimaryAdmin)
        <p class="rounded bg-amber-50 px-3 py-2 text-sm text-amber-800">
            Admin chính luôn có toàn bộ quyền và không thể bị giới hạn tại đây.
        </p>
        @else
        <form method="POST" action="{{ route('admin.users.role', ['user' => $user, 'type' => $type]) }}"
            class="space-y-3 rounded-lg border p-4">
            @csrf
            @method ('PATCH')
            <div>
                <label for="role" class="mb-1 block text-sm font-medium text-gray-700">Gán nhanh vai trò có sẵn</label>
                <select id="role" name="role" required
                    class="w-full rounded border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @foreach ($assignableRoles as $role)
                    <option value="{{ $role->name }}" @selected(old('role', $user->getRoleNames()->first()) ===
                        $role->name)>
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
                <p class="mt-1 text-xs text-gray-500">
                    Chọn vai trò sẽ thay thế các vai trò hiện tại và xóa quyền riêng để dùng bộ quyền mặc định.
                </p>
                @if ($assignableRoles->contains('name', 'admin'))
                <p class="mt-1 text-xs text-amber-700">Vai trò admin cấp toàn quyền trên hệ thống.</p>
                @endif
            </div>
            <div class="flex justify-end">
                <button type="submit"
                    class="rounded bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-900">
                    Gán vai trò
                </button>
            </div>
        </form>

        <form method="POST" action="{{ route('admin.users.permissions', ['user' => $user, 'type' => $type]) }}"
            x-data="{ permissionMode: @js(old('mode', $permissionMode)) }" class="space-y-4">
            @csrf
            @method ('PATCH')

            <fieldset class="space-y-3">
                <legend class="mb-2 text-sm font-medium text-gray-700">Nguồn quyền</legend>
                <label class="flex items-start gap-2 text-sm text-gray-700">
                    <input type="radio" name="mode" value="role" x-model="permissionMode" @checked (old('mode',
                        $permissionMode)==='role' )
                        class="mt-0.5 border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                    <span>Dùng bộ quyền mặc định của vai trò.</span>
                </label>
                <label class="flex items-start gap-2 text-sm text-gray-700">
                    <input type="radio" name="mode" value="custom" x-model="permissionMode" @checked (old('mode',
                        $permissionMode)==='custom' )
                        class="mt-0.5 border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                    <span>Chọn quyền riêng; danh sách này thay thế quyền mặc định của vai trò.</span>
                </label>
                @error ('mode')
                <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </fieldset>

            <div x-show="permissionMode === 'role'" x-cloak
                class="space-y-3 rounded-lg border border-indigo-100 bg-indigo-50 p-4">
                <p class="text-sm font-medium text-gray-800">Vai trò và quyền mặc định đang áp dụng</p>
                @forelse ($rolePermissions as $group => $groupPermissions)
                <div>
                    <p class="mb-1 text-xs font-semibold uppercase text-gray-500">{{ $group }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($groupPermissions as $permission)
                        <span class="rounded bg-white px-2 py-1 text-xs text-gray-700">
                            {{ $permission->name }}
                        </span>
                        @endforeach
                    </div>
                </div>
                @empty
                <p class="text-sm text-gray-600">Vai trò này chưa được cấp quyền mặc định.</p>
                @endforelse
            </div>

            <div x-show="permissionMode === 'custom'" x-cloak class="space-y-4 rounded-lg border p-4">
                @foreach ($permissions as $group => $groupPermissions)
                <fieldset>
                    <legend class="mb-2 font-semibold capitalize text-gray-800">{{ $group }}</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($groupPermissions as $permission)
                        <label class="flex items-start gap-2 text-sm text-gray-700">
                            <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                @checked(in_array($permission->id, $selectedPermissionIds))
                                x-bind:disabled="permissionMode !== 'custom'"
                                class="mt-0.5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                            <span>{{ $permission->name }}</span>
                        </label>
                        @endforeach
                    </div>
                </fieldset>
                @endforeach
            </div>
            @error ('permissions')
            <p class="text-sm text-red-600">{{ $message }}</p>
            @enderror
            @foreach ($errors->getMessages() as $field => $messages)
            @if (str_starts_with($field, 'permissions.'))
            @foreach ($messages as $message)
            <p class="text-sm text-red-600">{{ $message }}</p>
            @endforeach
            @endif
            @endforeach

            <div class="flex justify-end">
                <button type="submit"
                    class="rounded bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">
                    Lưu quyền
                </button>
            </div>
        </form>
        @endif
    </section>
    @endif
</x-admin.form-page>
@endsection