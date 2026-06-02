<?php
session_start();
require_once "../db.php";

/* User must be logged in */
if (!isset($_SESSION['user_id'])) {
    header("Location: edit_profile.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$message = "";

/* Fetch user data */
$user_q = mysqli_query($conn, "SELECT * FROM users WHERE id = $user_id LIMIT 1");
$user = mysqli_fetch_assoc($user_q);

if (!$user) {
    die("User not found");
}

/* Update profile */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name    = mysqli_real_escape_string($conn, $_POST['name']);
    $email   = mysqli_real_escape_string($conn, $_POST['email']);
    $phone   = mysqli_real_escape_string($conn, $_POST['phone']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    $new_pass = $_POST['new_password'];

    /* Update basic details */
    mysqli_query($conn, "
        UPDATE users SET
            name='$name',
            email='$email',
            phone='$phone',
            address='$address'
        WHERE id=$user_id
    ");

    /* Update password only if entered */
    if (!empty($new_pass)) {
        mysqli_query($conn, "
            UPDATE users SET password='$new_pass'
            WHERE id=$user_id
        ");
    }

    $message = "Profile updated successfully ✔";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Profile</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<?php include "header.php"; ?>
<?php include "sidebar.php"; ?>

<body class="bg-light">

<?php include "header.php"; ?>

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">

            <div class="card shadow p-4">
                <h4 class="mb-3">Edit Profile</h4>

                <?php if ($message): ?>
                    <div class="alert alert-success"><?php echo $message; ?></div>
                <?php endif; ?>

                <form method="POST">

                    <div class="mb-3">
                        <label>Name</label>
                        <input type="text" name="name" class="form-control"
                               value="<?php echo htmlspecialchars($user['name']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control"
                               value="<?php echo htmlspecialchars($user['email']); ?>" required>
                    </div>

                    <div class="mb-3">
                        <label>Phone</label>
                        <input type="text" name="phone" class="form-control"
                               value="<?php echo htmlspecialchars($user['phone']); ?>">
                    </div>

                    <div class="mb-3">
                        <label>Address</label>
                        <textarea name="address" class="form-control" rows="3"><?php
                            echo htmlspecialchars($user['address']);
                        ?></textarea>
                    </div>

                    <div class="mb-3">
                        <label>New Password (leave blank to keep same)</label>
                        <input type="password" name="new_password" class="form-control">
                    </div>

                    <button class="btn btn-primary w-100">Update Profile</button>

                </form>
            </div>

        </div>
    </div>
</div>

</body>
</html>
