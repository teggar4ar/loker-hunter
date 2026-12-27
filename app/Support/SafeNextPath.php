<?php

namespace App\Support;

final class SafeNextPath
{
    public static function resolveOrEmpty(mixed $next): string
    {
        return is_string($next) ? self::resolve($next, '') : '';
    }

    public static function resolve(string $next, string $default): string
    {
        if ($next === '' || ! str_starts_with($next, '/') || str_starts_with($next, '//')) {
            return $default;
        }

        if (str_contains($next, '\\') || preg_match('/[\x00-\x1F\x7F]/', $next) === 1) {
            return $default;
        }

        $parts = parse_url($next);

        if (! is_array($parts)) {
            return $default;
        }

        foreach (['scheme', 'host', 'user', 'pass', 'port'] as $key) {
            if (array_key_exists($key, $parts)) {
                return $default;
            }
        }

        return $next;
    }
}
