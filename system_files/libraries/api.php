<?php

/**
 * Ozi Script JSON API Layer
 * Lets native apps (Android/iOS/Electron), PWAs and scripts consume your
 * cores as JSON endpoints over pretty URLs, e.g.  /api/ping  or  /api/user/id/5
 *
 * Endpoint files are BACKEND cores and live in cores/api/<name>.php
 * (never in system_files). Usage:
 *
 *   api_require_method('GET', 'POST');
 *   $input = api_input();                 // merged JSON body + $_GET + $_POST
 *   api_response(['status' => 'ok', 'data' => $input]);
 */

/**
 * Respond with JSON and exit.
 */
function api_response(mixed $data = [], int $status = 200): void
{
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');

        // Same-origin by default. Add origins with API_ALLOWED_ORIGINS in .env.
        $allowed = function_exists('ozi_app_config')
            ? (array) ozi_app_config('api_allowed_origins', [])
            : [];
        $origin  = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');

        if (in_array('*', $allowed, true)) {
            header('Access-Control-Allow-Origin: *');
        } elseif ($origin !== '' && in_array($origin, $allowed, true)) {
            header('Access-Control-Allow-Origin: ' . $origin);
            header('Vary: Origin');
        }

        header('Access-Control-Allow-Headers: Content-Type, Authorization, Accept');
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Respond with an error envelope.
 */
function api_error(string $message, int $status = 400, array $extra = []): void
{
    $error = array_merge([
        'status'    => 'error',
        'message'   => $message,
        'code'      => 'api_error',
        'request_id' => function_exists('ozi_request_id') ? ozi_request_id() : '',
    ], $extra);

    if (function_exists('ozi_log') && $status >= 500) {
        ozi_log('error', $message, ['status' => $status, 'code' => $error['code']]);
    }

    api_response($error, $status);
}

/**
 * Read request input: JSON body first, then falls back to $_GET/$_POST.
 * Pass a $key to read a single value.
 */
function api_input(?string $key = null, mixed $default = null): mixed
{
    static $parsed = null;
    static $parsedSource = null;

    if ($parsed === null) {
        $raw  = file_get_contents('php://input');
        if (!empty($raw) && str_starts_with(trim($raw), '{')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $parsed = $decoded;
                $parsedSource = 'body';
            }
        }
        if ($parsed === null) {
            $parsed = array_merge($_GET, $_POST);
            $parsedSource = 'request';
        }
    }

    if ($key === null) {
        return $parsed;
    }
    return $parsed[$key] ?? $default;
}

/**
 * Enforce one or more HTTP methods. Responds 405 with an error when mismatched.
 */
function api_require_method(string ...$allowed): void
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if ($method === 'OPTIONS') {
        api_response([], 204);
    }
    if (!in_array($method, array_map('strtoupper', $allowed), true)) {
        header('Allow: ' . implode(', ', array_map('strtoupper', $allowed)));
        api_error('Method not allowed', 405, ['allowed' => array_map('strtoupper', $allowed)]);
    }
}

/**
 * API Router. Reads the pretty-URL params produced by ui_config.php:
 *   /api/<endpoint>/<key>/<value>/<key>/<value>
 * and loads cores/api/<endpoint>.php. The loaded file must call
 * api_response()/api_error() itself.
 */
function ApiDispatch(): void
{
    $endpoint = $_GET['endpoint'] ?? '';

    if ($endpoint === '') {
        api_response(['status' => 'ok', 'name' => ozi_app_config('name'), 'version' => ozi_app_config('version')]);
    }

    // Allow nested endpoints via double underscore, e.g. api_input / auth_login.
    $clean = preg_replace('/[^a-zA-Z0-9_\-]/', '', $endpoint);
    if ($clean === '' || $clean !== $endpoint) {
        api_error('Invalid endpoint', 400);
    }

    if (function_exists('ozi_enforce_security')) {
        ozi_enforce_security('api:' . $clean);
    }

    // Backend endpoints are cores. The system_files path is only checked as
    // a legacy fallback for apps created with older framework versions.
    $root   = dirname(__DIR__, 2);
    $file   = $root . "/cores/api/$clean.php";
    $legacy = $root . "/system_files/api/$clean.php";
    if (!is_file($file) && is_file($legacy)) {
        $file = $legacy;
    }
    if (!is_file($file)) {
        api_error("Endpoint '$clean' not found", 404);
    }

    try {
        require $file;
    } catch (Throwable $e) {
        api_error($e->getMessage(), 500);
    }
    // If the file did not exit() with a response, default to a generic response.
    api_error("Endpoint '$clean' did not return a response", 500);
}

/**
 * Convenience helper for rendering a link to an API endpoint.
 */
function apiLink(string $endpoint, array $params = []): string
{
    $namespace = ozi_app_config('api_namespace', 'api');
    $target = "$namespace&&endpoint=$endpoint";
    foreach ($params as $k => $v) {
        $target .= "&&$k=$v";
    }
    return linkTo($target);
}