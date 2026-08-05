<!doctype html>
<title>Shop — Fixed build</title>
<h1>Shop (hardened build)</h1>
<p>Remediated version of the case-study app — SQLi/XSS/command-injection fixed,
secrets from env, dependencies patched.</p>
<ul>
  <li><a href="login.php">Login</a> (prepared statement + bcrypt)</li>
  <li><a href="search.php?q=phone">Search</a> (prepared + output-escaped)</li>
  <li><a href="ping.php?host=127.0.0.1">Network check</a> (IP-validated + escapeshellarg)</li>
  <li><a href="health.php">Health</a></li>
</ul>
