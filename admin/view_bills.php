<?php
// 🔐 Admin authentication
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

require_once "../db.php";
include "header.php";   
include "sidebar.php";  

// Get filter parameters
$user    = $_GET['user'] ?? '';
$payment = $_GET['payment'] ?? '';
$status  = $_GET['status'] ?? '';
$date    = $_GET['date'] ?? '';

/* 🔹 FETCH ALL ORDERS – LATEST FIRST */
$sql = "
SELECT 
    o.id,
    o.user_id,
    o.total_amount,
    o.payment_method,
    o.order_status,
    o.payment_status,
    o.created_at,
    u.name AS user_name
FROM orders o
JOIN users u ON u.id = o.user_id
WHERE 1
";

if ($user != '') {
    $user_esc = mysqli_real_escape_string($conn, $user);
    $sql .= " AND u.name LIKE '%$user_esc%'";
}
if ($payment != '') {
    $payment_esc = mysqli_real_escape_string($conn, $payment);
    $sql .= " AND o.payment_method = '$payment_esc'";
}
if ($status != '') {
    $status_esc = mysqli_real_escape_string($conn, $status);
    $sql .= " AND o.order_status = '$status_esc'";
}
if ($date != '') {
    $sql .= " AND DATE(o.created_at) = '$date'";
}

$sql .= " ORDER BY o.created_at DESC";

$result = mysqli_query($conn, $sql);
?>
<div style="margin-left: 250px;">
<div class="container-fluid mt-4">
    <h4 class="mb-3">📄 Invoice / Orders</h4>

    <!-- FILTER FORM -->
    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-3">
            <input type="text" name="user" value="<?= htmlspecialchars($user) ?>" class="form-control" placeholder="Search User">
        </div>
        <div class="col-md-2">
            <select name="payment" class="form-control">
                <option value="">Payment</option>
                <option value="upi" <?= ($payment=='upi')?'selected':'' ?>>UPI</option>
                <option value="cod" <?= ($payment=='cod')?'selected':'' ?>>COD</option>
                <option value="card" <?= ($payment=='card')?'selected':'' ?>>Card</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-control">
                <option value="">Status</option>
                <option value="pending" <?= ($status=='pending')?'selected':'' ?>>Pending</option>
                <option value="packing" <?= ($status=='packing')?'selected':'' ?>>Packing</option>
                <option value="completed" <?= ($status=='completed')?'selected':'' ?>>Completed</option>
            </select>
        </div>
        <div class="col-md-2">
            <input type="date" name="date" value="<?= htmlspecialchars($date) ?>" class="form-control">
        </div>
        <div class="col-md-3">
            <button class="btn btn-dark w-100">Filter</button>
        </div>
    </form>

    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>Order ID</th>
                <th>User</th>
                <th>Total</th>
                <th>Payment</th>
                <th>Status</th>
                <th>Date & Time</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td>#<?= $row['id'] ?></td>
                    <td><?= htmlspecialchars($row['user_name']) ?></td>
                    <td>₹<?= number_format($row['total_amount'],2) ?></td>
                    <td><?= strtoupper($row['payment_method']) ?></td>
                    <td><?= ucfirst($row['order_status']) ?></td>
                    <td><?= date("d M Y, h:i A", strtotime($row['created_at'])) ?></td>
                    <td>
                        <a href="view_invoice.php?order_id=<?= $row['id'] ?>" class="btn btn-sm btn-primary">
                            View Bill
                        </a>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="7" class="text-center text-muted">No orders found</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
</div>
<?php include "footer.php"; ?>