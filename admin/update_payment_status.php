
<?php
require "../db.php";
$id = $_POST['order_id'];
$status = $_POST['payment_status'];

mysqli_query($conn,"UPDATE orders SET payment_status='$status' WHERE id=$id");
header("Location: index.php");

