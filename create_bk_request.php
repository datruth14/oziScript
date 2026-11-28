<?php
/**
 * oziScript backend request registry.
 *
 * ALL backend / business logic lives in /cores (see AGENT.md). A "backend
 * request" is simply a core file (cores/<name>.php) that has been registered
 * here so screens, AJAX calls and native clients can invoke it by name.
 *
 * The CLI command:
 *
 *     php ozi create_bk_request <name>
 *
 * creates cores/<name>.php and appends one small wrapper at the bottom of
 * this file. You normally do not need to edit the helpers below.
 */

// Marks cores as framework-loaded. A direct hit on /cores/<file>.php never
// boots index.php, so this constant is absent and the core's guard exits.
if (!defined('OZI_CORE_ALLOWED')) {
    define('OZI_CORE_ALLOWED', true);
}

if (!function_exists('ozi_bk_request_sanitize')) {
    /**
     * Keep request names to safe filename characters (no dots or slashes).
     */
    function ozi_bk_request_sanitize(string $name): string
    {
        $name = trim($name);
        if ($name === '' || str_contains($name, "\0")) {
            return '';
        }

        return (string) preg_replace('/[^a-zA-Z0-9_\-]/', '', $name);
    }
}

if (!function_exists('ozi_bk_request_wrapper_name')) {
    /**
     * PHP-safe function name for a registered core (dashes become underscores).
     */
    function ozi_bk_request_wrapper_name(string $name): string
    {
        return 'bk_' . preg_replace('/[^a-zA-Z0-9]/', '_', ozi_bk_request_sanitize($name));
    }
}

if (!function_exists('ozi_bk_request_registry')) {
    /**
     * Return the name => handler map. Created lazily so this file can be
     * loaded from the CLI as well as from the web entry point.
     */
    function ozi_bk_request_registry(): array
    {
        if (!isset($GLOBALS['ozi_bk_requests']) || !is_array($GLOBALS['ozi_bk_requests'])) {
            $GLOBALS['ozi_bk_requests'] = [];
        }

        return $GLOBALS['ozi_bk_requests'];
    }
}

if (!function_exists('ozi_register_bk_request')) {
    /**
     * Register a backend request handler under a public name.
     */
    function ozi_register_bk_request(string $name, callable $handler): void
    {
        $key = strtolower(ozi_bk_request_sanitize($name));
        if ($key === '') {
            return;
        }

        if (!isset($GLOBALS['ozi_bk_requests']) || !is_array($GLOBALS['ozi_bk_requests'])) {
            $GLOBALS['ozi_bk_requests'] = [];
        }

        $GLOBALS['ozi_bk_requests'][$key] = $handler;
    }
}

if (!function_exists('ozi_run_core')) {
    /**
     * Execute a core file from /cores with the given parameters in scope.
     *
     * The core may `return` data (recommended) or echo its own response (for
     * example by calling api_response()). Returned data is what callers of
     * call_bk_request() / ozi_call_bk_request() receive.
     *
     * @throws InvalidArgumentException|RuntimeException
     */
    function ozi_run_core(string $name, array $params = []): mixed
    {
        $name = ozi_bk_request_sanitize($name);
        if ($name === '') {
            throw new InvalidArgumentException('Invalid backend request name.');
        }

        $file = __DIR__ . '/cores/' . $name . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("Core '$name' was not found in cores/.");
        }

        return (static function () use ($file, $params): mixed {
            // Parameters are available to the core as normal variables.
            extract($params, EXTR_SKIP);

            $result = require $file;

            // A plain PHP file with no return statement returns 1; normalise
            // that to null so callers can rely on meaningful return values.
            return ($result === 1) ? null : $result;
        })();
    }
}

if (!function_exists('ozi_screen_token')) {
    /**
     * Issue (or reuse) a per-session token for a screen.
     *
     * Put it in the screen markup so its JavaScript can send it back with
     * backend requests:  <script>const BK_TOKEN = <?= json_encode(ozi_screen_token('login')) ?>;</script>
     */
    function ozi_screen_token(string $screen): string
    {
        $screen = ozi_bk_request_sanitize($screen);
        if ($screen === '' || session_status() !== PHP_SESSION_ACTIVE) {
            return '';
        }

        $key = '_ozi_bk_' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '_', $screen));
        if (empty($_SESSION[$key]) || !is_string($_SESSION[$key])) {
            $_SESSION[$key] = bin2hex(random_bytes(16));
        }

        return $_SESSION[$key];
    }
}

if (!function_exists('ozi_verify_screen_token')) {
    /**
     * Constant-time check of a token issued for a screen.
     */
    function ozi_verify_screen_token(string $screen, string $token): bool
    {
        if ($token === '' || session_status() !== PHP_SESSION_ACTIVE) {
            return false;
        }

        $key      = '_ozi_bk_' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '_', ozi_bk_request_sanitize($screen)));
        $expected = $_SESSION[$key] ?? '';

        return is_string($expected) && $expected !== '' && hash_equals($expected, $token);
    }
}

if (!function_exists('ozi_core_require_screen')) {
    /**
     * Screen-scope guard for a core. Call this at the top of a core file.
     *
     * Pass one or more screen names. The core runs when:
     *   - it is called while that screen is rendering (PHP call), or
     *   - the request carries a valid bk_token issued by that screen (AJAX).
     *
     * @throws RuntimeException
     */
    function ozi_core_require_screen(string $screen, string ...$others): void
    {
        $allowed = [];
        foreach (array_merge([$screen], $others) as $name) {
            $clean = strtolower(ozi_bk_request_sanitize($name));
            if ($clean !== '') {
                $allowed[$clean] = true;
            }
        }

        if ($allowed === []) {
            throw new RuntimeException('No valid screen was configured for this core.');
        }

        // Direct PHP call from a component while the screen is rendering.
        $current = strtolower((string) ($GLOBALS['ozi_current_screen'] ?? ''));
        if ($current !== '' && isset($allowed[$current])) {
            return;
        }

        // AJAX / native call: the screen's token must come back with the request.
        $token = (string) ($GLOBALS['ozi_bk_token'] ?? '');
        foreach (array_keys($allowed) as $name) {
            if ($token !== '' && ozi_verify_screen_token($name, $token)) {
                return;
            }
        }

        throw new RuntimeException(
            'Core is only callable from the screen(s): ' . implode(', ', array_keys($allowed))
        );
    }
}

// ---------------------------------------------------------------------------
// Registered backend requests.
// Managed by: php ozi create_bk_request <name> / php ozi delete_bk_request <name>
// ---------------------------------------------------------------------------

// ozi:bk_request:sample:start
function bk_sample(array $params = [])
{
    //require "cores/cores_files/db_config.php";
    return ozi_run_core('sample', $params);
}
ozi_register_bk_request('sample', 'bk_sample');
// ozi:bk_request:sample:end

