<?php
// 🔐 Admin authentication
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

require_once "../db.php";
include "header.php";      // Admin header
include "sidebar.php";     // Admin sidebar

if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
    echo '<div class="alert alert-danger">Invalid order ID.</div>';
    include "footer.php";
    exit;
}

$order_id = (int)$_GET['order_id'];

// Fetch order details
$orderSql = "
SELECT o.*, u.name, u.email
FROM orders o
JOIN users u ON u.id = o.user_id
WHERE o.id = $order_id
";
$orderResult = mysqli_query($conn, $orderSql);
$order = mysqli_fetch_assoc($orderResult);

if (!$order) {
    echo '<div class="alert alert-warning">Order not found.</div>';
    include "footer.php";
    exit;
}

// Fetch order items
$itemsSql = "
SELECT oi.*, p.name
FROM order_items oi
JOIN products p ON p.id = oi.product_id
WHERE oi.order_id = $order_id
";
$items = mysqli_query($conn, $itemsSql);
?>

<div class="container mt-4">
    <div class="card shadow">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0">🧾 Invoice #<?= htmlspecialchars($order['id']) ?></h5>
        </div>
        <div class="card-body">
            <p><strong>Customer:</strong> <?= htmlspecialchars($order['name']) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($order['email']) ?></p>
            <p><strong>Payment:</strong> <?= strtoupper(htmlspecialchars($order['payment_method'])) ?></p>
            <p><strong>Status:</strong> <?= ucfirst(htmlspecialchars($order['order_status'])) ?></p>
            <p><strong>Date:</strong> <?= date("d M Y, h:i A", strtotime($order['created_at'])) ?></p>
            <hr>

            <table class="table table-bordered">
                <thead class="table-light">
                    <tr>
                        <th>Product</th>
                        <th>Qty</th>
                        <th>Price</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                <?php while ($item = mysqli_fetch_assoc($items)): ?>
                    <tr>
                        <td><?= htmlspecialchars($item['name']) ?></td>
                        <td><?= (int)$item['quantity'] ?></td>
                        <td>₹<?= number_format($item['price'], 2) ?></td>
                        <td>₹<?= number_format($item['price'] * $item['quantity'], 2) ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>

            <h5 class="text-end">Grand Total: ₹<?= number_format($order['total_amount'], 2) ?></h5>

            <a href="view_bills.php" class="btn btn-secondary mt-3">⬅ Back to Orders</a>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>