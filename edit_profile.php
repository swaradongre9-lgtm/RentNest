<?php
session_start();
ob_start();
require "db.php";
include "header.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = mysqli_real_escape_string($conn, $_POST['name']);
    $phone   = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);

    mysqli_query($conn, "
        UPDATE users 
        SET name='$name', phone='$phone', address='$address'
        WHERE id=$user_id
    ");

    header("Location: checkout.php");
    exit;
}

$user = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT name, phone, address FROM users WHERE id=$user_id")
);
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow p-4">
                <h4 class="mb-3">Change Address</h4>

                <form method="post">
                    <div class="mb-2">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control"
                               value="<?= htmlspecialchars($user['name']) ?>" required>
                    </div>

                    <div class="mb-2">
                        <label>Phone</label>
                        <input type="text" name="phone" class="form-control"
                               value="<?= htmlspecialchars($user['phone']) ?>" required>
                    </div>

                    <div class="mb-3">
                        <label>Address</label>
                        <textarea name="address" class="form-control" rows="4" required><?= htmlspecialchars($user['address']) ?></textarea>
                    </div>

                    <button class="btn btn-primary w-100">Save Address</button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
body {
    background: linear-gradient(135deg, rgb(205,225,238), #d3e2ea);
}
</style>

<?php include "footer.php";
ob_end_flush();
?>
