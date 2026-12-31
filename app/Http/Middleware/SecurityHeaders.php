<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Áp dụng xử lý header bảo mật cho request. */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(), microphone=(), camera=()');

        if ($request->is('admin', 'admin/*', 'orders', 'orders/*', 'checkout', 'checkout/*', 'cart', 'cart/*', 'profile', 'addresses*', 'vnpay/*', 'login', 'register', 'reset-password/*',
            'dashboard', 'wishlist', 'wishlist/*', 'chatbot', 'auth/google/*', 'api/auth/google/callback',
            'forgot-password', 'reset-password', 'verify-email', 'verify-email/*', 'email/verification-notification',
            'confirm-password', 'password', 'logout')) {
            $response->headers->set('Cache-Control', 'private, no-store');
            $response->headers->set('Referrer-Policy', 'no-referrer');
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $csp = implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net",
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net",
            "img-src 'self' data: https: blob:",
            "font-src 'self' https://fonts.bunny.net",
            "connect-src 'self' https://api.groq.com",
            "base-uri 'self'",
            "object-src 'none'",
        ]);
        $response->headers->set('Content-Security-Policy', $csp);

        return $response;
    }
}
