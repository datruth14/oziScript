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
        $config = [
            // Application identity (used for native package ids and PWA)
            'name'       => 'oziScript App',
            'short_name' => 'oziApp',
            'version'    => '1.0.0',
            'version_code' => 1,
            'package_id' => 'com.ozi.myapp',

            // Base URL the native wrappers load at build time.
            // Leave "http://localhost:3000" for local development.
            'server_url' => 'http://localhost:3000',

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

            // API namespace used by the ApiRouter. Change with care.
            'api_namespace' => 'api',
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