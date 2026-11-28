<?php
/**
 * oziScript backend request caller / dispatcher.
 *
 * Two ways to call a registered core:
 *
 *   1. From PHP (screens, components, other cores):
 *        $data = call_bk_request('saveOrder', ['id' => 12]);
 *
 *   2. From the browser / native app (JSON response):
 *        GET  /bk/saveOrder/id/12
 *        POST /bk/saveOrder        (JSON or form body)
 *        GET  /?bk_request=saveOrder&id=12
 *
 * This file is loaded by system_config.php on every request, but it only
 * *dispatches* when a backend request is actually targeted. Normal page
 * renders are untouched. The CLI never needs to edit this file.
 */

if (!function_exists('ozi_call_bk_request')) {
    /**
     * Call a registered backend request and return whatever its core returns.
     *
     * @throws InvalidArgumentException|RuntimeException
     */
    function ozi_call_bk_request(string $name, array $params = []): mixed
    {
        $key = strtolower(ozi_bk_request_sanitize($name));
        if ($key === '') {
            throw new InvalidArgumentException('Invalid backend request name.');
        }

        $registry = ozi_bk_request_registry();
        if (!isset($registry[$key])) {
            throw new RuntimeException(
                "Backend request '$name' is not registered. Run: php ozi create_bk_request $name"
            );
        }

        return call_user_func($registry[$key], $params);
    }
}

if (!function_exists('call_bk_request')) {
    /**
     * Public helper used by screens/components.
     */
    function call_bk_request(string $name, array $params = []): mixed
    {
        return ozi_call_bk_request($name, $params);
    }
}

if (!function_exists('ozi_bk_request_target')) {
    /**
     * Work out whether the current URL targets a backend request.
     *
     * @return array{name: string, params: array<string,mixed>}
     */
    function ozi_bk_request_target(): array
    {
        $empty = ['name' => '', 'params' => []];

        if (php_sapi_name() === 'cli') {
            return $empty;
        }

        $namespace = function_exists('ozi_app_config')
            ? (string) ozi_app_config('bk_request_namespace', 'bk')
            : 'bk';

        $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
        $baseDir    = dirname($_SERVER['SCRIPT_NAME'] ?? '/');
        $path       = ($baseDir !== '/' && strpos($requestUri, $baseDir) === 0)
            ? substr($requestUri, strlen($baseDir))
            : $requestUri;
        $path     = trim(explode('?', $path)[0], '/');
        $segments = explode('/', $path);

        // Pretty form: /bk/<request>/<key>/<value>/...
        if (($segments[0] ?? '') === $namespace) {
            $name   = ozi_bk_request_sanitize($segments[1] ?? '');
            $params = [];
            $rest   = array_slice($segments, 2);

            for ($i = 0; $i < count($rest); $i += 2) {
                $key = $rest[$i];
                if ($key === '') {
                    continue;
                }
                $params[$key] = $rest[$i + 1] ?? true;
            }

            return ['name' => $name, 'params' => $params];
        }

        // Query form: ?bk_request=<request>
        if (isset($_GET['bk_request'])) {
            return ['name' => ozi_bk_request_sanitize((string) $_GET['bk_request']), 'params' => []];
        }

        return $empty;
    }
}

if (!function_exists('bkLink')) {
    /**
     * Build a pretty URL for a backend request.
     *
     *     bkLink('saveOrder', ['id' => 12])  ->  /bk/saveOrder/id/12
     */
    function bkLink(string $request, array $params = []): string
    {
        $namespace = function_exists('ozi_app_config')
            ? (string) ozi_app_config('bk_request_namespace', 'bk')
            : 'bk';

        $url = '/' . $namespace . '/' . ozi_bk_request_sanitize($request);
        foreach ($params as $key => $value) {
            $url .= '/' . rawurlencode((string) $key) . '/' . rawurlencode((string) $value);
        }

        return $url;
    }
}

if (!function_exists('ozi_bk_dispatch')) {
    /**
     * Run the targeted backend request and answer with JSON.
     *
     * Cores are free to call api_response()/api_error() themselves, in which
     * case they produce their own response. Otherwise the value returned by
     * the core is wrapped in a small JSON envelope.
     */
    function ozi_bk_dispatch(?string $name = null, array $params = []): void
    {
        if (php_sapi_name() === 'cli') {
            return;
        }

        $target = ozi_bk_request_target();

        if ($name === null) {
            $name   = $target['name'];
            $params = $target['params'];
        } else {
            $params = array_merge($target['params'], $params);
        }

        $name = ozi_bk_request_sanitize($name);
        if ($name === '') {
            if (function_exists('api_error')) {
                api_error('Invalid backend request', 400);
            }
            http_response_code(400);
            echo '{"status":"error","message":"Invalid backend request"}';
            exit;
        }

        $obLevel = ob_get_level();
        ob_start();

        try {
            $input  = function_exists('api_input') ? (array) api_input() : [];
            $merged = array_merge($params, $input);

            if (function_exists('ozi_enforce_security')) {
                ozi_enforce_security('bk:' . $name, (string) ($merged['csrf_token'] ?? ''));
            }

            // Screen-scoped cores read this in ozi_core_require_screen().
            $GLOBALS['ozi_bk_token'] = (string) ($merged['bk_token'] ?? '');

            $result = ozi_call_bk_request($name, $merged);
            $output = ob_get_clean();
        } catch (Throwable $e) {
            while (ob_get_level() > $obLevel) {
                ob_end_clean();
            }

            // Log the full exception, but do not leak it to the client.
            $context = [
                'request'   => $name,
                'exception' => get_class($e),
                'message'   => $e->getMessage(),
            ];
            if (function_exists('ozi_log')) {
                ozi_log('error', 'Backend request failed', $context);
            } else {
                error_log('[oziScript] backend request "' . $name . '" failed: ' . $e->getMessage());
            }

            $notFound = ($e instanceof RuntimeException && str_starts_with($e->getMessage(), 'Backend request'));
            $status   = $notFound ? 404 : 500;
            $message  = $notFound ? 'Backend request not found' : 'Backend request failed';
            $code     = $notFound ? 'not_found' : 'backend_error';

            if (function_exists('api_error')) {
                api_error($message, $status, ['request' => $name, 'code' => $code]);
            }
            http_response_code($status);
            echo json_encode([
                'status'     => 'error',
                'message'    => $message,
                'code'       => $code,
                'request'    => $name,
                'request_id' => function_exists('ozi_request_id') ? ozi_request_id() : '',
            ]);
            exit;
        }

        $response = ['status' => 'ok', 'request' => $name];
        if ($result !== null) {
            $response['data'] = $result;
        }
        if ($output !== '') {
            $response['output'] = $output;
        }

        if (function_exists('api_response')) {
            api_response($response);
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }
}
