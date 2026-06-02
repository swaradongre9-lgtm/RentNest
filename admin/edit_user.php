<?php
session_start();

// only admin allowed
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// correct db path
require "../db.php";

// validate user id
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid User ID");
}

$user_id = intval($_GET['id']);
$message = "";

// fetch user
$user_q = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id");
$user = mysqli_fetch_assoc($user_q);

if (!$user) {
    die("User not found");
}

// update user
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name    = mysqli_real_escape_string($conn, $_POST['name']);
    $email   = mysqli_real_escape_string($conn, $_POST['email']);
    $phone   = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);

    mysqli_query($conn, "
        UPDATE users SET
            name='$name',
            email='$email',
            phone='$phone',
            address='$address'
        WHERE id=$user_id
    ");

    $message = "User updated successfully ✔";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit User</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<?php include "../header.php"; ?>
<?php include "sidebar.php"; ?>

<div class="container mt-4" style="margin-left:260px">

    <h3>Edit User</h3>

    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo $message; ?></div>
    <?php endif; ?>

    <form method="post" class="card p-4 shadow-sm">

        <div class="mb-3">
            <label>Name</label>
            <input type="text" name="name" required class="form-control"
                   value="<?php echo htmlspecialchars($user['name']); ?>">
        </div>

        <div class="mb-3">
            <label>Email</label>
            <input type="email" name="email" required class="form-control"
                   value="<?php echo htmlspecialchars($user['email']); ?>">
        </div>

        <div class="mb-3">
            <label>Phone</label>
            <input type="text" name="phone" class="form-control"
                   value="<?php echo htmlspecialchars($user['phone']); ?>">
        </div>

        <div class="mb-3">
            <label>Address</label>
            <textarea name="address" class="form-control"><?php echo htmlspecialchars($user['address']); ?></textarea>
        </div>

        <button class="btn btn-primary">Update User</button>
        <a href="index.php" class="btn btn-secondary">Back</a>

    </form>
</div>

</body>
</html>
