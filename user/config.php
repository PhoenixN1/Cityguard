<?php

session_start();

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'cityguard');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');

define('SMTP_HOST', getenv('SMTP_HOST') ?: 'localhost');
define('SMTP_PORT', (int) (getenv('SMTP_PORT') ?: 587));
define('SMTP_USERNAME', getenv('SMTP_USERNAME') ?: '');
define('SMTP_PASSWORD', getenv('SMTP_PASSWORD') ?: '');
define('SMTP_ENCRYPTION', getenv('SMTP_ENCRYPTION') ?: 'tls');
define('SMTP_FROM_EMAIL', getenv('SMTP_FROM_EMAIL') ?: 'noreply@localhost');
define('SMTP_FROM_NAME', getenv('SMTP_FROM_NAME') ?: 'CityGuard');
define('SMTP_SUPPORT_EMAIL', getenv('SMTP_SUPPORT_EMAIL') ?: 'support@localhost');
define('SITE_NAME', getenv('SITE_NAME') ?: 'CityGuard');
define('OTP_EXPIRATION_MINUTES', (int) (getenv('OTP_EXPIRATION_MINUTES') ?: 10));
