<?php

/**
 * PHPUnit bootstrap: deterministic, in-memory framework boot.
 */

$root = dirname(__DIR__);
chdir($root);

putenv('OZI_SKIP_DOTENV=1');
$_ENV['OZI_SKIP_DOTENV'] = '1';
$_ENV['DB_DRIVER']       = 'sqlite';
$_ENV['DB_FILE']         = ':memory:';
putenv('DB_DRIVER=sqlite');
putenv('DB_FILE=:memory:');

require $root . '/system_config.php';
