<?php
session_start();
require "../db.php";
include "header.php";
include "sidebar.php";
// Admin check
if(!isset($_SESSION['admin'])){
    header("Location: login.php");
    exit;
}

// Fetch categories

$sql = "
    SELECT id, name, slug 
    FROM categories 
    ORDER BY id DESC
";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html>
<head>
<title>View Product Categories</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>




<div class="container">

<div style="margin-left:250px;"></div>

    <h3 class="mb-4">Product Categories</h3>

    <table class="table table-bordered table-striped">
        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Category Name</th>
                <th>Slug</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php while($row = mysqli_fetch_assoc($result)): ?>
            <tr>
                <td><?php echo $row['id']; ?></td>
                <td><?php echo htmlspecialchars($row['name']); ?></td>
                <td><?php echo htmlspecialchars($row['slug']); ?></td>
                <td>
                    <a href="update_category.php?slug=<?php echo $row['slug']; ?>"
                       class="btn btn-sm btn-primary">
                       Update
                    </a>
                    <a href="delete_category.php?id=<?php echo $row['id']; ?>"
                       class="btn btn-sm btn-danger"
                       onclick="return confirm('Are you sure you want to delete this category?')">
                       Delete
                    </a>
                </td>                
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>

</div>


</div>



</body>
</html>
