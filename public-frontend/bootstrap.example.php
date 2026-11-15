<?php
// Copy this file to bootstrap.php and set PRIVATE_PATH to the absolute path
// of your private-backend/ directory (above the web root).

define('PRIVATE_PATH', '/absolute/path/to/private-backend/');

require_once PRIVATE_PATH . 'config.php';
require_once PRIVATE_PATH . 'db.php';
require_once PRIVATE_PATH . 'auth.php';
require_once PRIVATE_PATH . 'words.php';
require_once PRIVATE_PATH . 'jira.php';