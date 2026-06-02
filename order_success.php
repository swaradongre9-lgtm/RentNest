<?php
session_start();

if (!isset($_SESSION['last_order'])) {
    header("Location: index.php");
    exit;
}

$order = $_SESSION['last_order'];

unset($_SESSION['last_order']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <title>Order Success | RentNest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>

<?php include "header.php"; ?>

<style>
body {
    background: linear-gradient(135deg, rgb(205,225,238), #d3e2ea);
}
</style>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow text-center">
                <div class="card-body p-5">
                    <h1 class="text-success mb-3">✅ Order Placed Successfully!</h1>
                    <p class="text-muted">Thank you for renting with <strong>RentNest</strong>.</p>
                    <hr>
                    <p><strong>Order ID:</strong> #<?= $order['order_id']; ?></p>
                    <p><strong>Payment Method:</strong> <?= strtoupper($order['payment_method']); ?></p>
                    <p><strong>Rental Amount:</strong> ₹<?= number_format($order['rental_amount'] ?? ($order['total'] * 0.66), 2); ?></p>
                    <p><strong>Security Deposit (50%):</strong> ₹<?= number_format($order['deposit_amount'] ?? ($order['total'] * 0.33), 2); ?></p>
                    <p><strong>Total Amount:</strong> ₹<?= number_format($order['total'], 2); ?></p>
                    <hr>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle"></i> Security deposit is refundable as per rental agreement terms.
                    </div>
                    <div class="d-grid gap-2">
                        <a href="my_orders.php" class="btn btn-primary">View My Orders</a>
                        <a href="index.php" class="btn btn-outline-secondary">Continue Shopping</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>
</body>
</html>