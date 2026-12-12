{{-- Mẫu giao diện đăng ký tài khoản. --}}
<x-guest-layout>
    <div class="text-center mb-6">
        <h1 class="font-serif text-2xl font-bold">Đăng ký</h1>
        <p class="text-sm text-muted mt-1">Tạo tài khoản miễn phí tại MTS</p>
    </div>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <x-auth.form-field id="full_name" name="full_name" label="Họ và tên" :value="old('full_name')" required autofocus
            autocomplete="name" />
        @error ('full_name')
            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
        @enderror

        <x-auth.form-field id="email" name="email" label="Email" type="email" :value="old('email')" required
            autocomplete="username" />
        @error ('email')
            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
        @enderror

        <x-auth.form-field id="phone" name="phone" label="Số điện thoại" type="tel" :value="old('phone')" required
            autocomplete="tel" maxlength="20" />
        @error ('phone')
            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
        @enderror

        <x-auth.form-field id="password" name="password" label="Mật khẩu">
            <x-password-input id="password" name="password" required autocomplete="new-password"
                class="w-full border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:border-sage focus:ring-sage" />
        </x-auth.form-field>
        @error ('password')
            <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
        @enderror

        <x-auth.form-field id="password_confirmation" name="password_confirmation" label="Xác nhận mật khẩu">
            <x-password-input id="password_confirmation" name="password_confirmation" required
                autocomplete="new-password"
                class="w-full border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:border-sage focus:ring-sage" />
        </x-auth.form-field>

        <button
            type="submit"
            class="w-full bg-sage hover:opacity-90 text-white font-semibold py-2.5 rounded-lg transition"
        >
            Tạo tài khoản
        </button>
    </form>

    <div class="mt-6 pt-5 border-t text-center text-sm text-muted">
        Đã có tài khoản?
        <a
            href="{{ route('login') }}"
            class="text-ink font-semibold hover:text-sage transition"
        >
            Đăng nhập
        </a>
    </div>
</x-guest-layout>
