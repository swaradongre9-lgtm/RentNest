<?php
session_start();
require "../db.php";

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

// Total orders
$totalOrders = mysqli_fetch_assoc(
    mysqli_query($conn,"SELECT COUNT(*) AS total FROM orders")
)['total'];

// Completed orders
$completedOrders = mysqli_fetch_assoc(
    mysqli_query($conn,"SELECT COUNT(*) AS total FROM orders WHERE order_status='completed'")
)['total'];

// Pending orders
$pendingOrders = mysqli_fetch_assoc(
    mysqli_query($conn,"SELECT COUNT(*) AS total FROM orders WHERE order_status='pending'")
)['total'];

// Total revenue (only paid & completed)
$totalRevenue = mysqli_fetch_assoc(
    mysqli_query($conn,"
        SELECT IFNULL(SUM(total_amount),0) AS revenue
        FROM orders
        WHERE payment_status='paid' AND order_status='completed'
    ")
)['revenue'];
?>

<!DOCTYPE html>
<html>
<head>
<title>Orders Dashboard</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>

<?php include "../header.php"; ?>
<?php include "sidebar.php"; ?>

<div class="container mt-5">
    <h3 class="mb-4">Orders Overview</h3>

    <div class="row g-3">

        <div class="col-md-3">
            <div class="card text-center shadow">
                <div class="card-body">
                    <h6>Total Orders</h6>
                    <h3><?php echo $totalOrders; ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-center shadow">
                <div class="card-body">
                    <h6>Completed Orders</h6>
                    <h3 class="text-success"><?php echo $completedOrders; ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-center shadow">
                <div class="card-body">
                    <h6>Pending Orders</h6>
                    <h3 class="text-warning"><?php echo $pendingOrders; ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-center shadow">
                <div class="card-body">
                    <h6>Total Revenue</h6>
                    <h3 class="text-primary">₹<?php echo number_format($totalRevenue,2); ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-center shadow">
                <div class="card-body">
                    <h6>Pending Products</h6>
                    <h3 class="text-warning">
                        <?php 
                        echo mysqli_num_rows(mysqli_query($conn,"SELECT id FROM products"));
                        ?>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-center shadow">
                <div class="card-body">
                    <h6>Total Users</h6>
                    <h3 class="text-primary">
                        <?php
                            echo mysqli_num_rows(mysqli_query($conn,"SELECT id FROM users"));
                        ?>
                    </h3>
                </div>
            </div>
        </div>
    </div>

</div>
</div>

</body>
</html>
