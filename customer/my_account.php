<?php
session_start();
require_once "functions.php";

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Get user ID
$userId = $_SESSION['user_id'];

// Get selected tab from URL
$tab = isset($_GET['tab']) ? $_GET['tab'] : 'orders';

include "header.php";
?>

<div class="container my-4">
  <div class="row">
    <!-- Sidebar -->
    <div class="col-md-3">
      <div class="list-group">
        <a href="my_account.php?tab=orders" class="list-group-item list-group-item-action <?php echo ($tab=='orders')?'active':''; ?>">
          My Orders
        </a>
        <a href="my_account.php?tab=edit" class="list-group-item list-group-item-action <?php echo ($tab=='edit')?'active':''; ?>">
          Edit Account
        </a>
        <a href="my_account.php?tab=password" class="list-group-item list-group-item-action <?php echo ($tab=='password')?'active':''; ?>">
          Change Password
        </a>
        <a href="my_account.php?tab=delete" class="list-group-item list-group-item-action <?php echo ($tab=='delete')?'active':''; ?>">
          Delete Account
        </a>
      </div>
    </div>

    <!-- Main Content -->
    <div class="col-md-9">
      <?php
      switch ($tab) {
          case 'orders':
              // Fetch user's orders
              $orders = getUserOrders($conn, $userId);
              if (!empty($orders)) {
                  echo '<h4>My Orders</h4><ul class="list-group">';
                  foreach ($orders as $order) {
                      echo '<li class="list-group-item">';
                      echo 'Order #' . $order['id'] . ' - ' . $order['status'] . ' - ₹' . number_format($order['total'],2);
                      echo '</li>';
                  }
                  echo '</ul>';
              } else {
                  echo '<p>No orders found.</p>';
              }
              break;

          case 'edit':
              // Edit account form
              $user = getUserById($conn, $userId);
              ?>
              <h4>Edit Account</h4>
              <form action="update_account.php" method="POST">
                  <input type="hidden" name="user_id" value="<?php echo $userId; ?>">
                  <div class="mb-3">
                      <label>Name</label>
                      <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($user['name']); ?>" required>
                  </div>
                  <div class="mb-3">
                      <label>Email</label>
                      <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                  </div>
                  <button type="submit" class="btn btn-primary">Update Account</button>
              </form>
              <?php
              break;

          case 'password':
              ?>
              <h4>Change Password</h4>
              <form action="change_password.php" method="POST">
                  <input type="hidden" name="user_id" value="<?php echo $userId; ?>">
                  <div class="mb-3">
                      <label>Current Password</label>
                      <input type="password" name="current_password" class="form-control" required>
                  </div>
                  <div class="mb-3">
                      <label>New Password</label>
                      <input type="password" name="new_password" class="form-control" required>
                  </div>
                  <div class="mb-3">
                      <label>Confirm New Password</label>
                      <input type="password" name="confirm_password" class="form-control" required>
                  </div>
                  <button type="submit" class="btn btn-warning">Change Password</button>
              </form>
              <?php
              break;

          case 'delete':
              ?>
              <h4>Delete Account</h4>
              <p class="text-danger">Warning: This action cannot be undone!</p>
              <form action="delete_account.php" method="POST" onsubmit="return confirm('Are you sure you want to delete your account?');">
                  <input type="hidden" name="user_id" value="<?php echo $userId; ?>">
                  <button type="submit" class="btn btn-danger">Delete My Account</button>
              </form>
              <?php
              break;

          default:
              echo '<p>Select an option from the sidebar.</p>';
      }
      ?>
    </div>
  </div>
</div>

<?php include "footer.php"; ?>
