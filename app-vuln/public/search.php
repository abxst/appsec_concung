<?php
require_once __DIR__ . '/../src/db.php';

$q = $_GET['q'] ?? '';

// VULN: SQL injection via LIKE concatenation.
$sql  = "SELECT username, role FROM users WHERE username LIKE '%$q%'";
$rows = db()->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><title>Search</title>
<h1>Search</h1>
<!-- VULN: reflected XSS — $q echoed without htmlspecialchars() -->
<p>Results for: <?= $q ?></p>
<ul>
<?php foreach ($rows as $r): ?>
  <li><?= $r['username'] ?> — <?= $r['role'] ?></li>
<?php endforeach; ?>
</ul>
