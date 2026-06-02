<?php
session_start();
require "../db.php";

// Admin check
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

// Validate slug
if(!isset($_GET['slug'])){
    die("Invalid category");
}

$slug = mysqli_real_escape_string($conn, $_GET['slug']);
$message = "";

// Fetch category by slug
$query = mysqli_query($conn,"
    SELECT * FROM categories 
    WHERE slug='$slug' 
    LIMIT 1
");
$category = mysqli_fetch_assoc($query);

if(!$category){
    die("Category not found");
}

// Update logic
if($_SERVER['REQUEST_METHOD'] === 'POST'){

    $name = trim($_POST['name']);

    if($name == ""){
        $message = "Category name cannot be empty";
    } else {

        // Generate new slug
        $new_slug = strtolower($name);
        $new_slug = preg_replace('/[^a-z0-9]+/', '-', $new_slug);
        $new_slug = trim($new_slug, '-');

        // Check duplicate slug
        $check = mysqli_query($conn,"
            SELECT id FROM categories 
            WHERE slug='$new_slug' 
            AND id != {$category['id']}
        ");

        if(mysqli_num_rows($check) > 0){
            $message = "Slug already exists";
        } else {
            mysqli_query($conn,"
                UPDATE categories 
                SET name='$name', slug='$new_slug'
                WHERE id={$category['id']}
            ");

            header("Location: view_category.php");
            exit;
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Update Product Category</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>

<?php include "../header.php"; ?>

<div class="container mt-5">
    <h3>Update Product Category</h3>

    <?php if($message): ?>
        <div class="alert alert-danger"><?php echo $message; ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label>Category Name</label>
            <input type="text"
                   name="name"
                   class="form-control"
                   value="<?php echo htmlspecialchars($category['name']); ?>"
                   required>
        </div>

        <div class="mb-3">
            <label>Slug</label>
            <input type="text"
                   class="form-control"
                   value="<?php echo htmlspecialchars($category['slug']); ?>"
                   disabled>
        </div>

        <button class="btn btn-primary">Update Category</button>
        <a href="view_category.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

</body>
</html>
