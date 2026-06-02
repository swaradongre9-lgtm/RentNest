<?php
session_start();
require "../db.php";
include "header.php";
$categories = mysqli_query($conn, "SELECT id, slug FROM categories ORDER BY slug ASC");

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}


// fetch categories
$categories = mysqli_query($conn,"SELECT * FROM categories");

$msg = "";

if($_SERVER['REQUEST_METHOD']=="POST"){

    $name = mysqli_real_escape_string($conn,$_POST['name']);
    $category_id = intval($_POST['category_id']);
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $description = mysqli_real_escape_string($conn,$_POST['description']);
    if ($category_id <= 0) {
    die("Invalid category selected");
}
    // image upload
   $image_name = $_FILES['image']['name'];
$image_path = "assets/" . $image_name;
move_uploaded_file($_FILES['image']['tmp_name'], $image_path);

$sql = "    
INSERT INTO products 
(name, category_id, daily_rate, stock, image_url, description)
VALUES
('$name', $category_id, $price, $stock, '$image_path', '$description')
";

mysqli_query($conn, $sql) or die(mysqli_error($conn));

header("Location: view_products.php");
exit;

    $msg = "Product Inserted Successfully";
}
?>

<!DOCTYPE html>
<html>
<head>
<title>Insert Product</title>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">

</head>
<body>



<div class="col-md-2">

<?php include "sidebar.php"; ?>

</div>

<div class="container mt-4" style="margin-right:260px">

<h3>Insert New Product</h3>

<?php if($msg): ?>
<div class="alert alert-success"><?php echo $msg; ?></div>
<?php endif; ?>

<form method="POST" enctype="multipart/form-data">

    <div class="mb-3">
        <label class="form-label">Product Name</label>
        <input type="text" name="name" class="form-control" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Category</label>
        <select name="category_id" class="form-select" required>
            <option value="">Select Category</option>
            <?php while ($cat = mysqli_fetch_assoc($categories)): ?>
                <option value="<?= $cat['id'] ?>">
                    <?= ucfirst($cat['slug']) ?>
                </option>
            <?php endwhile; ?>
        </select>
    </div>

    <div class="mb-3">
        <label class="form-label">Price (per day)</label>
        <input type="number" name="price" class="form-control" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Stock</label>
        <input type="number" name="stock" class="form-control" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Image</label>
        <input type="file" name="image" class="form-control" required>
    </div>

    <div class="mb-3">
        <label class="form-label">Description</label>
        <input type="Text" name="desc" class="form-control" required>
    </div>

    <button type="submit" name="save" class="btn btn-success">
        Insert Product
    </button>

</form>


</div>
</div>

</body>
</html>
