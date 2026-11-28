<?php

namespace Ozi\Session;

/**
 * Session bootstrap with file and Redis drivers.
 *
 * Use SESSION_DRIVER=redis plus REDIS_HOST/REDIS_PORT for multi-instance
 * deployments. Falls back to a writable shared file path.
 */
final class Session
{
    public static function boot(array $config = [], bool $force = false): void
    {
        if (!$force && (php_sapi_name() === 'cli' || session_status() === PHP_SESSION_ACTIVE)) {
            return;
        }

        $driver = strtolower((string) ($config['driver'] ?? 'file'));

        if ($driver === 'redis' && class_exists('Redis')) {
            ini_set('session.save_handler', 'redis');
            ini_set(
                'session.save_path',
                (string) ($config['host'] ?? '127.0.0.1') . ':' . (int) ($config['port'] ?? 6379)
            );
        } else {
            $path = (string) ($config['path'] ?? sys_get_temp_dir());
            if (!is_dir($path)) {
                mkdir($path, 0775, true);
            }
            session_save_path($path);
        }

        @session_start();
    }
}
