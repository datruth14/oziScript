<?php

/*
 * API endpoint core: db_status
 * Location: cores/api/db_status.php
 * URL: /api/db_status
 *
 * Quick "is the database working out of the box?" check.
 */

api_require_method('GET', 'POST');

// ozi_db_* helpers are auto-loaded by system_config.php.
$info = ozi_db_info();

api_response([
    'status'    => 'ok',
    'driver'    => $info['driver'],
    'mode'      => $info['mode'],
    'tables'    => $info['tables'],
    'todoCount' => count(ozi_db_all('todos')),
]);
