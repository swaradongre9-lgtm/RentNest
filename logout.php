<?php
session_start();

// Clear user session
unset($_SESSION['user_id']);
unset($_SESSION['user_name']);
unset($_SESSION['user_role']);

// Redirect to home page
header("Location: index.php");
exit();
?>