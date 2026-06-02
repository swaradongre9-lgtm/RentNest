<?php
session_start();

// Clear admin session
unset($_SESSION['admin']);

// Redirect to admin login
header("Location: login.php");
exit();
?>