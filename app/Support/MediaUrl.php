<?php

namespace App\Support;

class MediaUrl
{
    /**
     * Chuyển đổi đường dẫn lưu trữ hoặc URL ngoài thành đường dẫn web hợp lệ.
     */
    public static function resolve(?string $path, ?string $fallback = null): ?string
    {
        $path = $path !== null ? trim($path) : '';

        if ($path === '') {
            return $fallback;
        }

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return self::isSafeUrl($path) ? $path : $fallback;
        }

        if (str_starts_with($path, '/storage/') || str_starts_with($path, '/images/')) {
            return $path;
        }

        if (str_starts_with($path, 'storage/')) {
            return '/' . $path;
        }

        return '/storage/' . ltrim($path, '/');
    }

    /**
     * Chỉ cho phép đường dẫn tương đối an toàn hoặc HTTP/HTTPS URL.
     */
    public static function isSafeUrl(?string $value): bool
    {
        if ($value === null || trim($value) === '') {
            return true;
        }

        $trimmed = trim($value);

        if (str_starts_with($trimmed, '/')) {
            return ! str_starts_with($trimmed, '//');
        }

        if (preg_match('/^[a-zA-Z0-9_\-\.\/]+$/', $trimmed)) {
            return ! str_contains($trimmed, '..');
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL)) {
            $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));

            return in_array($scheme, ['http', 'https'], true);
        }

        return false;
    }
}
