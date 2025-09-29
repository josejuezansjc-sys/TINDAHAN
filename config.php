<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'tindahan');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8");

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Function to verify password (supports both hashed and plain text for migration)
function verify_user_password($input_password, $stored_password) {
    // First try password_verify for hashed passwords
    if (password_verify($input_password, $stored_password)) {
        return true;
    }
    // If that fails, check if stored password is plain text (for backward compatibility)
    if ($stored_password === $input_password) {
        return true;
    }
    return false;
}
?>
