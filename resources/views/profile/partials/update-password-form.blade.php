{{-- Mẫu giao diện cập nhật mật khẩu hồ sơ người dùng. --}}
<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            Cập nhật mật khẩu
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            Hãy sử dụng mật khẩu dài và khó đoán để bảo vệ tài khoản của bạn.
        </p>
    </header>

    <form
        method="post"
        action="{{ route('password.update') }}"
        class="mt-6 space-y-6"
    >
        @csrf
        @method ('put')

        <div>
            <x-input-label
                for="update_password_current_password"
                value="Mật khẩu hiện tại"
            />
            <x-password-input
                id="update_password_current_password"
                name="current_password"
                class="mt-1 block w-full"
                autocomplete="current-password"
            />
            <x-input-error
                :messages="$errors->updatePassword->get('current_password')"
                class="mt-2"
            />
        </div>

        <div>
            <x-input-label
                for="update_password_password"
                value="Mật khẩu mới"
            />
            <x-password-input
                id="update_password_password"
                name="password"
                class="mt-1 block w-full"
                autocomplete="new-password"
            />
            <x-input-error
                :messages="$errors->updatePassword->get('password')"
                class="mt-2"
            />
        </div>

        <div>
            <x-input-label
                for="update_password_password_confirmation"
                value="Xác nhận mật khẩu mới"
            />
            <x-password-input
                id="update_password_password_confirmation"
                name="password_confirmation"
                class="mt-1 block w-full"
                autocomplete="new-password"
            />
            <x-input-error
                :messages="$errors->updatePassword->get('password_confirmation')"
                class="mt-2"
            />
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>Lưu thay đổi</x-primary-button>
        </div>
    </form>
</section>
