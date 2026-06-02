<?php
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>

<!-- ADMIN TOP NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark bg-dark px-3">
    <a class="navbar-brand" href="dashboard.php">RentNest Admin</a>

    <div class="ms-auto text-white d-flex align-items-center">
        <span class="me-3">
            Welcome, <strong><?php echo $_SESSION['admin_name']; ?></strong>
        </span>

        <nav class="navbar navbar-dark bg-dark px-4">
        <span class="navbar-brand">Admin Panel</span>

        <a href="admin_logout.php" 
        class="btn btn-outline-light btn-sm">
        Logout
        </a>
</nav>
    </div>
</nav>

<!-- PAGE CONTAINER -->
<div class="container-fluid mt-4">
