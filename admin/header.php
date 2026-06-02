<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// FIXED: Check for admin session correctly
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// Get admin name from session (now storing name)
$admin_name = isset($_SESSION['admin']['name']) ? $_SESSION['admin']['name'] : (isset($_SESSION['admin']['email']) ? $_SESSION['admin']['email'] : 'Admin');

if (!isset($pageTitle)) $pageTitle = "RentNest - Admin Panel";
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($pageTitle); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    .card-img-top { height: 180px; object-fit: cover; }
    .sticky-sidebar { position: sticky; top: 1rem; }
    .badge-stock { position: absolute; right: .5rem; top: .5rem; }
    .carousel-item img { height: 515px; object-fit: cover; }
    body {
      background: linear-gradient(135deg, rgb(255, 255, 255), #efefef);
    }
    /* Remove blue border from admin badge */
    .admin-badge {
      background-color: #6c757d !important;
      color: white !important;
    }
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg bg-dark navbar-dark">
  <div class="container">
    <!-- Brand -->
    <a class="navbar-brand fw-semibold" href="index.php">
      <i class="bi bi-box-seam me-2"></i>RentNest
    </a>

    <!-- Welcome Message for Admin -->
    <div class="ms-3">
      <span class="badge fs-6 fst-italic admin-badge">
        <?php 
        // Show admin name
        echo "👋 Hello, " . htmlspecialchars($admin_name); 
        ?>
      </span>
    </div>

    <!-- Right Side -->
    <div class="ms-auto d-flex align-items-center gap-3">
      <!-- Logout button in white outline -->
      <a href="logout.php" class="btn btn-outline-light btn-sm">
        <i class="bi bi-box-arrow-right"></i> Logout
      </a>
    </div>
  </div>
</nav>

<main class="container-fluid my-4">

<script>
document.getElementById("searchToggle").addEventListener("click", function() {
  const searchBox = document.getElementById("searchBox");
  searchBox.classList.toggle("d-none");
  if (!searchBox.classList.contains("d-none")) {
    searchBox.querySelector("input").focus();
  }
});
</script>
