<?php
require_once __DIR__ . '/../src/db.php';

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = (string)($_POST['username'] ?? '');
    $pass = (string)($_POST['password'] ?? '');

    // ✅ FIXED: parameterised query — no string concatenation, no SQLi.
    $stmt = db()->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$user]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    // ✅ FIXED: verify against bcrypt hash instead of md5 compare
    if ($row && password_verify($pass, $row['password'])) {
        $msg = 'Welcome ' . htmlspecialchars($row['role'] . ' ' . $row['username'], ENT_QUOTES);
    } else {
        // ✅ FIXED: escape reflected user input -> no XSS
        $msg = 'Invalid credentials for ' . htmlspecialchars($user, ENT_QUOTES);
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
