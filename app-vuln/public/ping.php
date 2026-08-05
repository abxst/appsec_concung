<?php
// VULN: OS command injection — user-controlled host passed to shell.
// e.g. ?host=127.0.0.1;id  runs `id`.
$host = $_GET['host'] ?? '127.0.0.1';

$output = shell_exec('ping -c 1 ' . $host);   // unsanitised -> command injection

header('Content-Type: text/plain');
echo "Pinging $host\n\n";
echo $output;
