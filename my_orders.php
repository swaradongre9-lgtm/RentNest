<?php
session_start();
require "db.php";

// user must be logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// fetch user orders
$sql = "
    SELECT 
        id,
        total_amount,
        payment_method,
        order_status,
        payment_status,
        created_at
    FROM orders
    WHERE user_id = ?
    ORDER BY id DESC
";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>
<style>
body {
    background: linear-gradient(135deg, rgb(205,225,238), #d3e2ea);
}
</style>

<!DOCTYPE html>
<html>
<head>
    <title>My Orders | RentNest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>

<?php include "header.php"; ?>

<div class="container my-5">
    <h3 class="mb-4">My Orders</h3>

    <?php if (mysqli_num_rows($result) == 0): ?>
        <div class="alert alert-info">You haven’t placed any orders yet.</div>
    <?php else: ?>

    <div class="table-responsive">
        <table class="table table-bordered table-striped order-table">
           <thead class="table-light">
                <tr>
                    <th>Order ID</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Order Status</th>
                    <th>Payment Status</th>
                    <th>Action</th>
                    <th>Extension</th>
                </tr>
            </thead>

            <tbody>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td>#<?= $row['id']; ?></td>
                    <td><?= date("d M Y", strtotime($row['created_at'])); ?></td>
                    <td>₹<?= number_format($row['total_amount'], 2); ?></td>
                    <td><?= strtoupper($row['payment_method']); ?></td>

                    <td>
                        <span class="badge bg-<?= 
                            $row['order_status'] == 'completed' ? 'success' :
                            ($row['order_status'] == 'cancelled' ? 'danger' : 'warning');
                        ?>">
                            <?= ucfirst($row['order_status']); ?>
                        </span>
                    </td>

                    <td>
                        <span class="badge bg-<?= 
                            $row['payment_status'] == 'paid' ? 'success' : 'secondary';
                        ?>">
                            <?= ucfirst($row['payment_status']); ?>
                        </span>
                    </td>

                    <td>
                        <a href="order_details.php?id=<?= $row['id']; ?>" 
                           class="btn btn-sm btn-primary">
                            View
                        </a>
                    </td>
                    <td>
                    <?php if ($row['order_status'] == 'completed' && $row['payment_status'] == 'paid'): ?>
                        <a href="request_extension.php?order_id=<?= $row['id']; ?>" 
                        class="btn btn-sm btn-warning">
                        Request Extension
                        </a>
                    <?php else: ?>
                        <span class="text-muted">Not available</span>
                    <?php endif; ?>
                </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <?php endif; ?>
</div>

</body>
</html>
