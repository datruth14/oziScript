<?php

/**
 * oziScript database configuration.
 *
 * ONE DEFAULT DATABASE
 * --------------------
 * Every app ships with a single SQLite database file: ./database.sql
 * The schema is built into this file, so nothing else is needed.
 *
 * MYSQL
 * -----
 * Set 'driver' => 'mysql' and fill in the credentials below. The ozi_db_*
 * helpers stay the same, so no core code needs to change.
 *
 * This file is auto-loaded by system_config.php for every request.
 */

$oziDbRoot = dirname(__DIR__, 2);
$oziEnv    = static fn (string $key, mixed $default = null): mixed => function_exists('ozi_env')
    ? ozi_env($key, $default)
    : $default;

$oziDbFile = (string) $oziEnv('DB_FILE', '');
if ($oziDbFile === '') {
    // The only database file shipped with the framework.
    $oziDbFile = $oziDbRoot . DIRECTORY_SEPARATOR . 'database.sql';
} elseif (
    !str_starts_with($oziDbFile, ':')
    && $oziDbFile[0] !== DIRECTORY_SEPARATOR
    && $oziDbFile[0] !== '/'
    && $oziDbFile[0] !== '\\'
    && preg_match('/^[A-Za-z]:/', $oziDbFile) !== 1
) {
    // Resolve relative .env paths from the project root.
    $oziDbFile = $oziDbRoot . DIRECTORY_SEPARATOR . $oziDbFile;
}

$ozi_db_config = [
    // 'sqlite' or 'mysql'. Defaults here can be overridden by .env.
    'driver' => strtolower((string) $oziEnv('DB_DRIVER', 'sqlite')),

    'sqlite' => [
        'file' => $oziDbFile,
    ],

    'mysql' => [
        'host'    => (string) $oziEnv('DB_HOST', 'localhost'),
        'port'    => (int) $oziEnv('DB_PORT', 3306),
        'name'    => (string) $oziEnv('DB_NAME', ''),
        'user'    => (string) $oziEnv('DB_USER', 'root'),
        'pass'    => (string) $oziEnv('DB_PASS', ''),
        'charset' => (string) $oziEnv('DB_CHARSET', 'utf8mb4'),
    ],
];

if (!function_exists('ozi_db_config')) {
    function ozi_db_config(): array
    {
        global $ozi_db_config;

        return is_array($ozi_db_config) ? $ozi_db_config : [];
    }
}

if (!class_exists('OziDbStore')) {
    /**
     * Small driver-independent database wrapper.
     * Uses SQLite by default, MySQL when configured.
     */
    final class OziDbStore
    {
        private string $driver = 'sqlite';
        private string $mode = 'pdo';
        private $pdo = null;
        private $mysqli = null;
        private string $databaseFile = '';

        public function __construct(array $config)
        {
            $this->driver = strtolower((string) ($config['driver'] ?? 'sqlite'));

            if ($this->driver === 'mysql') {
                $this->connectMysql($config['mysql'] ?? []);
                return;
            }

            $this->connectSqlite($config['sqlite'] ?? []);
        }

        /* ------------------------------------------------------------------ */
        /* Connection setup                                                   */
        /* ------------------------------------------------------------------ */

        private function connectPdo(string $dsn, string $user = '', string $pass = '')
        {
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ];

            if (str_starts_with($dsn, 'mysql:')) {
                $options[PDO::ATTR_EMULATE_PREPARES] = false;
            }

            return new PDO($dsn, $user, $pass, $options);
        }

        private function sqliteSchema(): string
        {
            return <<<'SQL'
CREATE TABLE IF NOT EXISTS todos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    text TEXT NOT NULL,
    done INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS app_settings (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    key TEXT NOT NULL UNIQUE,
    value TEXT
);

INSERT OR IGNORE INTO app_settings (key, value) VALUES ('app', 'oziScript');
SQL;
        }

        private function connectSqlite(array $sqlite): void
        {
            if (!class_exists('PDO') || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
                throw new RuntimeException(
                    'The default database needs the PHP pdo_sqlite extension. Enable it, or switch to MySQL in system_files/config/db_config.php.'
                );
            }

            $root             = dirname(__DIR__, 2);
            $this->databaseFile = (string) ($sqlite['file'] ?? $root . DIRECTORY_SEPARATOR . 'database.sql');
            $directory        = dirname($this->databaseFile);

            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            $this->mode = 'pdo';
            $this->pdo  = $this->connectPdo('sqlite:' . $this->databaseFile);
            $this->initSqlite();
        }

        private function initSqlite(): void
        {
            $sql = preg_replace('/^\s*--.*$/m', '', $this->sqliteSchema()) ?? '';

            foreach (explode(';', $sql) as $statement) {
                $statement = trim($statement);
                if ($statement !== '') {
                    $this->pdo->exec($statement);
                }
            }

            $count = (int) $this->pdo->query('SELECT COUNT(*) FROM todos')->fetchColumn();
            if ($count === 0) {
                $this->pdo->exec(
                    "INSERT INTO todos (text, done) VALUES ('Try editing components/todo.php', 0)"
                );
            }
        }

        private function connectMysql(array $mysql): void
        {
            $host    = (string) ($mysql['host'] ?? 'localhost');
            $port    = (int) ($mysql['port'] ?? 3306);
            $name    = (string) ($mysql['name'] ?? '');
            $user    = (string) ($mysql['user'] ?? 'root');
            $pass    = (string) ($mysql['pass'] ?? '');
            $charset = (string) ($mysql['charset'] ?? 'utf8mb4');

            if ($name === '') {
                throw new RuntimeException(
                    'MySQL is enabled but no database name is set. Edit system_files/config/db_config.php.'
                );
            }

            if (class_exists('PDO') && in_array('mysql', PDO::getAvailableDrivers(), true)) {
                $this->mode = 'pdo';
                $this->pdo  = $this->connectPdo(
                    "mysql:host=$host;port=$port;dbname=$name;charset=$charset",
                    $user,
                    $pass
                );
                return;
            }

            if (class_exists('mysqli')) {
                $this->mode = 'mysqli';
                mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

                try {
                    $this->mysqli = new mysqli($host, $user, $pass, $name, $port);
                    $this->mysqli->set_charset($charset);
                } catch (Throwable $e) {
                    throw new RuntimeException('MySQL connection failed: ' . $e->getMessage());
                }
                return;
            }

            throw new RuntimeException('MySQL requires the pdo_mysql or mysqli PHP extension.');
        }

        /* ------------------------------------------------------------------ */
        /* Safety helpers                                                     */
        /* ------------------------------------------------------------------ */

        private function identifier(string $name): string
        {
            $name = trim($name);
            if ($name === '' || preg_match('/^[a-zA-Z0-9_]+$/', $name) !== 1) {
                throw new InvalidArgumentException("Unsafe SQL identifier: $name");
            }

            // Backticks work in both SQLite and MySQL.
            return '`' . $name . '`';
        }

        private function paramTypes(array $params): string
        {
            $types = '';
            foreach ($params as $value) {
                if (is_int($value)) {
                    $types .= 'i';
                } elseif (is_float($value)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
            }

            return $types;
        }

        /* ------------------------------------------------------------------ */
        /* Low-level helpers                                                  */
        /* ------------------------------------------------------------------ */

        private function pdoAll(string $sql, array $params = []): array
        {
            $statement = $this->pdo->prepare($sql);
            $statement->execute($params);

            return $statement->fetchAll(PDO::FETCH_ASSOC);
        }

        private function mysqliAll(string $sql, array $params = []): array
        {
            $statement = mysqli_prepare($this->mysqli, $sql);
            if ($statement === false) {
                throw new RuntimeException(mysqli_error($this->mysqli));
            }

            if ($params !== []) {
                $references = [];
                foreach ($params as $index => &$value) {
                    $references[$index] = &$value;
                }
                unset($value);
                mysqli_stmt_bind_param($statement, $this->paramTypes($params), ...$references);
            }

            if (!mysqli_stmt_execute($statement)) {
                $error = mysqli_stmt_error($statement);
                mysqli_stmt_close($statement);
                throw new RuntimeException($error);
            }

            $result = mysqli_stmt_get_result($statement);
            $rows   = [];
            if ($result !== false) {
                while ($row = mysqli_fetch_assoc($result)) {
                    $rows[] = $row;
                }
                mysqli_free_result($result);
            }
            mysqli_stmt_close($statement);

            return $rows;
        }

        private function mysqliExec(string $sql, array $params = []): int
        {
            $statement = mysqli_prepare($this->mysqli, $sql);
            if ($statement === false) {
                throw new RuntimeException(mysqli_error($this->mysqli));
            }

            if ($params !== []) {
                $references = [];
                foreach ($params as $index => &$value) {
                    $references[$index] = &$value;
                }
                unset($value);
                mysqli_stmt_bind_param($statement, $this->paramTypes($params), ...$references);
            }

            if (!mysqli_stmt_execute($statement)) {
                $error = mysqli_stmt_error($statement);
                mysqli_stmt_close($statement);
                throw new RuntimeException($error);
            }

            $affected = mysqli_stmt_affected_rows($statement);
            mysqli_stmt_close($statement);

            return max(0, (int) $affected);
        }

        /* ------------------------------------------------------------------ */
        /* Public API                                                         */
        /* ------------------------------------------------------------------ */

        public function query(string $sql, array $params = []): array
        {
            if ($this->mode === 'pdo') {
                return $this->pdoAll($sql, $params);
            }

            return $this->mysqliAll($sql, $params);
        }

        public function exec(string $sql, array $params = []): int
        {
            if ($this->mode === 'pdo') {
                $statement = $this->pdo->prepare($sql);
                $statement->execute($params);

                return $statement->rowCount();
            }

            return $this->mysqliExec($sql, $params);
        }

        public function all(string $table): array
        {
            $table = $this->identifier($table);

            return $this->query("SELECT * FROM $table");
        }

        public function find(string $table, int $id): ?array
        {
            $table = $this->identifier($table);
            $rows  = $this->query("SELECT * FROM $table WHERE id = ? LIMIT 1", [$id]);

            return $rows[0] ?? null;
        }

        public function insert(string $table, array $data): int
        {
            $table = $this->identifier($table);
            unset($data['id']);

            if ($data === []) {
                throw new InvalidArgumentException('No columns supplied for insert.');
            }

            $columns      = array_keys($data);
            $quoted       = [];
            $placeholders = [];

            foreach ($columns as $column) {
                $quoted[]       = $this->identifier((string) $column);
                $placeholders[] = '?';
            }

            $sql = 'INSERT INTO ' . $table
                . ' (' . implode(', ', $quoted) . ')'
                . ' VALUES (' . implode(', ', $placeholders) . ')';

            $this->exec($sql, array_values($data));

            return $this->lastInsertId();
        }

        public function update(string $table, int $id, array $data): bool
        {
            $table = $this->identifier($table);
            unset($data['id']);

            if ($data === []) {
                return false;
            }

            $sets   = [];
            $params = [];

            foreach ($data as $column => $value) {
                $sets[]   = $this->identifier((string) $column) . ' = ?';
                $params[] = $value;
            }
            $params[] = $id;

            $sql = 'UPDATE ' . $table . ' SET ' . implode(', ', $sets) . ' WHERE id = ?';

            return $this->exec($sql, $params) > 0;
        }

        public function delete(string $table, int $id): bool
        {
            $sql = 'DELETE FROM ' . $this->identifier($table) . ' WHERE id = ?';

            return $this->exec($sql, [$id]) > 0;
        }

        public function lastInsertId(): int
        {
            if ($this->mode === 'pdo') {
                return (int) $this->pdo->lastInsertId();
            }

            return (int) mysqli_insert_id($this->mysqli);
        }

        public function tables(): array
        {
            if ($this->mode === 'pdo') {
                if ($this->driver === 'sqlite') {
                    $rows = $this->query(
                        "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"
                    );

                    return array_column($rows, 'name');
                }

                $rows = $this->query('SHOW TABLES');

                return array_values(array_map('current', $rows));
            }

            $rows = $this->mysqliAll('SHOW TABLES');

            return array_values(array_map('current', $rows));
        }

        /**
         * Run a callback inside a transaction with automatic rollback.
         */
        public function transaction(callable $callback): mixed
        {
            if ($this->mode === 'pdo') {
                $this->pdo->beginTransaction();

                try {
                    $result = $callback($this);
                    $this->pdo->commit();

                    return $result;
                } catch (Throwable $e) {
                    if ($this->pdo->inTransaction()) {
                        $this->pdo->rollBack();
                    }
                    throw $e;
                }
            }

            $this->mysqli->begin_transaction();

            try {
                $result = $callback($this);
                $this->mysqli->commit();

                return $result;
            } catch (Throwable $e) {
                $this->mysqli->rollback();
                throw $e;
            }
        }

        public function info(): array
        {
            return [
                'driver' => $this->driver,
                'mode'   => $this->mode,
                'file'   => $this->driver === 'sqlite' ? $this->databaseFile : '',
                'tables' => $this->tables(),
            ];
        }

        public function raw()
        {
            return $this->pdo ?? $this->mysqli;
        }

        public function pdo()
        {
            return $this->pdo;
        }

        public function mysqli()
        {
            return $this->mysqli;
        }
    }
}

if (!class_exists('OziDbProxy')) {
    /**
     * Lazy $conn alias: connects on first use, not on page load.
     */
    final class OziDbProxy
    {
        public function __call(string $method, array $arguments)
        {
            return ozi_db()->$method(...$arguments);
        }
    }
}

if (!function_exists('ozi_db')) {
    function ozi_db(): OziDbStore
    {
        static $store = null;

        if ($store === null) {
            $store = new OziDbStore(ozi_db_config());
        }

        return $store;
    }
}

if (!function_exists('ozi_db_driver')) {
    function ozi_db_driver(): string
    {
        return ozi_db()->info()['driver'];
    }
}

if (!function_exists('ozi_db_info')) {
    function ozi_db_info(): array
    {
        return ozi_db()->info();
    }
}

if (!function_exists('ozi_db_all')) {
    function ozi_db_all(string $table): array
    {
        return ozi_db()->all($table);
    }
}

if (!function_exists('ozi_db_find')) {
    function ozi_db_find(string $table, int $id): ?array
    {
        return ozi_db()->find($table, $id);
    }
}

if (!function_exists('ozi_db_insert')) {
    function ozi_db_insert(string $table, array $data): int
    {
        return ozi_db()->insert($table, $data);
    }
}

if (!function_exists('ozi_db_update')) {
    function ozi_db_update(string $table, int $id, array $data): bool
    {
        return ozi_db()->update($table, $id, $data);
    }
}

if (!function_exists('ozi_db_delete')) {
    function ozi_db_delete(string $table, int $id): bool
    {
        return ozi_db()->delete($table, $id);
    }
}

if (!function_exists('ozi_db_query')) {
    function ozi_db_query(string $sql, array $params = []): array
    {
        return ozi_db()->query($sql, $params);
    }
}

if (!function_exists('ozi_db_exec')) {
    function ozi_db_exec(string $sql, array $params = []): int
    {
        return ozi_db()->exec($sql, $params);
    }
}

if (!function_exists('ozi_db_last_id')) {
    function ozi_db_last_id(): int
    {
        return ozi_db()->lastInsertId();
    }
}

if (!function_exists('ozi_db_transaction')) {
    function ozi_db_transaction(callable $callback): mixed
    {
        return ozi_db()->transaction($callback);
    }
}

if (!function_exists('ozi_db_run_sql_string')) {
    function ozi_db_run_sql_string(OziDbStore $db, string $sql): void
    {
        foreach (explode(';', $sql) as $statement) {
            $statement = trim($statement);
            if ($statement !== '') {
                $db->exec($statement);
            }
        }
    }
}

if (!function_exists('ozi_db_migration_files')) {
    /**
     * Load versioned migration files from a directory.
     *
     * A file may perform work directly with $db, return a SQL string, or
     * return ['up' => ..., 'down' => ...] for reversible migrations.
     */
    function ozi_db_migration_files(string $directory): array
    {
        $directory = rtrim($directory, '/\\');
        $files     = glob($directory . DIRECTORY_SEPARATOR . '*.php') ?: [];
        sort($files, SORT_STRING);

        $migrations = [];
        foreach ($files as $file) {
            $version = basename($file, '.php');
            $migrations[$version] = static function (OziDbStore $db) use ($file): void {
                $result = require $file;

                if (is_array($result)) {
                    $up = $result['up'] ?? null;
                    if (is_callable($up)) {
                        $up($db);
                    } elseif (is_string($up)) {
                        ozi_db_run_sql_string($db, $up);
                    }
                    return;
                }

                if (is_string($result)) {
                    ozi_db_run_sql_string($db, $result);
                }
            };
        }

        return $migrations;
    }
}

if (!function_exists('ozi_db_migrate')) {
    /**
     * Apply pending migrations once and return a small report.
     *
     * Version '1' is the built-in baseline: the schema already inside
     * database.sql. Custom migrations live in system_files/migrations/.
     */
    function ozi_db_migrate(array $migrations = []): array
    {
        $db = ozi_db();

        $db->exec(
            'CREATE TABLE IF NOT EXISTS ozi_migrations ('
            . ' version VARCHAR(50) NOT NULL PRIMARY KEY,'
            . ' applied_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP'
            . ')'
        );

        $applied = array_column($db->query('SELECT version FROM ozi_migrations'), 'version');
        $report  = [];

        if (!in_array('1', $applied, true)) {
            $db->exec("INSERT INTO ozi_migrations (version) VALUES ('1')");
            $applied[]  = '1';
            $report[]   = ['version' => '1', 'status' => 'applied'];
        } else {
            $report[] = ['version' => '1', 'status' => 'skipped'];
        }

        ksort($migrations, SORT_STRING);
        foreach ($migrations as $version => $migration) {
            $version = (string) $version;

            if ($version === '1' || in_array($version, $applied, true)) {
                $report[] = ['version' => $version, 'status' => 'skipped'];
                continue;
            }

            if (is_callable($migration)) {
                $migration($db);
            } elseif (is_string($migration)) {
                ozi_db_run_sql_string($db, $migration);
            }

            $db->exec('INSERT INTO ozi_migrations (version) VALUES (?)', [$version]);
            $applied[] = $version;
            $report[]  = ['version' => $version, 'status' => 'applied'];
        }

        return $report;
    }
}

if (!function_exists('ozi_db_rollback')) {
    /**
     * Roll back one applied migration using its 'down' step.
     */
    function ozi_db_rollback(string $version, string $directory): bool
    {
        if (preg_match('/^[a-zA-Z0-9_.\-]+$/', $version) !== 1) {
            throw new InvalidArgumentException('Invalid migration version.');
        }

        if ($version === '1') {
            throw new RuntimeException('The baseline migration cannot be rolled back.');
        }

        $db   = ozi_db();
        $rows = $db->query('SELECT version FROM ozi_migrations WHERE version = ?', [$version]);
        if ($rows === []) {
            return false;
        }

        $file = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $version . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("No migration file found for '$version'.");
        }

        $result = require $file;
        $down   = is_array($result) ? ($result['down'] ?? null) : null;

        if (is_callable($down)) {
            $down($db);
        } elseif (is_string($down)) {
            ozi_db_run_sql_string($db, $down);
        } else {
            throw new RuntimeException("Migration '$version' has no down step.");
        }

        $db->exec('DELETE FROM ozi_migrations WHERE version = ?', [$version]);

        return true;
    }
}

// Always-available lazy aliases.
$conn   = new OziDbProxy();
$db     = $conn;
$pdo    = null;
$mysqli = null;
