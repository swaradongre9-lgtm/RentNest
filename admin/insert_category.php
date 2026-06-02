<?php
session_start();
require "../db.php";
include "header.php";
// Only admin access
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $name = trim($_POST['category_name']);

    if ($name == "") {
        $message = "Category name is required";
    } else {

        // Create slug from name
        $slug = strtolower($name);
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');

        // Prevent duplicate (by name OR slug)
        $check = mysqli_query(
            $conn,
            "SELECT id FROM categories WHERE name='$name' OR slug='$slug'"
        );

        if (mysqli_num_rows($check) > 0) {
            $message = "Category already exists";
        } else {

            mysqli_query(
                $conn,
                "INSERT INTO categories (name, slug) VALUES ('$name', '$slug')"
            );

            $message = "Category Added Successfully";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Insert Category</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head>



<body>


<?php include "sidebar.php"; ?>


<!-- ========== SIDEBAR ========= -->
    <div class="col-md-2">
</div>

<div class="container mt-4" style="margin-right:260px" >

<h2>Insert New Category</h2>

    <?php if ($message): ?>
        <div class="alert alert-info"><?php echo $message; ?></div>
    <?php endif; ?>

    <form method="POST">

        <label>Category Name</label>
        <input type="text"
               required
               name="category_name"
               class="form-control mb-3"
               placeholder="e.g. Electronics">

        <button class="btn btn-primary">Add Category</button>
    </form>
</div>

</body>
</html>
