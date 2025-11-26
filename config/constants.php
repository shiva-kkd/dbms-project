<?php
// Database constants
define('DB_HOST', 'localhost');
define('DB_NAME', 'skill_exchange');
define('DB_USER', 'root');
define('DB_PASS', '8055');

// App constants
define('APP_NAME', 'Skill Exchange Platform');
define('BASE_URL', 'http://localhost/skill_exchange/');

// Error handling - Show errors only in development
if (strpos($_SERVER['HTTP_HOST'], 'localhost') !== false) {
    // Development environment
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    // Production environment
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Session configuration
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>