<?php
session_start();

$DB_HOST = "127.0.0.1";
$DB_NAME = "rental_app";
$DB_USER = "root";
$DB_PASS = "";

$conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if (!$conn) {
    die("Connection Failed: " . mysqli_connect_error());
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Your Cart - RentNest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<?php include "header.php"; ?>

<style>
body {
    background: linear-gradient(135deg, rgb(205,225,238), #d3e2ea);
}
</style>

<div class="container my-4">
    <h2 class="mb-4 fw-bold">Your Cart</h2>

    <?php if (empty($_SESSION['cart'])): ?>
        <div class="alert alert-info">Your cart is empty.</div>
        <a href="index.php" class="btn btn-primary">Browse Products</a>
        <?php exit; ?>
    <?php endif; ?>

    <div class="card shadow p-3">
        <div class="table-responsive">
            <table class="table align-middle">
                <thead class="table-dark">
            
                        <th>Product</th>
                        <th>Details</th>
                        <th>Quantity</th>
                        <th>Duration</th>
                        <th>Rental Amount</th>
                        <th>Deposit (50%)</th>
                        <th>Total</th>
                        <th></th>
                    </thead>
                <tbody>
                <?php
                $grand_rental = 0;
                $grand_deposit = 0;
                $grand_total = 0;

                foreach ($_SESSION['cart'] as $index => $item):
                    if (!is_array($item)) continue;

                    $pid = intval($item['product_id']);
                    $sql = "SELECT id, name, image_url, daily_rate FROM products WHERE id = $pid LIMIT 1";
                    $res = mysqli_query($conn, $sql);
                    $p = mysqli_fetch_assoc($res);
                    if (!$p) continue;

                    $image = !empty($p['image_url']) ? $p['image_url'] : 'assets/placeholder.png';
                    $rental = $item['rental_amount'];
                    $deposit = $item['deposit_amount'];
                    $total = $rental + $deposit;

                    $grand_rental += $rental;
                    $grand_deposit += $deposit;
                    $grand_total += $total;
                ?>
                        <td><img src="<?php echo $image; ?>" width="80" height="80" class="rounded border"></td>
                        <td>
                            <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($p['name']); ?></h6>
                            <div class="text-muted">₹<?php echo number_format($p['daily_rate']); ?> / day</div>
                        </td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td><?php echo $item['duration_value'] . ' ' . $item['duration_type']; ?></td>
                        <td class="text-primary">₹<?php echo number_format($rental); ?></td>
                        <td class="text-warning">₹<?php echo number_format($deposit); ?></td>
                        <td class="fw-bold">₹<?php echo number_format($total); ?></td>
                        <td>
                            <a href="remove_from_cart.php?index=<?php echo $index; ?>" 
                               class="btn btn-danger btn-sm">Remove</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot class="table-dark">
                    <tr>
                        <td colspan="4" class="text-end fw-bold">Grand Total:</td>
                        <td class="fw-bold">₹<?php echo number_format($grand_rental); ?></td>
                        <td class="fw-bold text-warning">₹<?php echo number_format($grand_deposit); ?></td>
                        <td class="fw-bold">₹<?php echo number_format($grand_total); ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="mt-4 text-end">
        <a href="checkout.php" class="btn btn-lg btn-success">Proceed to Checkout</a>
    </div>
</div>

</body>
</html>
<?php include "footer.php"; ?>