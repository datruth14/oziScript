<?php

/**
 * Ozi Script App Configuration
 * Single source of truth used by the device bridge, native builds and the CLI.
 *
 * => returns an array
 */

function ozi_app_config(?string $key = null, mixed $default = null): mixed
{
    static $config = null;

    if ($config === null) {
        $originsEnv = function_exists('ozi_env')
            ? (string) ozi_env('API_ALLOWED_ORIGINS', '')
            : '';
        $allowedOrigins = $originsEnv === ''
            ? []
            : array_values(array_filter(array_map('trim', explode(',', $originsEnv))));

        $envValue = static fn (string $key, string $default): string => function_exists('ozi_env')
            ? (string) ozi_env($key, $default)
            : $default;

        $config = [
            // Application identity (used for native package ids and PWA)
            'name'       => 'oziScript App',
            'short_name' => 'oziApp',
            'version'    => '1.0.0',
            'version_code' => 1,
            'package_id' => 'com.ozi.myapp',

            // Base URL the native wrappers load at build time.
            // Override with APP_SERVER_URL in .env for each environment.
            'server_url' => function_exists('ozi_env')
                ? (string) ozi_env('APP_SERVER_URL', 'http://localhost:3000')
                : 'http://localhost:3000',

            // Set to false to block cleartext (http://) traffic in native wrappers.
            'allow_http' => true,

            // What platforms keep the in-app browser for auth flows etc.
            'webview' => [
                'java_script'     => true,
                'dom_storage'     => true,
                'safe_browsing'   => true,
            ],

            // Native features the bridge exposes (toggle before shipping)
            'features' => [
                'battery'      => true,
                'vibrate'      => true,
                'clipboard'    => true,
                'share'        => true,
                'toast'        => true,
                'notifications'=> true,
                'storage'      => true,
                'external'     => true,
                'network'      => true,
            ],

            // Security switches. CSRF is verified for /bk/* and /api/* POSTs.
            'security' => [
                'csrf' => strtolower($envValue('CSRF_ENABLED', 'true')) !== 'false',
                'rate_limit' => [
                    'enabled' => strtolower($envValue('RATE_LIMIT_ENABLED', 'true')) !== 'false',
                    'max'     => (int) $envValue('RATE_LIMIT_MAX', '120'),
                    'window'  => (int) $envValue('RATE_LIMIT_WINDOW', '60'),
                ],
            ],

            // Structured logging. file = null uses system_files/logs/app.log.
            'logging' => [
                'level' => strtolower($envValue('LOG_LEVEL', 'debug')),
                'file'  => $envValue('LOG_FILE', '') ?: null,
            ],

            // API namespace used by the ApiRouter. Change with care.
            'api_namespace' => 'api',

            // Browser origins allowed to call /bk/* and /api/*.
            // Empty means same-origin only. Set API_ALLOWED_ORIGINS in .env.
            'api_allowed_origins' => $allowedOrigins,

            // URL namespace for named backend requests stored in /cores.
            // Example: /bk/saveOrder/id/12
            'bk_request_namespace' => 'bk',

            // App-wide sidebar shell: wraps EVERY screen in a dashboard-style
            // layout (dark sidebar + content column). Set 'enabled' to false
            // to render screens bare again. The brand + links are the single
            // source of navigation for the whole app.
            'sidebar' => [
                'enabled' => false,
                'brand'   => '<i class="fas fa-bolt mr-1"></i>oziScript',
                'links'   => [
                    '<i class="fas fa-gauge-high w-5 text-center"></i> Dashboard'    => linkTo('dashboard'),
                    '<i class="fas fa-home w-5 text-center"></i> Home'               => linkTo('homepage'),
                    '<i class="fas fa-clock-rotate-left w-5 text-center"></i> Updates' => linkTo('updates'),
                    '<i class="fas fa-box-open w-5 text-center"></i> Widgets'        => linkTo('widget'),
                    '<i class="fas fa-database w-5 text-center"></i> API /ping'      => '/api/ping',
                ],
            ],
        ];
    }

    if ($key === null) {
        return $config;
    }

    if (array_key_exists($key, $config)) {
        return $config[$key];
    }

    return $default;
}