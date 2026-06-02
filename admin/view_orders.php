<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

require_once "../db.php";
include "header.php";      // admin header (opens HTML, head, body)
include "sidebar.php";     // admin sidebar (if you have one)

/* UPDATE ORDER STATUS */
if (isset($_POST['update_order_status'])) {
    $order_id = (int)$_POST['order_id'];
    $new_status = mysqli_real_escape_string($conn, $_POST['order_status']);
    mysqli_query($conn, "UPDATE orders SET order_status='$new_status' WHERE id=$order_id");
}

/* UPDATE PAYMENT STATUS (ONLY IF NOT PAID) */
if (isset($_POST['update_payment_status'])) {
    $order_id = (int)$_POST['order_id'];
    $check = mysqli_fetch_assoc(mysqli_query($conn, "SELECT payment_status FROM orders WHERE id=$order_id"));
    if ($check && $check['payment_status'] !== 'paid') {
        mysqli_query($conn, "UPDATE orders SET payment_status='paid' WHERE id=$order_id");
    }
}

/* FETCH ORDERS */
$orders = mysqli_query($conn, "
    SELECT o.*, u.name, u.email
    FROM orders o
    LEFT JOIN users u ON u.id = o.user_id
    ORDER BY o.created_at DESC
");
?>

<!-- Main content (no extra HTML tags) -->
<div style="margin-left: 250px;">
<div class="container-fluid mt-4">
    <h3 class="mb-3">Orders</h3>

    <div class="card shadow">
        <div class="card-body p-0">
            <table class="table table-bordered table-striped mb-0">
                <thead class="table-dark">
                    <tr>
                        <th>Order ID</th>
                        <th>User</th>
                        <th>Total</th>
                        <th>Order Status</th>
                        <th>Payment Status</th>
                        <th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($o = mysqli_fetch_assoc($orders)): ?>
                    <tr>
                        <td>#<?= $o['id'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($o['name'] ?? 'Guest') ?></strong><br>
                            <small><?= htmlspecialchars($o['email'] ?? '') ?></small>
                        </td>
                        <td>₹<?= number_format($o['grand_total'], 2) ?></td>

                        <!-- Order Status -->
                        <td>
                            <form method="post" class="d-flex gap-2">
                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                <select name="order_status" class="form-select form-select-sm">
                                    <?php
                                    $statuses = [
                                        'pending','packing','delivering',
                                        'near_warehouse','delivered',
                                        'completed','cancelled','failed'
                                    ];
                                    foreach ($statuses as $s):
                                    ?>
                                    <option value="<?= $s ?>" <?= ($o['order_status'] === $s) ? 'selected' : '' ?>>
                                        <?= ucfirst(str_replace('_',' ',$s)) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <button name="update_order_status" class="btn btn-sm btn-primary">Update</button>
                            </form>
                        </td>

                        <!-- Payment Status -->
                        <td>
                            <?php if ($o['payment_status'] === 'paid'): ?>
                                <span class="badge bg-success">PAID</span>
                            <?php else: ?>
                                <form method="post">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <button name="update_payment_status" class="btn btn-sm btn-warning">Mark as Paid</button>
                                </form>
                            <?php endif; ?>
                        </td>

                        <td><?= date("d M Y, h:i A", strtotime($o['created_at'])) ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>