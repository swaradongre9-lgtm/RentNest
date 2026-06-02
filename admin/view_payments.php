<?php
session_start();
require "../db.php";

/* ================= ADMIN AUTH CHECK ================= */
$_SESSION['admin'];


/* ================= DELETE PAYMENT ================= */
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM payments WHERE id = $id");
    header("Location: view_payments.php");
    exit;
}

/* ================= FETCH PAYMENTS ================= */
$payments = mysqli_query($conn, "SELECT * FROM payments ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Payments</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>

<!-- ADMIN HEADER -->
<?php include "sidebar.php"; ?>
<?php include "../header.php"; ?>

<div class="container-fluid mt-4" style="margin-left:260px">

    <h4 class="mb-3">Dashboard / View Payments</h4>

    <div class="card">
        <div class="card-header">
            <strong>💳 View Payments</strong>
        </div>

        <div class="card-body p-0">
            <table class="table table-bordered table-striped mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Payment No</th>
                        <th>Invoice No</th>
                        <th>Amount Paid</th>
                        <th>Payment Method</th>
                        <th>Reference No</th>
                        <th>Payment Code</th>
                        <th>Payment Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>

                <?php if (mysqli_num_rows($payments) > 0): ?>
                    <?php while ($p = mysqli_fetch_assoc($payments)): ?>
                        <tr>
                            <td><?php echo $p['id']; ?></td>
                            <td><?php echo $p['invoice_no']; ?></td>
                            <td>₹<?php echo number_format($p['amount_paid'], 2); ?></td>
                            <td><?php echo ucfirst($p['payment_method']); ?></td>
                            <td><?php echo $p['reference_no']; ?></td>
                            <td><?php echo $p['payment_code']; ?></td>
                            <td><?php echo date("d-m-Y", strtotime($p['payment_date'])); ?></td>
                            <td>
                                <a href="?delete=<?php echo $p['id']; ?>"
                                   onclick="return confirm('Delete this payment?')"
                                   class="btn btn-sm btn-danger">
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center">No payments found</td>
                    </tr>
                <?php endif; ?>

                </tbody>
            </table>
        </div>
    </div>

</div>

</body>
</html>
