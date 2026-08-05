<?php require_once __DIR__ . '/../src/config.php'; ?>
<!doctype html>
<title>Vulnerable Shop — Case Study App</title>
<h1>Vulnerable Shop</h1>
<p>Deliberately insecure PHP app — subject of the AppSec/SecOps case study.</p>
<ul>
  <li><a href="login.php">Login</a> (SQL injection + md5)</li>
  <li><a href="search.php?q=phone">Search</a> (SQL injection + reflected XSS)</li>
  <li><a href="ping.php?host=127.0.0.1">Network check</a> (command injection)</li>
  <li><a href="health.php">Health</a></li>
</ul>
