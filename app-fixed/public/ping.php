<?php
// ✅ FIXED: reassign $host to the FILTER_VALIDATE_IP result — the value used from here
// on is a sanitised IP (or false), so no tainted request data reaches shell/echo.
$host = filter_var($_GET['host'] ?? '127.0.0.1', FILTER_VALIDATE_IP);

header('Content-Type: text/plain');

if ($host === false) {
    http_response_code(400);
    echo "Invalid host: must be an IP address\n";
    return;
}

// escapeshellarg as defence-in-depth even though $host is already a validated IP
$output = shell_exec('ping -c 1 ' . escapeshellarg($host));
echo 'Pinging ' . htmlspecialchars($host, ENT_QUOTES) . "\n\n";
echo htmlspecialchars((string)$output, ENT_QUOTES);
