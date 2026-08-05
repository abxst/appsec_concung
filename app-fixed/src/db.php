<?php
require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(DB_DSN);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE IF NOT EXISTS users(
            id INTEGER PRIMARY KEY, username TEXT, password TEXT, role TEXT)');
        $count = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($count == 0) {
            // ✅ FIXED: salted hashing via password_hash (bcrypt), not md5
            $stmt = $pdo->prepare('INSERT INTO users(username,password,role) VALUES (?,?,?)');
            $stmt->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
            $stmt->execute(['alice', password_hash('password', PASSWORD_DEFAULT), 'user']);
        }
    }
    return $pdo;
}
