<?php
require_once __DIR__ . '/../src/db.php';

$q = (string)($_GET['q'] ?? '');

// ✅ FIXED: parameterised LIKE — bind the value, no concatenation.
$stmt = db()->prepare("SELECT username, role FROM users WHERE username LIKE ?");
$stmt->execute(['%' . $q . '%']);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html><title>Search</title>
<h1>Search</h1>
<!-- ✅ FIXED: escape reflected input -> no XSS -->
<p>Results for: <?= htmlspecialchars($q, ENT_QUOTES) ?></p>
<ul>
<?php foreach ($rows as $r): ?>
  <li><?= htmlspecialchars($r['username'], ENT_QUOTES) ?> — <?= htmlspecialchars($r['role'], ENT_QUOTES) ?></li>
<?php endforeach; ?>
</ul>
