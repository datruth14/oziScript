<?php

namespace Ozi\Database;

/**
 * Namespaced entry point for database work.
 *
 * The global ozi_db_*() functions remain as compatibility shims for older
 * cores; new application code should use this class or inject it from the
 * service container.
 */
final class Manager
{
    public static function config(): array
    {
        return ozi_db_config();
    }

    public static function store(): \OziDbStore
    {
        return ozi_db();
    }

    public static function all(string $table): array
    {
        return ozi_db_all($table);
    }

    public static function find(string $table, int $id): ?array
    {
        return ozi_db_find($table, $id);
    }

    public static function insert(string $table, array $data): int
    {
        return ozi_db_insert($table, $data);
    }

    public static function update(string $table, int $id, array $data): bool
    {
        return ozi_db_update($table, $id, $data);
    }

    public static function delete(string $table, int $id): bool
    {
        return ozi_db_delete($table, $id);
    }

    public static function query(string $sql, array $params = []): array
    {
        return ozi_db_query($sql, $params);
    }

    public static function exec(string $sql, array $params = []): int
    {
        return ozi_db_exec($sql, $params);
    }

    public static function lastId(): int
    {
        return ozi_db_last_id();
    }

    public static function transaction(callable $callback): mixed
    {
        return ozi_db_transaction($callback);
    }

    public static function info(): array
    {
        return ozi_db_info();
    }

    public static function migrate(array $migrations = []): array
    {
        return ozi_db_migrate($migrations);
    }

    public static function rollback(string $version, string $directory): bool
    {
        return ozi_db_rollback($version, $directory);
    }
}
