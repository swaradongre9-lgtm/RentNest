<?php
session_start();
require "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    die("Invalid request");
}

$order_id = intval($_GET['id']);
$user_id = $_SESSION['user_id'];

// fetch order
$order_stmt = mysqli_prepare($conn, "
    SELECT *
    FROM orders
    WHERE id = ? AND user_id = ?
");
mysqli_stmt_bind_param($order_stmt, "ii", $order_id, $user_id);
mysqli_stmt_execute($order_stmt);
$order = mysqli_stmt_get_result($order_stmt)->fetch_assoc();

if (!$order) {
    die("Order not found");
}

// fetch order items
$items_stmt = mysqli_prepare($conn, "
    SELECT 
        oi.*,
        p.name,
        p.image_url
    FROM order_items oi
    JOIN products p ON p.id = oi.product_id
    WHERE oi.order_id = ?
");
mysqli_stmt_bind_param($items_stmt, "i", $order_id);
mysqli_stmt_execute($items_stmt);
$items = mysqli_stmt_get_result($items_stmt);
?>
<style>
body {
    background: linear-gradient(135deg, rgb(205,225,238), #d3e2ea);
}
</style>

<!DOCTYPE html>
<html>
<head>
    <title>Order #<?= $order_id; ?> | RentNest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>

<?php include "header.php"; 
$rental_amount = $order['total_amount'] - ($order['deposit_amount'] ?? 0);
$deposit_amount = $order['deposit_amount'] ?? 0;
?>

<div class="container my-5">
    <h4 class="mb-3">Order #<?= $order_id; ?></h4>

    <div class="mb-3">
        <strong>Status:</strong> <?= ucfirst($order['order_status']); ?><br>
        <strong>Payment:</strong> <?= strtoupper($order['payment_method']); ?><br>
        <strong>Total:</strong> ₹<?= number_format($order['total_amount'], 2); ?>
         <p><strong>Rental Amount:</strong> ₹<?= number_format($rental_amount, 2); ?></p>
        <p><strong>Security Deposit (50%):</strong> ₹<?= number_format($deposit_amount, 2); ?></p>
        <p><strong>Total Paid:</strong> ₹<?= number_format($order['total_amount'], 2); ?></p>
    </div>

    <table class="table table-bordered align-middle">
        <thead class="table-light">
            <tr>
                <th>Product</th>
                <th>Rate / day</th>
                <th>Qty</th>
                <th>Duration (days)</th>
                <th>Line Total</th>
            </tr>
        </thead>

        <tbody>
            <?php while ($item = mysqli_fetch_assoc($items)): ?>
            <tr>
                <td>
                    <img src="<?= $item['image_url']; ?>" width="60" class="me-2">
                    <?= $item['name']; ?>
                </td>
                <td>₹<?= number_format($item['price'], 2); ?></td>
                <td><?= $item['quantity']; ?></td>
                <td><?= $item['duration']; ?></td>
                <td>₹<?= number_format($item['line_total'], 2); ?></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>

    <a href="my_orders.php" class="btn btn-secondary">⬅ Back to Orders</a>
</div>

</body>
</html>
