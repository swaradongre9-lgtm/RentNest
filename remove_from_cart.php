<?php
session_start();

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (isset($_GET['index'])) {
    $index = intval($_GET['index']);

    if (array_key_exists($index, $_SESSION['cart'])) {
        unset($_SESSION['cart'][$index]);
        $_SESSION['cart'] = array_values($_SESSION['cart']); // Reindex after removal
    }
}

header("Location: cart.php");
exit;
