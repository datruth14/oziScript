<?php

/**
 * Dependency-free smoke tests.
 *
 * Run: php tests/run.php
 */

$root = dirname(__DIR__);
chdir($root);

// Keep the test deterministic: ignore a local .env and use in-memory SQLite.
putenv('OZI_SKIP_DOTENV=1');
$_ENV['OZI_SKIP_DOTENV'] = '1';
$_ENV['DB_DRIVER']       = 'sqlite';
$_ENV['DB_FILE']         = ':memory:';
putenv('DB_DRIVER=sqlite');
putenv('DB_FILE=:memory:');

$failures = 0;

function ozi_test(string $name, bool $ok, string $detail = ''): void
{
    global $failures;

    echo ($ok ? 'PASS ' : 'FAIL ') . $name;
    if ($detail !== '') {
        echo ' - ' . $detail;
    }
    echo "\n";

    if (!$ok) {
        $failures++;
    }
}

// ---------------------------------------------------------------------------
// 1. Lint every PHP file.
// ---------------------------------------------------------------------------
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

$linted = 0;
$bad    = [];

foreach ($iterator as $file) {
    if ($file->getExtension() !== 'php') {
        continue;
    }

    $path = $file->getPathname();
    if (str_contains($path, DIRECTORY_SEPARATOR . '.git' . DIRECTORY_SEPARATOR)) {
        continue;
    }

    $output = [];
    exec(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($path) . ' 2>&1', $output, $code);
    $linted++;

    if ($code !== 0) {
        $bad[] = $path . ': ' . implode(' ', $output);
    }
}

ozi_test(
    'php lint',
    $bad === [],
    $linted . ' files' . ($bad === [] ? '' : '; ' . implode('; ', $bad))
);

// ---------------------------------------------------------------------------
// 2. Boot the framework and exercise the global helpers.
// ---------------------------------------------------------------------------
require $root . '/system_config.php';

ozi_test('helpers autoloaded', function_exists('ozi_db_all') && function_exists('ozi_db_migrate'));
ozi_test('core guard defined', defined('OZI_CORE_ALLOWED'));
ozi_test('backend dispatcher present', is_callable('call_bk_request'));

// ---------------------------------------------------------------------------
// 3. Cores, container and security helpers (no database required).
// ---------------------------------------------------------------------------
$coreResult = ozi_run_core('sample', ['hello' => 'world']);
ozi_test(
    'sample core via dispatcher',
    is_array($coreResult)
    && ($coreResult['core'] ?? '') === 'sample'
    && ($coreResult['params']['hello'] ?? '') === 'world'
);

ozi_test('container resolves services', ozi_container()->has('db') && is_object(ozi_auth()));
ozi_test('csrf token issued', strlen(ozi_csrf_token()) === 64);
ozi_test('csrf verifies', ozi_csrf_verify(ozi_csrf_token()));
ozi_test('csrf rejects bad token', !ozi_csrf_verify('not-the-token'));

ozi_auth()->login(['id' => 1, 'name' => 'Tester'], ['admin']);
ozi_test('auth login/roles', ozi_auth()->check() && ozi_auth()->hasRole('admin') && ozi_auth()->can('anything'));
ozi_auth()->logout();
ozi_test('auth logout', !ozi_auth()->check());

ozi_rate_limiter()->reset('smoke:key');
ozi_test('rate limit allows first', ozi_rate_limit('smoke:key', 1, 60));
ozi_test('rate limit blocks second', !ozi_rate_limit('smoke:key', 1, 60));
ozi_rate_limiter()->reset('smoke:key');

ozi_log('info', 'smoke test log', ['source' => 'tests']);
$logFile = dirname(__DIR__) . '/system_files/logs/app.log';
ozi_test('structured log written', is_file($logFile) && str_contains((string) file_get_contents($logFile), 'smoke test log'));

// Real SQLite tests need pdo_sqlite. CI installs it; some local sandboxes do not.
$pdoDrivers = class_exists('PDO') ? PDO::getAvailableDrivers() : [];
if (!in_array('sqlite', $pdoDrivers, true)) {
    echo "NOTE: The DB helper tests will run fully in CI; this sandbox still has no pdo_sqlite, so real SQLite calls can’t execute here.\n";
    echo "Skipping DB helper tests.\n";
    exit($failures === 0 ? 0 : 1);
}

$info = ozi_db_info();
ozi_test('sqlite driver', $info['driver'] === 'sqlite', $info['driver']);
ozi_test('in-memory database', $info['file'] === ':memory:', $info['file']);
ozi_test(
    'default tables',
    in_array('todos', $info['tables'], true) && in_array('app_settings', $info['tables'], true),
    implode(', ', $info['tables'])
);

$id  = ozi_db_insert('todos', ['text' => 'unit test', 'done' => 0]);
$row = ozi_db_find('todos', $id);
ozi_test('insert/find', $row !== null && $row['text'] === 'unit test');

$updated = ozi_db_update('todos', $id, ['done' => 1]);
$after   = ozi_db_find('todos', $id);
ozi_test('update', $updated && $after !== null && (int) $after['done'] === 1);

$rows = ozi_db_query('SELECT * FROM todos WHERE done = ?', [1]);
ozi_test('prepared query', count($rows) === 1, (string) count($rows));

ozi_test('delete', ozi_db_delete('todos', $id) && ozi_db_find('todos', $id) === null);

// ---------------------------------------------------------------------------
// 4. Transactions and migrations (require pdo_sqlite).
// ---------------------------------------------------------------------------
$committedId = ozi_db_transaction(static function ($db): int {
    return $db->insert('todos', ['text' => 'tx commit', 'done' => 0]);
});
ozi_test('transaction commit', ozi_db_find('todos', $committedId) !== null);
ozi_db_delete('todos', $committedId);

try {
    ozi_db_transaction(static function ($db): void {
        $db->insert('todos', ['text' => 'tx rollback', 'done' => 0]);
        throw new RuntimeException('rollback test');
    });
} catch (RuntimeException $e) {
    // Expected.
}
$rolledBack = ozi_db_query('SELECT * FROM todos WHERE text = ?', ['tx rollback']);
ozi_test('transaction rollback', $rolledBack === []);

$first  = ozi_db_migrate();
$second = ozi_db_migrate();

ozi_test(
    'migration baseline',
    isset($first[0]) && $first[0]['version'] === '1',
    $first[0]['status'] ?? 'missing'
);
ozi_test(
    'migration idempotent',
    isset($second[0]) && $second[0]['status'] === 'skipped',
    $second[0]['status'] ?? 'missing'
);

$migrationDir = $root . '/system_files/migrations';
$smokeFile    = $migrationDir . '/9999_smoke.php';
file_put_contents(
    $smokeFile,
    "<?php\nreturn [\n"
    . "  'up' => 'CREATE TABLE ozi_smoke (id INTEGER PRIMARY KEY)',\n"
    . "  'down' => 'DROP TABLE ozi_smoke'\n"
    . "];\n"
);

try {
    ozi_db_migrate(ozi_db_migration_files($migrationDir));
    ozi_test('migration applied', in_array('ozi_smoke', ozi_db_info()['tables'], true));

    ozi_db_rollback('9999_smoke', $migrationDir);
    ozi_test('migration rolled back', !in_array('ozi_smoke', ozi_db_info()['tables'], true));
} finally {
    if (is_file($smokeFile)) {
        unlink($smokeFile);
    }
}

exit($failures === 0 ? 0 : 1);
