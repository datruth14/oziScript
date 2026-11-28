<?php

use Ozi\Database\Manager;
use PHPUnit\Framework\TestCase;

final class DatabaseTest extends TestCase
{
    protected function setUp(): void
    {
        if (!class_exists('PDO') || !in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            self::markTestSkipped('pdo_sqlite is required for database tests.');
        }

        ozi_db_exec('DELETE FROM todos');
    }

    public function testCrudHelpers(): void
    {
        $id = ozi_db_insert('todos', ['text' => 'phpunit', 'done' => 0]);

        self::assertGreaterThan(0, $id);
        self::assertSame('phpunit', ozi_db_find('todos', $id)['text']);

        self::assertTrue(ozi_db_update('todos', $id, ['done' => 1]));
        self::assertSame(1, (int) ozi_db_find('todos', $id)['done']);

        self::assertCount(1, ozi_db_query('SELECT * FROM todos WHERE done = ?', [1]));
        self::assertTrue(ozi_db_delete('todos', $id));
        self::assertNull(ozi_db_find('todos', $id));
    }

    public function testTransactionCommits(): void
    {
        $id = ozi_db_transaction(static fn ($db): int => $db->insert('todos', [
            'text' => 'committed',
            'done' => 0,
        ]));

        self::assertNotNull(ozi_db_find('todos', $id));
    }

    public function testTransactionRollsBack(): void
    {
        try {
            ozi_db_transaction(static function ($db): void {
                $db->insert('todos', ['text' => 'rolled back', 'done' => 0]);
                throw new RuntimeException('force rollback');
            });
        } catch (RuntimeException $exception) {
            self::assertSame('force rollback', $exception->getMessage());
        }

        $rows = ozi_db_query('SELECT * FROM todos WHERE text = ?', ['rolled back']);
        self::assertSame([], $rows);
    }

    public function testMigrationsApplyRollbackAndAreIdempotent(): void
    {
        $directory = dirname(__DIR__, 2) . '/system_files/migrations';
        $file      = $directory . '/9998_phpunit.php';

        file_put_contents(
            $file,
            "<?php\nreturn [\n"
            . "  'up' => 'CREATE TABLE ozi_phpunit (id INTEGER PRIMARY KEY)',\n"
            . "  'down' => 'DROP TABLE ozi_phpunit'\n"
            . "];\n"
        );

        try {
            $migrations = ozi_db_migration_files($directory);
            self::assertArrayHasKey('9998_phpunit', $migrations);

            $first  = ozi_db_migrate($migrations);
            $second = ozi_db_migrate($migrations);
            $status = static function (array $report, string $version): ?string {
                foreach ($report as $item) {
                    if (($item['version'] ?? '') === $version) {
                        return $item['status'] ?? null;
                    }
                }

                return null;
            };

            self::assertSame('applied', $status($first, '9998_phpunit'));
            self::assertSame('skipped', $status($second, '9998_phpunit'));
            self::assertContains('ozi_phpunit', ozi_db_info()['tables']);

            self::assertTrue(Manager::rollback('9998_phpunit', $directory));
            self::assertNotContains('ozi_phpunit', ozi_db_info()['tables']);
        } finally {
            if (is_file($file)) {
                unlink($file);
            }
        }
    }

    public function testManagerFacade(): void
    {
        $id = Manager::insert('todos', ['text' => 'manager', 'done' => 0]);

        self::assertSame('manager', Manager::find('todos', $id)['text']);
        self::assertCount(1, Manager::all('todos'));
        self::assertTrue(Manager::update('todos', $id, ['done' => 1]));
        self::assertTrue(Manager::delete('todos', $id));
        self::assertSame('sqlite', Manager::config()['driver']);
        self::assertInstanceOf(OziDbStore::class, Manager::store());
        self::assertSame($id, Manager::lastId());
    }

    public function testManagerTransactionRawQueriesAndInfo(): void
    {
        $id = Manager::transaction(static fn ($db): int => $db->insert('todos', [
            'text' => 'manager tx',
            'done' => 0,
        ]));

        self::assertSame('manager tx', Manager::find('todos', $id)['text']);
        self::assertCount(1, Manager::query('SELECT * FROM todos WHERE id = ?', [$id]));
        self::assertSame('sqlite', Manager::info()['driver']);

        $report = Manager::migrate();
        self::assertContains('1', array_column($report, 'version'));

        self::assertSame(1, Manager::exec('DELETE FROM todos WHERE id = ?', [$id]));
        self::assertNull(Manager::find('todos', $id));
    }
}
