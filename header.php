<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($pageTitle)) $pageTitle = "RentNest";

// Fetch user details for profile popup if logged in
$user_data = null;
if (isset($_SESSION['user_id'])) {
    require_once "db.php";
    $user_id = $_SESSION['user_id'];
    $user_query = mysqli_query($conn, "SELECT name, email, phone, address FROM users WHERE id = $user_id");
    $user_data = mysqli_fetch_assoc($user_query);
}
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
    
    /* Profile dropdown styles */
    .profile-dropdown {
        position: relative;
        display: inline-block;
    }
    .profile-icon {
        cursor: pointer;
        font-size: 1.5rem;
        transition: 0.3s;
        color: white;
    }
    .profile-icon:hover {
        color: #ffc107;
    }
    .dropdown-content {
        display: none;
        position: absolute;
        right: 0;
        top: 45px;
        background-color: white;
        min-width: 320px;
        box-shadow: 0 8px 16px rgba(0,0,0,0.2);
        border-radius: 12px;
        z-index: 1000;
        overflow: hidden;
    }
    .dropdown-content.show {
        display: block;
    }
    .user-info {
        padding: 15px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
    }
    .user-info h6 {
        margin: 0;
        font-weight: 600;
    }
    .user-info p {
        margin: 5px 0 0;
        font-size: 12px;
        opacity: 0.9;
    }
    .dropdown-menu-items {
        padding: 8px 0;
    }
    .dropdown-menu-items a {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 10px 15px;
        color: #333;
        text-decoration: none;
        transition: 0.3s;
    }
    .dropdown-menu-items a:hover {
        background-color: #f8f9fa;
        color: #ffc107;
    }
    .dropdown-divider {
        height: 1px;
        background-color: #e9ecef;
        margin: 5px 0;
    }
    .logout-btn {
        color: #dc3545 !important;
    }
    .logout-btn:hover {
        background-color: #fff5f5 !important;
        color: #dc3545 !important;
    }
    
    /* Modal styles for orders popup */
    .modal-lg-custom {
        max-width: 900px;
    }
    .order-table {
        font-size: 14px;
    }
    .order-table th {
        background-color: #f8f9fa;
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

    <!-- Welcome Message -->
    <div class="ms-3">
      <span class="badge fs-6 fst-italic">
        <?php if (isset($_SESSION['user_name'])): ?>
          Hello, <?php echo htmlspecialchars($_SESSION['user_name']); ?>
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

      <a href="cart.php" class="btn btn-outline-success btn-sm ">
        <?php
          $cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
          echo $cart_count . " item" . ($cart_count != 1 ? "s" : "") . " in cart";
        ?>
      </a>

      <!-- Profile Section (Popup) -->
      <?php if (isset($_SESSION['user_id'])): ?>
      <div class="profile-dropdown">
        <i class="bi bi-person-circle profile-icon" id="profileIcon"></i>
        <div class="dropdown-content" id="profileDropdown">
          <div class="user-info">
            <h6><i class="bi bi-person"></i> <?php echo htmlspecialchars($user_data['name'] ?? $_SESSION['user_name']); ?></h6>
            <p><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($user_data['email'] ?? ''); ?></p>
            <p><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($user_data['phone'] ?? 'Not added'); ?></p>
            <p><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($user_data['address'] ?? 'Not added'); ?></p>
          </div>
          <div class="dropdown-menu-items">
            <a href="#" data-bs-toggle="modal" data-bs-target="#ordersModal">
              <i class="bi bi-receipt"></i> My Orders
            </a>
            <a href="edit_profile.php">
              <i class="bi bi-pencil-square"></i> Edit Profile
            </a>
            <div class="dropdown-divider"></div>
            <a href="logout.php" class="logout-btn">
              <i class="bi bi-box-arrow-right"></i> Logout
            </a>
          </div>
        </div>
      </div>
      <?php else: ?>
        <a href="login.php" class="btn btn-outline-light btn-sm">Login</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<main class="container my-4">

<script>
document.getElementById("searchToggle")?.addEventListener("click", function() {
  const searchBox = document.getElementById("searchBox");
  searchBox.classList.toggle("d-none");
  if (!searchBox.classList.contains("d-none")) {
    searchBox.querySelector("input").focus();
  }
});

// Profile dropdown toggle
const profileIcon = document.getElementById("profileIcon");
const profileDropdown = document.getElementById("profileDropdown");

if (profileIcon) {
  profileIcon.addEventListener("click", function(e) {
    e.stopPropagation();
    profileDropdown.classList.toggle("show");
  });
  
  // Close dropdown when clicking outside
  document.addEventListener("click", function(e) {
    if (profileIcon && profileDropdown && !profileIcon.contains(e.target) && !profileDropdown.contains(e.target)) {
      profileDropdown.classList.remove("show");
    }
  });
}
</script>

<!-- Orders Modal (Popup) - FIXED VERSION -->
<div class="modal fade" id="ordersModal" tabindex="-1" aria-labelledby="ordersModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg-custom modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title" id="ordersModalLabel"><i class="bi bi-receipt"></i> My Orders</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <?php
        // Fetch user orders for modal
        if (isset($_SESSION['user_id']) && isset($conn)) {
          $user_id = $_SESSION['user_id'];
          $orders_sql = "
            SELECT 
                id,
                total_amount,
                deposit_amount,
                payment_method,
                order_status,
                payment_status,
                created_at
            FROM orders
            WHERE user_id = ?
            ORDER BY id DESC
            LIMIT 10
          ";
          $orders_stmt = mysqli_prepare($conn, $orders_sql);
          mysqli_stmt_bind_param($orders_stmt, "i", $user_id);
          mysqli_stmt_execute($orders_stmt);
          $orders_result = mysqli_stmt_get_result($orders_stmt);
        ?>
        <div class="table-responsive">
          <table class="table table-bordered table-striped order-table">
            <thead class="table-light">
                <th>Order ID</th>
                <th>Date</th>
                <th>Rental Amount</th>
                <th>Deposit</th>
                <th>Total</th>
                <th>Status</th>
                <th>Action</th>
                <th>Extension</th>
              </thead>
            <tbody>
              <?php if (mysqli_num_rows($orders_result) == 0): ?>
                32-
                  <td colspan="8" class="text-center text-muted">No orders found</td>
                </tr>
              <?php else: ?>
                <?php while ($order_row = mysqli_fetch_assoc($orders_result)): 
                  $rental_amt = $order_row['total_amount'] - ($order_row['deposit_amount'] ?? 0);
                ?>
                <tr>
                  <td>#<?= $order_row['id'] ?></td>
                  <td><?= date("d M Y", strtotime($order_row['created_at'])) ?></td>
                  <td>₹<?= number_format($rental_amt, 2) ?></td>
                  <td>₹<?= number_format($order_row['deposit_amount'] ?? 0, 2) ?></td>
                  <td class="fw-bold">₹<?= number_format($order_row['total_amount'], 2) ?></td>
                  <td>
                    <span class="badge bg-<?= 
                      $order_row['order_status'] == 'completed' ? 'success' :
                      ($order_row['order_status'] == 'cancelled' ? 'danger' : 'warning');
                    ?>">
                      <?= ucfirst($order_row['order_status']) ?>
                    </span>
                  </td>
                  <td>
                    <a href="order_details.php?id=<?= $order_row['id'] ?>" class="btn btn-primary btn-sm" target="_blank">
                      <i class="bi bi-eye"></i> View
                    </a>
                  </td>
                  <td>
                    <?php if ($order_row['order_status'] == 'completed' && $order_row['payment_status'] == 'paid'): ?>
                        <a href="request_extension.php?order_id=<?= $order_row['id']; ?>" 
                           class="btn btn-sm btn-warning">
                           Request Extension
                        </a>
                    <?php else: ?>
                        <span class="text-muted">Not available</span>
                    <?php endif; ?>
                  </td>
                </tr>
                <?php endwhile; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <div class="text-end mt-3">
          <a href="my_orders.php" class="btn btn-outline-primary btn-sm">View All Orders</a>
        </div>
        <?php } else { ?>
          <div class="alert alert-info">Please login to view your orders.</div>
        <?php } ?>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>