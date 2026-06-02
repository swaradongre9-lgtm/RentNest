<?php
require_once "functions.php";
$pageTitle = "Category - RentNest";

$slug = isset($_GET['slug']) ? $_GET['slug'] : '';

$category = getCategoryBySlug($conn, $slug);

if (!$category) {
    echo "<h2>Category not found!</h2>";
    exit;
}

// Pagination
$limit = 8;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

$totalProducts = getTotalProductsByCategory($conn, $category['id']);
$totalPages = ceil($totalProducts / $limit);

$categories = getCategoriesWithCounts($conn);
$products = getProductsByCategoryPaginated($conn, $category['id'], $limit, $offset);

include "header.php";
include "sidebar.php";
?>

<div class="col-md-10">
    <h4 class="mb-3"><?php echo htmlspecialchars($category['name']); ?></h4>
    <div class="row g-3">
        <?php if (!empty($products)): ?>
            <?php foreach ($products as $p): ?>
                <div class="col-md-3">
                    <div class="card h-100 position-relative">
                        <?php if (!empty($p['stock'])): ?>
                            <span class="badge bg-success badge-stock"><?php echo $p['stock']; ?> in stock</span>
                        <?php else: ?>
                            <span class="badge bg-danger badge-stock">Out of stock</span>
                        <?php endif; ?>
                        <img src="<?php echo $p['image_url'] ?: 'assets/placeholder.png'; ?>"
                             class="card-img-top" alt="<?php echo htmlspecialchars($p['name']); ?>">
                        <div class="card-body">
                            <h6 class="card-title"><?php echo htmlspecialchars($p['name']); ?></h6>
                            <p class="text-muted small mb-1"><?php echo htmlspecialchars($p['category_id']); ?></p>
                            <p class="fw-bold"><?php echo inr($p['daily_rate']); ?> / day</p>
                            <a href="product.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-outline-primary w-100">View</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>No products found in this category.</p>
        <?php endif; ?>
    </div>

    <!-- Pagination -->
    <nav aria-label="Page navigation" class="mt-4">
        <ul class="pagination justify-content-center">
            <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                <a class="page-link" href="?slug=<?php echo urlencode($slug); ?>&page=<?php echo max(1, $page - 1); ?>">Previous</a>
            </li>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                    <a class="page-link" href="?slug=<?php echo urlencode($slug); ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                </li>
            <?php endfor; ?>

            <li class="page-item <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>">
                <a class="page-link" href="?slug=<?php echo urlencode($slug); ?>&page=<?php echo min($totalPages, $page + 1); ?>">Next</a>
            </li>
        </ul>
    </nav>
</div>

<?php include "footer.php"; ?>
