<?php
session_start();
require "db.php";

if (!isset($_POST['product_id'])) {
    die("Invalid request");
}

$product_id = (int)$_POST['product_id'];
$quantity   = (int)($_POST['quantity'] ?? 1);
$duration   = (int)($_POST['duration'] ?? 1);
$duration_type = $_POST['duration_type'] ?? 'days';

/* Get product price */
$product = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT daily_rate FROM products WHERE id = $product_id")
);

if (!$product) {
    die("Product not found");
}

$price = (float)$product['daily_rate'];

/* Convert duration to days */
$days = $duration;
if ($duration_type === 'months') $days *= 30;
if ($duration_type === 'years')  $days *= 365;

/* Calculate rental amount */
$rental_amount = $price * $quantity * $days;
$deposit_amount = $rental_amount * 0.5; // 50% deposit

/* Cart item */
$item = [
    'product_id' => $product_id,
    'price'      => $price,
    'quantity'   => $quantity,
    'duration'   => $days,
    'duration_value' => $duration,
    'duration_type' => $duration_type,
    'rental_amount' => $rental_amount,
    'deposit_amount' => $deposit_amount,
    'line_total' => $rental_amount + $deposit_amount  // total payable
];

/* Init cart */
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

/* Check if product already exists */
$found = false;
foreach ($_SESSION['cart'] as &$cart_item) {
    if ($cart_item['product_id'] == $product_id) {
        $cart_item['quantity'] += $quantity;
        $cart_item['duration'] = $days;
        $cart_item['duration_value'] = $duration;
        $cart_item['duration_type'] = $duration_type;
        $cart_item['rental_amount'] = $cart_item['price'] * $cart_item['quantity'] * $cart_item['duration'];
        $cart_item['deposit_amount'] = $cart_item['rental_amount'] * 0.5;
        $cart_item['line_total'] = $cart_item['rental_amount'] + $cart_item['deposit_amount'];
        $found = true;
        break;
    }
}
unset($cart_item);

/* Add only if NOT found */
if (!$found) {
    $_SESSION['cart'][] = $item;
}

/* Redirect to cart page */
header("Location: index.php");
exit;