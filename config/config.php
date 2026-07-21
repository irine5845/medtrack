<?php
/**
 * MedTrack - Global application configuration
 */

define('APP_NAME', 'MedTrack');
define('APP_VERSION', '1.0.0');

// Base URL of the app relative to web root, e.g. '/medtrack' or '' if served at domain root
define('BASE_URL', '');

// Session lifetime in seconds (30 minutes of inactivity)
define('SESSION_TIMEOUT', 1800);

date_default_timezone_set('Africa/Nairobi');

error_reporting(E_ALL);
ini_set('display_errors', getenv('MEDTRACK_DEBUG') ? '1' : '0');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
