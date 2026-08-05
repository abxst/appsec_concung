<?php
// ✅ FIXED: no secrets in source. Sensitive values come from the environment
// (injected via K8s Secret / docker env), never hardcoded.
function cfg(string $key, string $default = ''): string
{
    $v = getenv($key);
    return $v === false ? $default : $v;
}

define('APP_ENV',         cfg('APP_ENV', 'production'));
define('DB_DSN',          cfg('DB_DSN', 'sqlite:/tmp/app.db'));
define('DB_USER',         cfg('DB_USER', ''));
define('DB_PASSWORD',     cfg('DB_PASSWORD', ''));            // from Secret, not source
define('PAYMENT_API_KEY', cfg('PAYMENT_API_KEY', ''));       // from Secret, not source
define('DEBUG',           cfg('APP_DEBUG', '0') === '1');    // off by default
