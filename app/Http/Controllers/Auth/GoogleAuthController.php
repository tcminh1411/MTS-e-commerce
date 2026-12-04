<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;

class GoogleAuthController extends Controller
{
    public function redirect(): RedirectResponse
    {
        return Socialite::driver('google')
            ->with(['prompt' => 'select_account'])
            ->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->query->has('error')) {
            return $this->redirectToLoginWithError('Bạn đã hủy đăng nhập bằng Google.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return $this->redirectToLoginWithError('Phiên đăng nhập Google đã hết hạn. Vui lòng thử lại.');
        }

        $googleId = $googleUser->getId();
        $googleEmail = $googleUser->getEmail();

        if (
            ! is_string($googleId)
            || $googleId === ''
            || ! is_string($googleEmail)
            || filter_var($googleEmail, FILTER_VALIDATE_EMAIL) === false
            || ($googleUser->getRaw()['email_verified'] ?? false) !== true
        ) {
            return $this->redirectToLoginWithError('Google không cung cấp email đã xác minh.');
        }

        $googleEmail = Str::lower($googleEmail);
        $userByGoogleId = User::withTrashed()->where('google_id', $googleId)->first();
        $userByEmail = User::withTrashed()->where('email', $googleEmail)->first();

        if (
            $userByGoogleId !== null
            && $userByEmail !== null
            && $userByGoogleId->getKey() !== $userByEmail->getKey()
        ) {
            return $this->redirectToLoginWithError('Email Google này không thể liên kết với tài khoản hiện có.');
        }

        $user = $userByGoogleId ?? $userByEmail;

        if ($user?->trashed()) {
            return $this->redirectToLoginWithError('Tài khoản này không thể đăng nhập bằng Google.');
        }

        if ($user !== null && $user->google_id !== null && $user->google_id !== $googleId) {
            return $this->redirectToLoginWithError('Email Google này không thể liên kết với tài khoản hiện có.');
        }

        if ($user !== null && $user->status !== 'active') {
            return $this->redirectToLoginWithError('Tài khoản của bạn đã bị khóa.');
        }

        $googleName = $googleUser->getName();
        $googleName = is_string($googleName) && trim($googleName) !== ''
            ? Str::limit(trim($googleName), 150, '')
            : null;

        $attributes = [
            'email' => $googleEmail,
            'google_id' => $googleId,
            'email_verified_at' => $user?->email_verified_at ?? now(),
            'last_login_at' => now(),
            'full_name' => $user?->full_name ?? $googleName,
        ];

        if ($user === null) {
            $attributes['password'] = Hash::make(Str::random(64));
            $attributes['status'] = 'active';
            $user = new User;
        }

        $user->forceFill($attributes)->save();

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    private function redirectToLoginWithError(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}