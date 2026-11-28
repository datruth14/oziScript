<?php

/**
 * Dependency-free PSR-4 autoloader.
 *
 * composer.json already declares Ozi\ => src/. When Composer is installed its
 * autoloader takes over; otherwise this loader keeps the framework usable on
 * plain PHP hosting.
 */

if (!function_exists('ozi_psr4_autoload')) {
    function ozi_psr4_autoload(string $class): void
    {
        $prefix = 'Ozi\\';

        if (!str_starts_with($class, $prefix)) {
            return;
        }

        $relative = substr($class, strlen($prefix));
        $file     = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'src'
            . DIRECTORY_SEPARATOR . str_replace('\\', DIRECTORY_SEPARATOR, $relative)
            . '.php';

        if (is_file($file)) {
            require $file;
        }
    }
}

if (!function_exists('ozi_autoloader_registered')) {
    function ozi_autoloader_registered(): bool
    {
        foreach (spl_autoload_functions() ?: [] as $loader) {
            if (is_array($loader) && $loader[0] === 'ozi_psr4_autoload') {
                return true;
            }
            if ($loader === 'ozi_psr4_autoload') {
                return true;
            }
        }

        return false;
    }
}

if (!ozi_autoloader_registered()) {
    spl_autoload_register('ozi_psr4_autoload');
}
