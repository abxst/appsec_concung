<?php
// ⚠️ INTENTIONALLY INSECURE — case study Task 1 subject.
// Hardcoded secrets in source (should come from env / secret manager).
// Semgrep rule: generic.secrets / php.lang.security.

const APP_ENV        = 'production';

// VULN: hardcoded DB credentials
const DB_DSN         = 'sqlite:/tmp/app.db';
const DB_USER        = 'admin';
const DB_PASSWORD    = 'S3cr3t_Db_P@ss_2024';          // hardcoded password

// VULN: hardcoded third-party API key + AWS-looking key
const PAYMENT_API_KEY = 'sk_live_51H8xQh2eZvKYlo3kAbCdEfGhIjKlMnOpQr';
const AWS_ACCESS_KEY  = 'AKIAIOSFODNN7EXAMPLE';
const AWS_SECRET_KEY  = 'wJalrXUtnFEMI/K7MDENG/bPxRfiCYEXAMPLEKEY';

// VULN: debug on in "production"
const DEBUG          = true;
