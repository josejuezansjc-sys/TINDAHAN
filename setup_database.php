<?php
// Database setup script for TINDAHAN system

$servername = "localhost";
$username = "root";
$password = "";

// Create connection without database
$conn = new mysqli($servername, $username, $password);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS tindahan";
if ($conn->query($sql) === TRUE) {
    echo "Database created successfully<br>";
} else {
    echo "Error creating database: " . $conn->error . "<br>";
}

// Select the database
$conn->select_db("tindahan");

// Read and execute the SQL file
$sql_file = file_get_contents('database.sql');
$statements = array_filter(array_map('trim', explode(';', $sql_file)));

foreach ($statements as $statement) {
    if (!empty($statement)) {
        if ($conn->query($statement) === TRUE) {
            echo "Executed: " . substr($statement, 0, 50) . "...<br>";
        } else {
            echo "Error executing: " . $conn->error . "<br>";
        }
    }
}

$conn->close();
echo "<br>Database setup complete! You can now access the application at: <a href='html/index.php'>Login Page</a>";
?>
