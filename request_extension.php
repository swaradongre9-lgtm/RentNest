<?php
session_start();
require "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
if ($order_id <= 0) {
    header("Location: my_orders.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch order details
$order_sql = "SELECT * FROM orders WHERE id = ? AND user_id = ?";
$stmt = mysqli_prepare($conn, $order_sql);
mysqli_stmt_bind_param($stmt, "ii", $order_id, $user_id);
mysqli_stmt_execute($stmt);
$order_result = mysqli_stmt_get_result($stmt);
$order = mysqli_fetch_assoc($order_result);

if (!$order) {
    header("Location: my_orders.php");
    exit;
}

// Fetch order items
$items_sql = "SELECT oi.*, p.name, p.daily_rate 
              FROM order_items oi 
              JOIN products p ON p.id = oi.product_id 
              WHERE oi.order_id = ? AND oi.is_extension = 0";
$stmt = mysqli_prepare($conn, $items_sql);
mysqli_stmt_bind_param($stmt, "i", $order_id);
mysqli_stmt_execute($stmt);
$items_result = mysqli_stmt_get_result($stmt);
$items = [];
while ($item = mysqli_fetch_assoc($items_result)) {
    $items[] = $item;
}

// Handle extension request
$message = '';
$error = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_extension'])) {
    $new_duration = (int)$_POST['new_duration'];
    $new_duration_type = $_POST['new_duration_type'];
    $reason = mysqli_real_escape_string($conn, $_POST['reason']);
    
    // Convert to days
    $days = $new_duration;
    if ($new_duration_type === 'months') $days *= 30;
    if ($new_duration_type === 'years') $days *= 365;
    
    // Calculate extended amount
    $extended_amount = 0;
    foreach ($items as $item) {
        $extended_amount += $item['daily_rate'] * $item['quantity'] * $days;
    }
    
    // Additional deposit (50% of extended amount)
    $additional_deposit = $extended_amount * 0.5;
    
    // Insert extension request
    $insert_sql = "INSERT INTO extension_requests 
                   (order_id, user_id, original_end_date, requested_duration, 
                    requested_duration_type, requested_days, extended_amount, 
                    additional_deposit, reason, status, created_at) 
                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
    
    $stmt = mysqli_prepare($conn, $insert_sql);
    mysqli_stmt_bind_param($stmt, "iissiidds", 
        $order_id, $user_id, $order['created_at'], $new_duration,
        $new_duration_type, $days, $extended_amount, $additional_deposit, $reason);
    
    if (mysqli_stmt_execute($stmt)) {
        $success = true;
        $message = "Extension request submitted successfully! We will contact you soon.";
    } else {
        $error = "Failed to submit request. Please try again.";
    }
}

include "header.php";
?>

<style>
body {
    background: linear-gradient(135deg, rgb(205,225,238), #d3e2ea);
}
</style>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-warning">
                    <h4 class="mb-0">📅 Request Rental Extension</h4>
                </div>
                <div class="card-body">
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $message; ?></div>
                        <a href="my_orders.php" class="btn btn-primary">Back to My Orders</a>
                    <?php else: ?>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <div class="alert alert-info">
                            <strong>Order #<?php echo $order['id']; ?></strong><br>
                            <strong>Current Rental Amount:</strong> ₹<?php echo number_format($order['total_amount'] - ($order['deposit_amount'] ?? 0), 2); ?><br>
                            <strong>Current Deposit:</strong> ₹<?php echo number_format($order['deposit_amount'] ?? 0, 2); ?>
                        </div>
                        
                        <form method="POST">
                            <div class="mb-3">
                                <label class="form-label">Requested Extension Duration</label>
                                <div class="row">
                                    <div class="col-md-6">
                                        <input type="number" name="new_duration" class="form-control" min="1" required>
                                    </div>
                                    <div class="col-md-6">
                                        <select name="new_duration_type" class="form-select" required>
                                            <option value="days">Days</option>
                                            <option value="months">Months</option>
                                            <option value="years">Years</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Reason for Extension</label>
                                <textarea name="reason" class="form-control" rows="3" required placeholder="Please explain why you need to extend the rental period..."></textarea>
                            </div>
                            
                            <div class="alert alert-warning">
                                <h6>Extension Charges:</h6>
                                <p>You will be charged the full rental amount for the extended period + 50% security deposit on the extended amount.</p>
                                <hr>
                                <div class="text-end">
                                    <button type="submit" name="request_extension" class="btn btn-warning btn-lg">
                                        Submit Extension Request
                                    </button>
                                </div>
                            </div>
                        </form>
                        
                    <?php endif; ?>
                    
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>