<?php

/**
 * Ozi Script JSON API Layer
 * Lets native apps (Android/iOS/Electron), PWAs and scripts consume your
 * cores as JSON endpoints over pretty URLs, e.g.  /api/ping  or  /api/user/id/5
 *
 * Usage in a core endpoint file (system_files/api/<name>.php):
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
        header('Access-Control-Allow-Origin: *');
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
    api_response(array_merge(['status' => 'error', 'message' => $message], $extra), $status);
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
 * API Router. Reads the pretty-URL params produced by the screen router:
 *   /api/<endpoint>/<key>/<value>/<key>/<value>
 * and loads system_files/api/<endpoint>.php. The loaded file must call
 * api_response()/api_error() itself.
 */
function ApiDispatch(): void
{
    $namespace = ozi_app_config('api_namespace', 'api');
    $endpoint  = $_GET['endpoint'] ?? '';

    if ($endpoint === '') {
        api_response(['status' => 'ok', 'name' => ozi_app_config('name'), 'version' => ozi_app_config('version')]);
    }

    // Allow nested endpoints via double underscore, e.g. api_input / auth_login.
    $clean = preg_replace('/[^a-zA-Z0-9_\-]/', '', $endpoint);
    if ($clean === '' || $clean !== $endpoint) {
        api_error('Invalid endpoint', 400);
    }

    $file = "system_files/api/$clean.php";
    if (!file_exists($file)) {
        api_error("Endpoint '$clean' not found", 404);
    }

    require $file;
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