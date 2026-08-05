<?php
require_once __DIR__ . '/../src/db.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = $_POST['username'] ?? '';
    $pass = $_POST['password'] ?? '';

    // VULN: SQL injection — user input concatenated straight into query.
    // e.g. username = admin'--   bypasses password check.
    $sql = "SELECT * FROM users WHERE username = '$user' AND password = '" . md5($pass) . "'";
    $row = db()->query($sql)->fetch(PDO::FETCH_ASSOC);   // md5 = weak hashing (VULN)

    if ($row) {
        $msg = 'Welcome ' . $row['role'] . ' ' . $row['username'];   // VULN: reflected from DB, no escaping
    } else {
        $msg = 'Invalid credentials for ' . $user;                   // VULN: reflected XSS of $user
    }
}
?>
<!doctype html><title>Login</title>
<h1>Login</h1>
<form method="post">
  <input name="username" placeholder="username">
  <input name="password" type="password" placeholder="password">
  <button>Sign in</button>
</form>
<p><?= $msg ?></p>
