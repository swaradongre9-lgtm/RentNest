<?php
session_start();
$error = "";

// Redirect if already logged in as user
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Handle login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    $conn = mysqli_connect("127.0.0.1", "root", "", "rental_app");
    if (!$conn) { die("DB Connection Failed: " . mysqli_connect_error()); }

    $email_esc = mysqli_real_escape_string($conn, $email);
    $sql = "SELECT * FROM users WHERE email='$email_esc' LIMIT 1";
    $result = mysqli_query($conn, $sql);

    if ($result && mysqli_num_rows($result) === 1) {
        $user = mysqli_fetch_assoc($result);
        if (password_verify($password, $user['password'])) {
            // 🔥 FIXED: Clear any existing admin session first
            unset($_SESSION['admin']);
            
            // Set user session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_role'] = 'user';
            
            header("Location: index.php");
            exit();
        } else {
            $error = "Invalid password!";
        }
    } else {
        $error = "No account found with this email!";
    }
    mysqli_close($conn);
}

$pageTitle = "Login - RentNest";
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($pageTitle); ?></title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    body {
      background: linear-gradient(135deg, rgb(205,225,238), #d3e2ea);
    }

    #searchToggle,
    #searchBox,
    a[href="cart.php"] {
      display: none !important;
    }
  </style>
</head>

<body>

<?php include "header.php"; ?>

<div class="d-flex justify-content-center align-items-center" style="min-height: 80vh;">
  <div class="login-container row g-0 shadow" style="max-width:900px; border-radius:15px; overflow:hidden; background:white;">
    
    <div class="col-md-6 d-flex justify-content-center align-items-center bg-light p-4">
      <img src="assets/CartWheel.png" alt="Login Illustration" class="img-fluid">
    </div>

    <div class="col-md-6 p-4">
      <h4 class="mb-3 text-center">Welcome Back! Please Log In</h4>

      <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
      <?php endif; ?>

      <form method="POST">
        <div class="mb-3">
          <label>Email</label>
          <input type="email" class="form-control" name="email" placeholder="example@gmail.com" required>
        </div>

        <div class="mb-3">
          <label>Password</label>
          <input type="password" class="form-control" name="password" placeholder="••••••••" required>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-3">
          <div>
            <input type="checkbox" id="remember">
            <label for="remember" class="small">Remember me</label>
          </div>
          <a href="forgot-password.php" class="text-decoration-none small">Forgot Password?</a>
        </div>

        <button type="submit" class="btn btn-warning w-100 mb-2 text-white fw-bold">Login</button>
        <a href="register.php" class="btn btn-outline-secondary w-100">Create Account</a>
      </form>

    </div>
  </div>
</div>

<?php include "footer.php"; ?>

</body>
</html>