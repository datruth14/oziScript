-- oziScript default SQLite schema.
-- This file is used to rebuild database.sqlite if it is missing.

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

INSERT INTO todos (text, done) VALUES ('Try editing components/todo.php', 0);
