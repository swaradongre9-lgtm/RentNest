<?php
require "../db.php";
$id = $_POST['order_id'];
$status = $_POST['order_status'];

mysqli_query($conn,"UPDATE orders SET order_status='$status' WHERE id=$id");
header("Location: index.php");
