<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

require_once "../db.php";

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($id <= 0 || !in_array($action, ['approve', 'reject'])) {
    header("Location: view_extension_requests.php");
    exit;
}

// Get request details
$req_sql = "SELECT * FROM extension_requests WHERE id = $id";
$req_result = mysqli_query($conn, $req_sql);
$request = mysqli_fetch_assoc($req_result);

if (!$request) {
    header("Location: view_extension_requests.php");
    exit;
}

if ($action == 'approve') {
    // Update order with extended date
    $update_sql = "UPDATE orders SET 
                   extended_until = DATE_ADD(IFNULL(extended_until, NOW()), INTERVAL {$request['requested_days']} DAY)
                   WHERE id = {$request['order_id']}";
    mysqli_query($conn, $update_sql);
    
    // Update request status
    mysqli_query($conn, "UPDATE extension_requests SET status = 'approved', updated_at = NOW() WHERE id = $id");
    
    $_SESSION['message'] = "Extension request approved successfully!";
} else {
    // Reject request
    mysqli_query($conn, "UPDATE extension_requests SET status = 'rejected', updated_at = NOW() WHERE id = $id");
    $_SESSION['message'] = "Extension request rejected.";
}

header("Location: view_extension_requests.php");
exit;
?>