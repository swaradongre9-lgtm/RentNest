<?php
session_start();

$conn = mysqli_connect("127.0.0.1", "root", "", "rental_app");
if (!$conn) {
    die("Connection Failed: " . mysqli_connect_error());
}

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);

    $sql = "DELETE FROM categories WHERE id = $id";

    if (mysqli_query($conn, $sql)) {
        header("Location: view_category.php?msg=deleted");
        exit();
    } else {
        echo "Delete failed: " . mysqli_error($conn);
    }
} else {
    echo "Invalid request!";
}
?>