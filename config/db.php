<?php
/**
 * MedTrack - Database Connection
 * Update the constants below to match your MySQL / MariaDB environment
 * (e.g. XAMPP defaults: host=localhost, user=root, password="")
 */

define('DB_HOST', getenv('MEDTRACK_DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('MEDTRACK_DB_NAME') ?: 'medtrack');
define('DB_USER', getenv('MEDTRACK_DB_USER') ?: 'root');
define('DB_PASS', getenv('MEDTRACK_DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

function getDB(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        error_log('MedTrack DB connection failed: ' . $e->getMessage());
        http_response_code(500);
        die('Database connection failed. Please check config/db.php and ensure MySQL is running.');
    }

    return $pdo;
}
