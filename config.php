<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'xthmlwjf_poultrix_db');
define('DB_PASSWORD', '#Poultrix2025');
define('DB_NAME', 'xthmlwjf_poultrix_db');
define('DB_PORT', 3306);

// Dynamically determine the base URL
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$host = $_SERVER['HTTP_HOST'];

// Get the physical path of the project root and the web server's document root
$project_root_fs = str_replace('\\', '/', __DIR__);
$doc_root_fs = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);

// Determine the base path by finding the difference
if (strpos($project_root_fs, $doc_root_fs) === 0) {
    $base_path = substr($project_root_fs, strlen($doc_root_fs));
} else {
    // Fallback or error handling if project is not in doc root
    $base_path = ''; 
}

define('BASE_URL', $protocol . $host . $base_path);

// Set session cookie parameters
//session_set_cookie_params(0, '/', '', false, true);

// Establish database connection
$conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME, DB_PORT);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>