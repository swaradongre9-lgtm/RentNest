<?php
session_start();
require "../db.php";

if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

if(!isset($_GET['id'])){
    echo "Invalid Request";
    exit;
}

$id = intval($_GET['id']);

mysqli_query($conn,"DELETE FROM products WHERE id=$id");

header("Location: view_products.php");
exit;
