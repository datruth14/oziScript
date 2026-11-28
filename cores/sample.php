<?php
/**
 * Sample backend core.
 *
 * Everything in /cores is backend code: database work, validation and
 * business logic. Cores never print HTML. Register a core with
 * `php ozi create_bk_request <name>` to expose it to screens and clients.
 *
 * Caller parameters are available as normal variables (and as $params).
 */

// Direct file access is blocked (framework-loaded cores define this constant).
if (!defined('OZI_CORE_ALLOWED')) { http_response_code(403); exit('Direct access forbidden.'); }

// Restrict this core to a screen, e.g. ozi_core_require_screen('login');

return [
    'ok'     => true,
    'core'   => 'sample',
    'params' => $params ?? [],
];
