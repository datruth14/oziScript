<?php

/**
 * oziScript database configuration.
 *
 * OUT OF THE BOX
 * --------------
 * Every app starts with a local SQLite database at ./database.sqlite.
 * The schema lives in ./database.sql, so a missing database is rebuilt
 * automatically on first use.
 *
 * SWITCH TO MYSQL
 * ---------------
 * Change 'driver' below to 'mysql' and fill in the mysql credentials.
 * Nothing else has to change: all cores should use the ozi_db_* helpers,
 * which work with both SQLite and MySQL.
 *
 * This file is a backend helper and belongs in cores/, never system_files/.
 * It is auto-loaded by system_config.php, so cores can call ozi_db_*() directly.
 */

if (!defined('OZI_CORE_ALLOWED')) {
    define('OZI_CORE_ALLOWED', true);
}

$ozi_db_config = [
    // 'sqlite' or 'mysql'
    'driver' => 'sqlite',

    'sqlite' => [
        // Actual database file, created automatically if missing.
        'file'   => dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'database.sqlite',

        // Human-readable schema used to rebuild the database.
        'schema' => dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'database.sql',

        // Used only when this PHP build has no pdo_sqlite extension.
        // The app still boots with a small JSON store instead of crashing.
        'fallback_json' => dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'database.json',
    ],

    'mysql' => [
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => '',       // database name, e.g. my_app
        'user'    => 'root',
        'pass'    => '',
        'charset' => 'utf8mb4',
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
     * Tiny driver-independent database wrapper.
     *
     * Beginners can use ozi_db_all()/ozi_db_insert()/etc. and never write SQL.
     * Advanced users can call ozi_db()->query() with prepared statements.
     */
    final class OziDbStore
    {
        private string $driver = 'sqlite';
        private string $mode = 'json';
        private $pdo = null;      // PDO when pdo_sqlite / pdo_mysql is available
        private $mysqli = null;   // mysqli when MySQL has no PDO driver
        private string $sqliteFile = '';
        private string $schemaFile = '';
        private string $jsonFile = '';
        private int $jsonLastId = 0;

        public function __construct(array $config)
        {
            $this->driver = strtolower((string) ($config['driver'] ?? 'sqlite'));

            if ($this->driver === 'mysql') {
                $this->connectMysql($config['mysql'] ?? []);
                return;
            }

            $this->driver   = 'sqlite';
            $sqlite         = $config['sqlite'] ?? [];
            $root           = dirname(__DIR__, 2);
            $this->sqliteFile = (string) ($sqlite['file'] ?? $root . DIRECTORY_SEPARATOR . 'database.sqlite');
            $this->schemaFile = (string) ($sqlite['schema'] ?? $root . DIRECTORY_SEPARATOR . 'database.sql');
            $this->jsonFile   = (string) ($sqlite['fallback_json'] ?? $root . DIRECTORY_SEPARATOR . 'database.json');

            $directory = dirname($this->sqliteFile);
            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            if (class_exists('PDO') && in_array('sqlite', PDO::getAvailableDrivers(), true)) {
                $this->mode = 'pdo';
                $this->pdo  = $this->connectPdo('sqlite:' . $this->sqliteFile);
                $this->initSqliteSchema();
                return;
            }

            // No pdo_sqlite? Keep the app usable instead of fataling.
            $this->mode = 'json';
            $this->initJsonStore();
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
                    'MySQL is enabled but no database name is set. Edit cores/cores_files/db_config.php.'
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

            throw new RuntimeException(
                'MySQL requires the pdo_mysql or mysqli PHP extension. Install one, or use the default SQLite driver.'
            );
        }

        private function defaultSqliteSchema(): string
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

        private function initSqliteSchema(): void
        {
            $sql = is_file($this->schemaFile)
                ? (string) file_get_contents($this->schemaFile)
                : $this->defaultSqliteSchema();

            // Remove -- comments, then run each statement.
            $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? '';

            foreach (explode(';', $sql) as $statement) {
                $statement = trim($statement);
                if ($statement !== '') {
                    $this->pdo->exec($statement);
                }
            }
        }

        private function defaultJsonTables(): array
        {
            return [
                'todos' => [
                    ['id' => 1, 'text' => 'Try editing components/todo.php', 'done' => 0, 'created_at' => date('c')],
                ],
                'app_settings' => [
                    ['id' => 1, 'key' => 'app', 'value' => 'oziScript'],
                ],
            ];
        }

        private function initJsonStore(): void
        {
            if (is_file($this->jsonFile)) {
                $data = json_decode((string) file_get_contents($this->jsonFile), true);
                if (is_array($data)) {
                    return;
                }
            }

            $directory = dirname($this->jsonFile);
            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            $data = $this->defaultJsonTables();
            file_put_contents($this->jsonFile, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
        }

        private function readJson(): array
        {
            $data = is_file($this->jsonFile)
                ? json_decode((string) file_get_contents($this->jsonFile), true)
                : null;

            return is_array($data) ? $data : $this->defaultJsonTables();
        }

        private function writeJson(array $data): void
        {
            file_put_contents($this->jsonFile, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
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
        /* Low-level query helpers                                            */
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

        /** Run a prepared SELECT and return all rows. */
        public function query(string $sql, array $params = []): array
        {
            if ($this->mode === 'pdo') {
                return $this->pdoAll($sql, $params);
            }
            if ($this->mode === 'mysqli') {
                return $this->mysqliAll($sql, $params);
            }

            throw new RuntimeException('Raw SQL needs pdo_sqlite or pdo_mysql. Use the ozi_db_* table helpers instead.');
        }

        /** Run a prepared INSERT/UPDATE/DELETE and return affected rows. */
        public function exec(string $sql, array $params = []): int
        {
            if ($this->mode === 'pdo') {
                $statement = $this->pdo->prepare($sql);
                $statement->execute($params);

                return $statement->rowCount();
            }
            if ($this->mode === 'mysqli') {
                return $this->mysqliExec($sql, $params);
            }

            throw new RuntimeException('Raw SQL needs pdo_sqlite or pdo_mysql. Use the ozi_db_* table helpers instead.');
        }

        /** All rows from a table. */
        public function all(string $table): array
        {
            $table = $this->identifier($table);

            if ($this->mode === 'pdo' || $this->mode === 'mysqli') {
                return $this->query("SELECT * FROM $table");
            }

            $data = $this->readJson();

            return array_values($data[$this->unquote($table)] ?? []);
        }

        /** One row by id, or null. */
        public function find(string $table, int $id): ?array
        {
            $table = $this->identifier($table);

            if ($this->mode === 'pdo' || $this->mode === 'mysqli') {
                $rows = $this->query("SELECT * FROM $table WHERE id = ? LIMIT 1", [$id]);

                return $rows[0] ?? null;
            }

            foreach ($this->all($this->unquote($table)) as $row) {
                if ((int) ($row['id'] ?? 0) === $id) {
                    return $row;
                }
            }

            return null;
        }

        /** Insert a row and return its id. */
        public function insert(string $table, array $data): int
        {
            $safeTable = $this->identifier($table);
            unset($data['id']);

            if ($data === []) {
                throw new InvalidArgumentException('No columns supplied for insert.');
            }

            if ($this->mode === 'pdo' || $this->mode === 'mysqli') {
                $columns      = array_keys($data);
                $quoted       = [];
                $placeholders = [];

                foreach ($columns as $column) {
                    $quoted[]       = $this->identifier((string) $column);
                    $placeholders[] = '?';
                }

                $sql = 'INSERT INTO ' . $safeTable
                    . ' (' . implode(', ', $quoted) . ')'
                    . ' VALUES (' . implode(', ', $placeholders) . ')';

                $this->exec($sql, array_values($data));

                return $this->lastInsertId();
            }

            $json = $this->readJson();
            $name = $this->unquote($safeTable);
            if (!isset($json[$name]) || !is_array($json[$name])) {
                $json[$name] = [];
            }

            $nextId = 1;
            foreach ($json[$name] as $row) {
                $nextId = max($nextId, (int) ($row['id'] ?? 0) + 1);
            }

            $row          = $data;
            $row['id']    = $nextId;
            if ($name === 'todos' && !isset($row['created_at'])) {
                $row['created_at'] = date('c');
            }
            $json[$name][] = $row;

            $this->writeJson($json);
            $this->jsonLastId = $nextId;

            return $nextId;
        }

        /** Update a row by id. Returns true when a row was changed. */
        public function update(string $table, int $id, array $data): bool
        {
            $safeTable = $this->identifier($table);
            unset($data['id']);

            if ($data === []) {
                return false;
            }

            if ($this->mode === 'pdo' || $this->mode === 'mysqli') {
                $sets   = [];
                $params = [];

                foreach ($data as $column => $value) {
                    $sets[]   = $this->identifier((string) $column) . ' = ?';
                    $params[] = $value;
                }
                $params[] = $id;

                $sql = 'UPDATE ' . $safeTable . ' SET ' . implode(', ', $sets) . ' WHERE id = ?';

                return $this->exec($sql, $params) > 0;
            }

            $json = $this->readJson();
            $name = $this->unquote($safeTable);
            $changed = false;

            foreach ($json[$name] ?? [] as $index => $row) {
                if ((int) ($row['id'] ?? 0) === $id) {
                    $json[$name][$index] = array_merge($row, $data);
                    $changed = true;
                    break;
                }
            }

            if ($changed) {
                $this->writeJson($json);
            }

            return $changed;
        }

        /** Delete a row by id. */
        public function delete(string $table, int $id): bool
        {
            $safeTable = $this->identifier($table);
            $sql       = 'DELETE FROM ' . $safeTable . ' WHERE id = ?';

            if ($this->mode === 'pdo') {
                return $this->exec($sql, [$id]) > 0;
            }
            if ($this->mode === 'mysqli') {
                return $this->mysqliExec($sql, [$id]) > 0;
            }

            $json    = $this->readJson();
            $name    = $this->unquote($safeTable);
            $before  = count($json[$name] ?? []);
            $json[$name] = array_values(array_filter(
                $json[$name] ?? [],
                static fn($row) => (int) ($row['id'] ?? 0) !== $id
            ));

            if (count($json[$name]) === $before) {
                return false;
            }

            $this->writeJson($json);

            return true;
        }

        /** Id generated by the last insert. */
        public function lastInsertId(): int
        {
            if ($this->mode === 'pdo') {
                return (int) $this->pdo->lastInsertId();
            }
            if ($this->mode === 'mysqli') {
                return (int) mysqli_insert_id($this->mysqli);
            }

            return $this->jsonLastId;
        }

        /** Table names in the current database. */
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

            if ($this->mode === 'mysqli') {
                $rows = $this->mysqliAll('SHOW TABLES');

                return array_values(array_map('current', $rows));
            }

            return array_keys($this->readJson());
        }

        /** Diagnostic information. */
        public function info(): array
        {
            return [
                'driver' => $this->driver,
                'mode'   => $this->mode,
                'file'   => $this->driver === 'sqlite' ? $this->sqliteFile : '',
                'tables' => $this->tables(),
            ];
        }

        /** Advanced access to the real PDO/mysqli object, when present. */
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

        private function unquote(string $identifier): string
        {
            return trim($identifier, '`');
        }
    }
}

if (!class_exists('OziDbProxy')) {
    /**
     * Lazy $conn alias. The real connection is created on first use, so
     * auto-loading this file never forces a MySQL connection on every page.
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

// Always-available aliases. They stay lazy until a helper or method is used.
// $conn->query($sql, $params) works with both SQLite and MySQL.
// For the raw driver object use ozi_db()->pdo() or ozi_db()->mysqli().
$conn   = new OziDbProxy();
$db     = $conn;
$pdo    = null;
$mysqli = null;
