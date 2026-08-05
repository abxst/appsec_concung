<?php
require_once __DIR__ . '/config.php';

// Simple SQLite-backed store so the vulnerable endpoints actually run in the
// container (no external DB needed). SQLite via PDO — still lets us demo real SQLi.
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO(DB_DSN);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE IF NOT EXISTS users(
            id INTEGER PRIMARY KEY, username TEXT, password TEXT, role TEXT)');
        // seed once
        $count = $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($count == 0) {
            // VULN: passwords stored as unsalted md5
            $pdo->exec("INSERT INTO users(username,password,role) VALUES
                ('admin','" . md5('admin123') . "','admin'),
                ('alice','" . md5('password') . "','user')");
        }
    }
    return $pdo;
}
