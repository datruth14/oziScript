<?php

use Ozi\Auth\Auth;
use Ozi\Container\Container;
use Ozi\Log\Logger;
use Ozi\Security\Csrf;
use Ozi\Security\RateLimiter;

/**
 * Global service accessors.
 *
 * New code should use these accessors (or inject Ozi\Container\Container).
 * They are also the compatibility layer that keeps older global helpers such
 * as ozi_db_*() working unchanged.
 */

if (!function_exists('ozi_container')) {
    function ozi_container(): Container
    {
        static $container = null;

        if ($container === null) {
            $container = new Container();

            $container->singleton('logger', static function (): Logger {
                $logging = function_exists('ozi_app_config')
                    ? (array) ozi_app_config('logging', [])
                    : [];

                return new Logger(
                    ($logging['file'] ?? null) ?: null,
                    null,
                    (string) ($logging['level'] ?? 'debug')
                );
            });

            $container->singleton('auth', static function (): Auth {
                return new Auth();
            });

            $container->singleton('csrf', static function (): Csrf {
                return new Csrf();
            });

            $container->singleton('rate_limiter', static function (): RateLimiter {
                $directory = function_exists('ozi_env')
                    ? (string) ozi_env('RATE_LIMIT_PATH', '')
                    : '';

                return new RateLimiter($directory !== '' ? $directory : null);
            });

            // Resolved lazily: db_config.php is loaded later in system_setup.
            $container->singleton('db', static function () {
                return function_exists('ozi_db') ? ozi_db() : null;
            });
        }

        return $container;
    }
}

if (!function_exists('ozi_request_id')) {
    function ozi_request_id(): string
    {
        static $id = null;

        if ($id === null) {
            $id = Logger::newRequestId();
        }

        return $id;
    }
}

if (!function_exists('ozi_log')) {
    function ozi_log(string $level, string $message, array $context = []): void
    {
        ozi_container()->get('logger')->log($level, $message, $context);
    }
}

if (!function_exists('ozi_auth')) {
    function ozi_auth(): Auth
    {
        return ozi_container()->get('auth');
    }
}

if (!function_exists('ozi_csrf')) {
    function ozi_csrf(): Csrf
    {
        return ozi_container()->get('csrf');
    }
}

if (!function_exists('ozi_csrf_token')) {
    function ozi_csrf_token(): string
    {
        return ozi_csrf()->token();
    }
}

if (!function_exists('ozi_csrf_field')) {
    function ozi_csrf_field(): string
    {
        return ozi_csrf()->field();
    }
}

if (!function_exists('ozi_csrf_verify')) {
    function ozi_csrf_verify(?string $token): bool
    {
        return ozi_csrf()->verify($token);
    }
}

if (!function_exists('ozi_rate_limiter')) {
    function ozi_rate_limiter(): RateLimiter
    {
        return ozi_container()->get('rate_limiter');
    }
}

if (!function_exists('ozi_rate_limit')) {
    function ozi_rate_limit(string $key, int $limit = 60, int $window = 60): bool
    {
        return ozi_rate_limiter()->hit($key, $limit, $window);
    }
}

if (!function_exists('ozi_service')) {
    function ozi_service(string $id, array $parameters = []): mixed
    {
        return ozi_container()->get($id, $parameters);
    }
}

if (!function_exists('ozi_enforce_security')) {
    /**
     * Apply rate limiting and CSRF checks to mutating web requests.
     * CLI requests are exempt so tests and workers keep working.
     */
    function ozi_enforce_security(string $scope, ?string $csrfToken = null): void
    {
        // CLI workers and tests call cores directly; browser requests are checked.
        if (php_sapi_name() === 'cli') {
            return;
        }

        $security = function_exists('ozi_app_config') ? (array) ozi_app_config('security', []) : [];
        $method   = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $mutating = in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true);
        $ip       = (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');

        $rate = is_array($security['rate_limit'] ?? null) ? $security['rate_limit'] : [];
        if (($rate['enabled'] ?? false) === true) {
            $allowed = ozi_rate_limit(
                $scope . ':' . $ip,
                (int) ($rate['max'] ?? 120),
                (int) ($rate['window'] ?? 60)
            );

            if (!$allowed) {
                if (function_exists('api_error')) {
                    api_error('Too many requests', 429, ['code' => 'rate_limited']);
                }
                http_response_code(429);
                exit('Too many requests.');
            }
        }

        if (!$mutating || ($security['csrf'] ?? false) !== true) {
            return;
        }

        if ($csrfToken === null) {
            $input     = function_exists('api_input') ? (array) api_input() : [];
            $csrfToken = (string) ($input['csrf_token'] ?? '');
        }

        if (!ozi_csrf_verify($csrfToken)) {
            if (function_exists('api_error')) {
                api_error('Invalid CSRF token', 403, ['code' => 'csrf_failed']);
            }
            http_response_code(403);
            exit('Invalid CSRF token.');
        }
    }
}
