<?php
// Database Configuration - Only define if not already defined
if (!defined('DB_HOST')) {
    define('DB_HOST', 'localhost');
    define('DB_USERNAME', 'root');
    define('DB_PASSWORD', '');
    define('DB_NAME', 's3a3');
}

// Application Configuration - Only define if not already defined
if (!defined('SITE_NAME')) {
    define('SITE_NAME', 'S3A3 Construction Supply');
    define('SITE_URL', 'http://localhost');
    define('UPLOAD_PATH', 'img/Products/');
}

// Error Reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database Connection - Only create if not already exists
if (!isset($mysql)) {
    try {
        $mysql = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
        
        if ($mysql->connect_error) {
            throw new Exception("Connection failed: " . $mysql->connect_error);
        }
        
        // Set charset to utf8
        $mysql->set_charset("utf8");
        
    } catch (Exception $e) {
        die("Database connection error: " . $e->getMessage());
    }
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>