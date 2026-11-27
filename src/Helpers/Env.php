<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Reads a config value from the .env file (local dev) or from real
 * environment variables (Railway / Docker), whichever is set.
 */
final class Env
{
    public static function get(string $key, ?string $default = null): ?string
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        if ($value === false || $value === null || $value === '') {
            return $default;
        }

        return (string) $value;
    }
}
