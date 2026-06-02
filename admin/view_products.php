<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

require_once "../db.php";
include "header.php";
include "sidebar.php";

// Fetch categories for filter
$categories = mysqli_query($conn, "SELECT id, name FROM categories ORDER BY name ASC");

// Filters
$where = "1";

// Filter by category
if (isset($_GET['category']) && is_numeric($_GET['category'])) {
    $cat_id = intval($_GET['category']);
    $where .= " AND p.category_id = $cat_id";
}

// Search by product name
if (!empty($_GET['search'])) {
    $search = mysqli_real_escape_string($conn, $_GET['search']);
    $where .= " AND p.name LIKE '%$search%'";
}

// Fetch products with filters
$sql = "
    SELECT p.*, c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON c.id = p.category_id
    WHERE $where
    ORDER BY p.id DESC
";
$result = mysqli_query($conn, $sql);
?>

<!-- Main content wrapper for alignment -->
<div style="margin-left: 280px;">
    <h3 class="mb-3">View Products</h3>

    <!-- FILTER SECTION (like bills.php) -->
    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-3">
            <select name="category" class="form-control">
                <option value="">All Categories</option>
                <?php while($c = mysqli_fetch_assoc($categories)): ?>
                    <option value="<?php echo $c['id']; ?>"
                        <?php if(isset($_GET['category']) && $_GET['category']==$c['id']) echo "selected"; ?>>
                        <?php echo htmlspecialchars($c['name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-3">
            <input type="text" name="search" class="form-control"
                   placeholder="Search product"
                   value="<?php echo $_GET['search'] ?? ''; ?>">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-dark w-100">Filter</button>
        </div>
        <div class="col-md-2">
            <a href="view_products.php" class="btn btn-secondary w-100">Reset</a>
        </div>
    </form>

    <!-- PRODUCTS TABLE (like bills.php) -->
    <table class="table table-bordered table-striped">
        <thead class="table-dark">
                <th>ID</th>
                <th>Image</th>
                <th>Name</th>
                <th>Category</th>
                <th>Price / Day</th>
                <th>Stock</th>
                <th>Date</th>
                <th>Actions</th>
            </thead>
        <tbody>
        <?php if(mysqli_num_rows($result)>0): ?>
            <?php while($p = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?php echo $p['id']; ?></td>
                    <td>
                        <?php if($p['image_url']): ?>
                            <img src="../<?php echo $p['image_url']; ?>" 
                                 width="50" height="50" 
                                 style="object-fit: cover; border-radius: 5px;">
                        <?php else: ?>
                            No Image
                        <?php endif; ?>
                    </td>
                    <td><strong><?php echo htmlspecialchars($p['name']); ?></strong></td>
                    <td><?php echo htmlspecialchars($p['category_name']); ?></td>
                    <td>₹<?php echo number_format($p['daily_rate'], 2); ?></td>
                    <td>
                        <?php if($p['stock'] > 0): ?>
                            <span class="badge bg-success"><?php echo $p['stock']; ?> in stock</span>
                        <?php else: ?>
                            <span class="badge bg-danger">Out of stock</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo date("d M Y, h:i A", strtotime($p['created_at'])); ?></td>
                    <td>
                        <a href="edit_product.php?id=<?php echo $p['id']; ?>" class="btn btn-primary btn-sm">Edit</a>
                        <a href="add_stock.php?id=<?php echo $p['id']; ?>" class="btn btn-warning btn-sm">Add Stock</a>
                        <a href="view_products.php?delete_id=<?php echo $p['id']; ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Delete this product?')">Delete</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="8" class="text-center text-muted py-4">No products found</td>
            </tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include "footer.php"; ?>