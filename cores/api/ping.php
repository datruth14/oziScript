<?php

/*
 * API endpoint core: ping
 * Location: cores/api/ping.php
 * URL: /api/ping
 *
 * Returns the app identity so native clients can verify connectivity + version.
 */

api_require_method('GET', 'POST');

api_response([
    'status'  => 'ok',
    'service' => 'oziScript API',
    'name'    => ozi_app_config('name'),
    'version' => ozi_app_config('version'),
    'time'    => date('c'),
]);