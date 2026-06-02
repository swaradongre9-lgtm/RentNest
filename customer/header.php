<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($pageTitle)) $pageTitle = "RentNest";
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
  </style>
</head>
<body>
<nav class="navbar navbar-expand-lg bg-dark navbar-dark">
  <div class="container">
    <!-- Brand -->
    <a class="navbar-brand fw-semibold" href="../index.php">
      <i class="bi bi-box-seam me-2"></i>RentNest
    </a>

    <!-- Welcome Message -->
    <div class="ms-3">
      <span class="badge border border-warning text-warning">
        <?php if (isset($_SESSION['user_name'])): ?>
          Welcome : <?php echo htmlspecialchars($_SESSION['user_name']); ?>
        <?php else: ?>
          Welcome : Guest
        <?php endif; ?>
      </span>
    </div>

    <!-- Right Side -->
    <div class="ms-auto d-flex align-items-center gap-3">
      
      <!-- Search Toggle -->
      <button id="searchToggle" class="btn btn-sm btn-outline-light">
        <i class="bi bi-search"></i>
      </button>

      <!-- Search Box -->
      <form id="searchBox" class="d-none d-flex" method="GET" action="search.php">
        <input class="form-control form-control-sm me-2" type="search" name="q" placeholder="Search products..." autofocus>
        <button class="btn btn-secondary btn-sm" type="submit">Go</button>
      </form>

      <!-- My Account -->
      <a href="customer/my_account.php" class="text-white text-decoration-none">My Account</a>

      <!-- Login / Logout -->
      <?php if (!isset($_SESSION['user_id'])): ?>
        <a href="login.php" class="btn btn-outline-light btn-sm">Login</a>
      <?php else: ?>
        <a href="logout.php" class="btn btn-outline-danger btn-sm">Logout</a>
      <?php endif; ?>

      <!-- Cart -->
      <a href="cart.php" class="btn btn-outline-success btn-sm">
        <?php
          $cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
          echo $cart_count . " item" . ($cart_count != 1 ? "s" : "") . " in cart";
        ?>
      </a>
    </div>
  </div>
</nav>

<main class="container my-4">

<script>
document.getElementById("searchToggle").addEventListener("click", function() {
  const searchBox = document.getElementById("searchBox");
  searchBox.classList.toggle("d-none");
  if (!searchBox.classList.contains("d-none")) {
    searchBox.querySelector("input").focus();
  }
});
</script>
