<?php

/**
 * Tiny dependency-free .env loader.
 *
 * A project .env is optional and is never committed. Values in it override the
 * defaults that remain in system_files/config/app.php and
 * system_files/config/db_config.php.
 */

if (!function_exists('ozi_env')) {
    function ozi_env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);

        if ($value === false || $value === null || $value === '') {
            return $default;
        }

        return $value;
    }
}

if (!function_exists('ozi_env_load')) {
    function ozi_env_load(?string $file = null): void
    {
        // Tests can set this to keep the environment deterministic.
        if (getenv('OZI_SKIP_DOTENV') === '1') {
            return;
        }

        $file ??= dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . '.env';

        if (!is_file($file) || !is_readable($file)) {
            return;
        }

        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }
            if (!str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $line, 2);
            $key   = trim($key);
            $value = trim($value);

            if ($key === '' || preg_match('/^[A-Z0-9_]+$/', $key) !== 1) {
                continue;
            }

            if (
                strlen($value) >= 2
                && (($value[0] === '"' && str_ends_with($value, '"'))
                    || ($value[0] === "'" && str_ends_with($value, "'")))
            ) {
                $value = substr($value, 1, -1);
            }

            $_ENV[$key]    = $value;
            $_SERVER[$key] = $value;
            putenv("$key=$value");
        }
    }
}

ozi_env_load();
