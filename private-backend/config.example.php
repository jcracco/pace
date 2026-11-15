<?php
// Copy this file to config.php and fill in your values.
// This file must never be web-accessible — keep it in private-backend/.

// Database
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'pace_db');
define('DB_USER', 'pace_user');
define('DB_PASS', 'your_password_here');

// Session
define('SESSION_NAME',     'pace_session');
define('SESSION_LIFETIME', 60 * 60 * 24 * 30); // 30 days

// Demo mode: requests from this hostname are treated as demo
define('IS_DEMO_DOMAIN', 'demo.yourdomain.com');

// Admin token — used to access /admin.php for user management
// Generate with: php -r "echo bin2hex(random_bytes(24));"
define('ADMIN_TOKEN', 'replace_with_a_random_token');

// Jira integration — AES-256-CBC key for encrypting stored API tokens
// Generate with: php -r "echo bin2hex(random_bytes(16));"
define('JIRA_ENCRYPTION_KEY', 'replace_with_32_char_random_string');

// Umami analytics (optional — set UMAMI_ENABLED to false to disable)
define('UMAMI_ENABLED',    false);
define('UMAMI_WEBSITE_ID', '');
