
<?php

// Database credentials
$DB_HOST = "127.0.0.1";   // or localhost
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "rental_app";
$DB_PORT = 3306;
// Connect
$conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME, $DB_PORT);

// Check connectionx
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Set UTF
mysqli_set_charset($conn, "utf8");

?>
