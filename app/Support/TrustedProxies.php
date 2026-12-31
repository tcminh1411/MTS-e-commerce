<?php

namespace App\Support;

final class TrustedProxies
{
    public static function settings(string $value): array
    {
        $proxies = trim($value) === '' ? [] : array_map('trim', explode(',', $value));
        $valid = self::valid($proxies);

        // Ignore all forwarded headers if even one entry is invalid.
        return ['proxies' => $valid ? $proxies : [], 'valid' => $valid];
    }

    public static function valid(array|string $proxies): bool
    {
        foreach (is_array($proxies) ? $proxies : explode(',', $proxies) as $proxy) {
            [$address, $prefix] = array_pad(explode('/', trim($proxy), 2), 2, null);
            if (! filter_var($address, FILTER_VALIDATE_IP)) {
                return false;
            }
            $max = str_contains($address, ':') ? 128 : 32;
            if ($prefix !== null && (! ctype_digit($prefix) || (int) $prefix < 1 || (int) $prefix > $max)) {
                return false;
            }
        }

        return true;
    }
}
