<?php

function todo_db() {
    static $db = null;
    if ($db === null) {
        $db_file = __DIR__ . '/../system_files/todo.db';
        $db = new PDO('sqlite:' . $db_file);
        $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $db->exec("CREATE TABLE IF NOT EXISTS todos (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            description TEXT DEFAULT '',
            status TEXT DEFAULT 'pending',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
    }
    return $db;
}

function todo_create($title, $description = '') {
    $db = todo_db();
    $stmt = $db->prepare("INSERT INTO todos (title, description) VALUES (:title, :description)");
    $stmt->execute([':title' => trim($title), ':description' => trim($description)]);
    return $db->lastInsertId();
}

function todo_get_all($filter = 'all') {
    $db = todo_db();
    if ($filter === 'all') {
        $stmt = $db->query("SELECT * FROM todos ORDER BY 
            CASE WHEN status = 'pending' THEN 0 ELSE 1 END,
            created_at DESC");
    } else {
        $stmt = $db->prepare("SELECT * FROM todos WHERE status = :status ORDER BY created_at DESC");
        $stmt->execute([':status' => $filter]);
    }
    return $stmt->fetchAll();
}

function todo_get($id) {
    $db = todo_db();
    $stmt = $db->prepare("SELECT * FROM todos WHERE id = :id");
    $stmt->execute([':id' => $id]);
    return $stmt->fetch();
}

function todo_update($id, $title, $description) {
    $db = todo_db();
    $stmt = $db->prepare("UPDATE todos SET title = :title, description = :description, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
    return $stmt->execute([':id' => $id, ':title' => trim($title), ':description' => trim($description)]);
}

function todo_toggle($id) {
    $db = todo_db();
    $todo = todo_get($id);
    if ($todo) {
        $new_status = $todo['status'] === 'completed' ? 'pending' : 'completed';
        $stmt = $db->prepare("UPDATE todos SET status = :status, updated_at = CURRENT_TIMESTAMP WHERE id = :id");
        return $stmt->execute([':id' => $id, ':status' => $new_status]);
    }
    return false;
}

function todo_delete($id) {
    $db = todo_db();
    $stmt = $db->prepare("DELETE FROM todos WHERE id = :id");
    return $stmt->execute([':id' => $id]);
}
