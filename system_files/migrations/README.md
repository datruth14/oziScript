# Database migrations

The default schema lives in `database.sql`. Do not add a second database file.

For schema changes after an app has shipped, add a migration here:

```text
system_files/migrations/0002_add_column.php
```

A migration file may either use the injected `$db` object:

```php
<?php
$db->exec('ALTER TABLE todos ADD COLUMN priority INTEGER NOT NULL DEFAULT 0');
```

Or simply return SQL:

```php
<?php
return 'ALTER TABLE todos ADD COLUMN priority INTEGER NOT NULL DEFAULT 0';
```

Apply all pending migrations:

```bash
php ozi db migrate
```

Check the active connection:

```bash
php ozi db status
```

Version `1` is reserved for the baseline already in `database.sql` and is
recorded automatically. Applied versions are stored in `ozi_migrations`, so
running the command more than once is safe.
