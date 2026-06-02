<?php
session_start();
require "../db.php";

// ADMIN CHECK
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// FETCH COMPLETED ORDERS
$orders = mysqli_query(
    $conn,
    "SELECT * FROM orders 
     WHERE order_status='completed' 
     AND payment_status='paid'
     ORDER BY id DESC"
);
?>

<!DOCTYPE html>
<html>
<head>
<title>Completed Orders</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>

<?php include "../header.php"; ?>
<?php include "sidebar.php"; ?>

<div class="container-fluid mt-4" style="margin-left:260px">

<h4 class="mb-3">Dashboard / Completed Orders</h4>

<div class="card">
    <div class="card-header">
        <strong>✅ Completed Orders</strong>
    </div>

    <div class="card-body p-0">
        <table class="table table-bordered table-striped mb-0">
            <thead class="table-light">
                <tr>
                    <th>Order ID</th>
                    <th>User ID</th>
                    <th>Total Amount</th>
                    <th>Payment Method</th>
                    <th>Payment Status</th>
                    <th>Order Status</th>
                    <th>Order Date</th>
                </tr>
            </thead>

            <tbody>
            <?php if (mysqli_num_rows($orders) > 0): ?>
                <?php while ($o = mysqli_fetch_assoc($orders)): ?>
                <tr>
                    <td><?php echo $o['id']; ?></td>
                    <td><?php echo $o['user_id']; ?></td>
                    <td>₹<?php echo number_format($o['total_amount'],2); ?></td>
                    <td><?php echo strtoupper($o['payment_method']); ?></td>
                    <td>
                        <span class="badge bg-success">
                            <?php echo $o['payment_status']; ?>
                        </span>
                    </td>
                    <td>
                        <span class="badge bg-primary">
                            <?php echo $o['order_status']; ?>
                        </span>
                    </td>
                    <td><?php echo date("d-m-Y", strtotime($o['created_at'])); ?></td>
                </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="text-center">No completed orders found</td>
                </tr>
            <?php endif; ?>
            </tbody>

        </table>
    </div>
</div>

</div>

</body>
</html>
