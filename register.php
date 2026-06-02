<?php
session_start();
$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    if ($password !== $confirm_password) {
        $error = "Passwords do not match!";
    } else {
        $conn = mysqli_connect("127.0.0.1", "root", "", "rental_app");
        if (!$conn) { die("DB Connection Failed: " . mysqli_connect_error()); }

        $email_esc = mysqli_real_escape_string($conn, $email);
        $name_esc = mysqli_real_escape_string($conn, $name);
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $check = mysqli_query($conn, "SELECT id FROM users WHERE email='$email_esc'");
        if (mysqli_num_rows($check) > 0) {
            $error = "Account already exists with this email!";
        } else {
            $sql = "INSERT INTO users (name, email, password) VALUES ('$name_esc','$email_esc','$password_hash')";
            if (mysqli_query($conn, $sql)) {
                $success = "Account created successfully! You can now log in.";
            } else {
                $error = "Something went wrong. Try again later!";
            }
        }
        mysqli_close($conn);
    }
}
?>

<?php include "header.php"; ?>

<style>
.register-container {
    min-height: 80vh;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0;
    background: #fff;
}
.register-box {
    background: white;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    display: flex;
    max-width: 900px;
    width: 100%;
    overflow: hidden;
}
.register-form {
    flex: 1;
    padding: 40px;
}
.register-form h3 {
    font-weight: bold;
    margin-bottom: 20px;
}
.register-form input {
    background: #fff6f4;
    border: 1px solid #f3d7d1;
    border-radius: 8px;
    padding: 10px;
    margin-bottom: 15px;
}
.register-form button {
    background-color: #ff5722;
    border: none;
    color: white;
    font-weight: bold;
    padding: 10px;
    width: 100%;
    border-radius: 8px;
    transition: 0.3s ease;
}
.register-form button:hover {
    background-color: #e64a19;
}
.register-image {
    flex: 1;
    background: #fff0eb;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}
</style>

<div class="register-container">
    <div class="register-box">
        
        <!-- Left Side - Form -->
        <div class="register-form">
            <h3>Create Account</h3>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="text" class="form-control" name="name" placeholder="Full Name" required>
                <input type="email" class="form-control" name="email" placeholder="Email Address" required>
                <input type="password" class="form-control" name="password" placeholder="Password" required>
                <input type="password" class="form-control" name="confirm_password" placeholder="Confirm Password" required>
                <button type="submit">Sign Up</button>
            </form>

            <p class="mt-3 text-center">Already have an account? 
                <a href="login.php" style="color:#ff5722; font-weight:bold;">Sign in</a>
            </p>
        </div>

        <!-- Right Side - Illustration -->
        <div class="register-image">
            <img src="assets/mancart2.png" alt="Register Illustration" class="img-fluid">
        </div>
        <style>
        body {
            background: linear-gradient(135deg, rgb(205,225,238), #d3e2ea);
        }
        </style>


    </div>
</div>

<?php include "footer.php"; ?>
