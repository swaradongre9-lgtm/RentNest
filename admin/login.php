<?php
session_start();
require "../db.php";

$error = "";

// Redirect if already logged in as admin
if (isset($_SESSION['admin'])) {
    header("Location: index.php");
    exit();
}

if (isset($_POST['login'])) {

    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);

    $query = mysqli_query(
        $conn,
        "SELECT * FROM admins WHERE email='$email' AND password='$password'"
    );

    if (mysqli_num_rows($query) == 1) {

        $admin = mysqli_fetch_assoc($query);

        // Clear any user session first
        unset($_SESSION['user_id']);
        unset($_SESSION['user_name']);
        unset($_SESSION['user_role']);
        
        // Set admin session with name
        $_SESSION['admin'] = [
            'id'    => $admin['id'],
            'email' => $admin['email'],
            'name'  => $admin['name']  // Store admin name
        ];

        header("Location: index.php");
        exit;

    } else {
        $error = "Invalid admin credentials";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Admin Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container mt-5" style="max-width:400px;">
    <div class="card">
        <div class="card-header text-center">
            <strong>Admin Login</strong>
        </div>

        <div class="card-body">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="post">
                <div class="mb-3">
                    <label>Email</label>
                    <input type="text" name="email" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label>Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <button type="submit" name="login" class="btn btn-dark w-100">
                    Login
                </button>
            </form>
        </div>
    </div>
</div>

</body>
</html>