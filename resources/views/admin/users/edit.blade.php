{{-- Chỉnh sửa thông tin, trạng thái và quyền của tài khoản. --}}
@extends ('layouts.admin')
@section ('title', 'Chỉnh sửa tài khoản')
@section ('page_title', 'Chỉnh sửa tài khoản')

@section ('content')
<x-admin.form-page title="Chỉnh sửa tài khoản" :back-url="route('admin.users.index', ['type' => $type])">
    <form method="POST" action="{{ route('admin.users.update', ['user' => $user, 'type' => $type]) }}"
        class="space-y-3 sm:space-y-6 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        @csrf
        @method ('PATCH')

        <h3 class="font-semibold text-gray-800 text-base sm:text-xl">Thông tin tài khoản</h3>

        <div>
            <x-admin.label for="full_name" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Họ tên</x-admin.label>
            <x-admin.input id="full_name" name="full_name" type="text" value="{{ old('full_name', $user->full_name) }}" required
                maxlength="150"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
            @error ('full_name')
            <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>

        <div class="grid gap-2 sm:gap-4 md:grid-cols-2">
            <div>
                <x-admin.label for="email" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Email</x-admin.label>
                <x-admin.input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                    maxlength="191"
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                @error ('email')
                <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>
            <div>
                <x-admin.label for="phone" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Điện thoại</x-admin.label>
                <x-admin.input id="phone" name="phone" type="text" value="{{ old('phone', $user->phone) }}" maxlength="20"
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm" />
                @error ('phone')
                <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </div>
        </div>

        <div>
            <x-admin.label for="status" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Trạng thái</x-admin.label>
            @if ($isPrimaryAdmin)
            <x-admin.input type="hidden" name="status" value="active" />
            <p class="rounded-lg sm:rounded-xl bg-indigo-50 px-3 py-2 text-indigo-800 text-xs sm:text-sm">
                Tài khoản admin chính luôn được giữ hoạt động.
            </p>
            @else
            <x-admin.select id="status" name="status"
                class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                <option value="active" @selected (old('status', $user->status) === 'active')>Hoạt động</option>
                <option value="inactive" @selected (old('status', $user->status) === 'inactive')>Khóa tài khoản</option>
            </x-admin.select>
            @endif
            @error ('status')
            <x-admin.error class="mt-1 text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
        </div>

        <div class="flex flex-col gap-2 sm:flex-row sm:justify-end">
            <button type="submit"
                class="rounded-lg sm:rounded-xl bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                Lưu thông tin
            </button>
        </div>
    </form>

    @if ($isAdminAccount && auth()->user()->can('role.update') && ! auth()->user()->is($user))
    <section class="space-y-3 sm:space-y-6 rounded-lg sm:rounded-xl bg-white p-3 sm:p-4 shadow-sm">
        <div>
            <h3 class="font-semibold text-gray-800 text-base sm:text-xl">Quyền quản trị</h3>
            <p class="mt-1 text-gray-500 text-xs sm:text-sm">
                Vai trò được gán: {{ $user->getRoleNames()->implode(', ') ?: 'Chưa có vai trò' }}
            </p>
        </div>

        @if ($isPrimaryAdmin)
        <p class="rounded-lg sm:rounded-xl bg-amber-50 px-3 py-2 text-amber-800 text-xs sm:text-sm">
            Admin chính luôn có toàn bộ quyền và không thể bị giới hạn tại đây.
        </p>
        @else
        <form method="POST" action="{{ route('admin.users.role', ['user' => $user, 'type' => $type]) }}"
            class="space-y-3 rounded-lg sm:rounded-xl border p-3 sm:p-4">
            @csrf
            @method ('PATCH')
            <div>
                <x-admin.label for="role" class="mb-1 block font-medium text-gray-700 text-xs sm:text-sm">Gán nhanh vai trò có sẵn</x-admin.label>
                <x-admin.select id="role" name="role" required
                    class="w-full rounded-lg sm:rounded-xl border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                    @foreach ($assignableRoles as $role)
                    <option value="{{ $role->name }}" @selected(old('role', $user->getRoleNames()->first()) ===
                        $role->name)>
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
                <p class="mt-1 text-gray-500 text-xs sm:text-sm">
                    Chọn vai trò sẽ thay thế các vai trò hiện tại và xóa quyền riêng để dùng bộ quyền mặc định.
                </p>
                @if ($assignableRoles->contains('name', 'admin'))
                <p class="mt-1 text-amber-700 text-xs sm:text-sm">Vai trò admin cấp toàn quyền trên hệ thống.</p>
                @endif
            </div>
            <div class="flex flex-col gap-2 sm:flex-row sm:justify-end">
                <button type="submit"
                    class="rounded-lg sm:rounded-xl bg-gray-800 px-4 py-2 font-medium text-white hover:bg-gray-900 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                    Gán vai trò
                </button>
            </div>
        </form>

        <form method="POST" action="{{ route('admin.users.permissions', ['user' => $user, 'type' => $type]) }}"
            x-data="{ permissionMode: @js(old('mode', $permissionMode)) }" class="space-y-3 sm:space-y-6">
            @csrf
            @method ('PATCH')

            <fieldset class="space-y-3">
                <legend class="mb-2 font-medium text-gray-700 text-xs sm:text-sm">Nguồn quyền</legend>
                <x-admin.label class="flex items-start gap-2 text-gray-700 text-xs sm:text-sm">
                    <x-admin.input type="radio" name="mode" value="role" x-model="permissionMode" :checked="old('mode',
                        $permissionMode)==='role'"
                        class="mt-0.5 border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                    <span>Dùng bộ quyền mặc định của vai trò.</span>
                </x-admin.label>
                <x-admin.label class="flex items-start gap-2 text-gray-700 text-xs sm:text-sm">
                    <x-admin.input type="radio" name="mode" value="custom" x-model="permissionMode" :checked="old('mode',
                        $permissionMode)==='custom'"
                        class="mt-0.5 border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                    <span>Chọn quyền riêng; danh sách này thay thế quyền mặc định của vai trò.</span>
                </x-admin.label>
                @error ('mode')
                <x-admin.error class="text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
                @enderror
            </fieldset>

            <div x-show="permissionMode === 'role'" x-cloak
                class="space-y-3 rounded-lg sm:rounded-xl border border-indigo-100 bg-indigo-50 p-3 sm:p-4">
                <p class="font-medium text-gray-800 text-xs sm:text-sm">Vai trò và quyền mặc định đang áp dụng</p>
                @forelse ($rolePermissions as $group => $groupPermissions)
                <div>
                    <p class="mb-1 font-semibold uppercase text-gray-500 text-xs sm:text-sm">{{ $group }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($groupPermissions as $permission)
                        <x-admin.badge class="bg-white text-gray-700">
                            {{ $permission->name }}
                        </x-admin.badge>
                        @endforeach
                    </div>
                </div>
                @empty
                <p class="text-gray-600 text-xs sm:text-sm">Vai trò này chưa được cấp quyền mặc định.</p>
                @endforelse
            </div>

            <div x-show="permissionMode === 'custom'" x-cloak class="space-y-3 sm:space-y-6 rounded-lg sm:rounded-xl border p-3 sm:p-4">
                @foreach ($permissions as $group => $groupPermissions)
                <fieldset>
                    <legend class="mb-2 font-semibold capitalize text-gray-800">{{ $group }}</legend>
                    <div class="grid gap-2 md:grid-cols-2">
                        @foreach ($groupPermissions as $permission)
                        <x-admin.label class="flex items-start gap-2 text-gray-700 text-xs sm:text-sm">
                            <x-admin.input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                :checked="in_array($permission->id, $selectedPermissionIds)"
                                x-bind:disabled="permissionMode !== 'custom'"
                                class="mt-0.5 rounded-lg sm:rounded-xl border-gray-300 text-indigo-600 focus:ring-indigo-500" />
                            <span>{{ $permission->name }}</span>
                        </x-admin.label>
                        @endforeach
                    </div>
                </fieldset>
                @endforeach
            </div>
            @error ('permissions')
            <x-admin.error class="text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @enderror
            @foreach ($errors->getMessages() as $field => $messages)
            @if (str_starts_with($field, 'permissions.'))
            @foreach ($messages as $message)
            <x-admin.error class="text-red-600 text-xs sm:text-sm">{{ $message }}</x-admin.error>
            @endforeach
            @endif
            @endforeach

            <div class="flex flex-col gap-2 sm:flex-row sm:justify-end">
                <button type="submit"
                    class="rounded-lg sm:rounded-xl bg-indigo-600 px-4 py-2 font-medium text-white hover:bg-indigo-700 text-xs sm:text-sm min-h-10 w-full sm:w-auto">
                    Lưu quyền
                </button>
            </div>
        </form>
        @endif
    </section>
    @endif
</x-admin.form-page>
@endsection