<?php
$DB_HOST = "127.0.0.1";
$DB_NAME = "rental_app"; // Make sure database exists
$DB_USER = "root";       // Default XAMPP user
$DB_PASS = "";           // Default password is empty

$conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

// Check connection
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>
