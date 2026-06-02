<?php
require "db.php";
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
// ===================== ALL FUNCTIONS DEFINED HERE =====================

function getTotalProducts($conn) {
    $result = mysqli_query($conn, "SELECT COUNT(*) as total FROM products");
    $row = mysqli_fetch_assoc($result);
    return $row['total'];
}

function getTotalProductsByCategory($conn, $category_id) {
    $stmt = mysqli_prepare($conn, "SELECT COUNT(*) as total FROM products WHERE category_id = ?");
    mysqli_stmt_bind_param($stmt, "i", $category_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    return $row['total'];
}

function getProductsPaginated($conn, $limit, $offset) {
    $sql = "
        SELECT p.*, c.name AS category_name 
        FROM products p 
        LEFT JOIN categories c ON c.id = p.category_id 
        ORDER BY p.id DESC 
        LIMIT $limit OFFSET $offset
    ";
    $result = mysqli_query($conn, $sql);
    $products = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
    return $products;
}

function getProductsByCategoryPaginated($conn, $category_id, $limit, $offset) {
    $sql = "
        SELECT p.*, c.name AS category_name 
        FROM products p 
        LEFT JOIN categories c ON c.id = p.category_id 
        WHERE p.category_id = $category_id 
        ORDER BY p.id DESC 
        LIMIT $limit OFFSET $offset
    ";
    $result = mysqli_query($conn, $sql);
    $products = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $products[] = $row;
    }
    return $products;
}

function getCategoriesWithCounts($conn) {
    $sql = "
        SELECT c.id, c.name, COUNT(p.id) as product_count 
        FROM categories c 
        LEFT JOIN products p ON p.category_id = c.id 
        GROUP BY c.id 
        ORDER BY c.name ASC
    ";
    $result = mysqli_query($conn, $sql);
    $categories = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $categories[] = $row;
    }
    return $categories;
}

function inr($amount) {
    return '₹' . number_format($amount, 2);
}

// ===================== END FUNCTIONS =====================

$pageTitle = "Dashboard - RentNest";

$selectedCategoryId = null;

if (isset($_GET['category']) && is_numeric($_GET['category'])) {
    $selectedCategoryId = (int) $_GET['category'];
}

/* ---------- Pagination ---------- */

$limit = 8;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Get total product count
$totalProducts = getTotalProducts($conn);
$totalPages = ceil($totalProducts / $limit);

// Fetch categories & products for this page
$categories = getCategoriesWithCounts($conn);
$products = getProductsPaginated($conn, $limit, $offset);

/* ---------- Category Filter ---------- */

$selectedCategoryId = isset($_GET['category']) ? (int)$_GET['category'] : 0;

$categories = getCategoriesWithCounts($conn);

if ($selectedCategoryId > 0) {
    $totalProducts = getTotalProductsByCategory($conn, $selectedCategoryId);
    $products = getProductsByCategoryPaginated($conn, $selectedCategoryId, $limit, $offset);
} else {
    $totalProducts = getTotalProducts($conn);
    $products = getProductsPaginated($conn, $limit, $offset);
}

$totalPages = ceil($totalProducts / $limit);

$slides = mysqli_query($conn, "SELECT * FROM sliders ORDER BY id ASC");

include "header.php";
?>

<style>
    .list-group-item {
        font-weight: 600;
        color: #1f2937;
        background: #ffffff;
    }

    body {
        background: linear-gradient(135deg, rgb(205,225,238), #d3e2ea);
    }
    
    .card {
        border-radius: 18px;
        transition: .3s;
    }
    
    .card:hover {
        transform: translateY(-6px);
        box-shadow: 0 15px 35px rgba(0,0,0,.15);
    }
    
    .badge-stock {
        position: absolute;
        top: 10px;
        left: 10px;
        font-size: 12px;
    }
    
    .list-group-item {
        border-radius: 2px;
        margin-bottom: 6px;
        font-weight: 800;
        color: #000000;
        background: #ffffff;
    }
    
    .pagination .page-link {
        border-radius: 50px;
    }
</style>

<?php if ($slides && mysqli_num_rows($slides) > 0): ?>
<div class="container mt-3">
    <div id="carouselExampleIndicators" class="carousel slide mb-4" data-bs-ride="carousel">
        <div class="carousel-indicators">
            <?php
            $i = 0;
            mysqli_data_seek($slides, 0);
            while ($row = mysqli_fetch_assoc($slides)):
            ?>
                <button type="button"
                    data-bs-target="#carouselExampleIndicators"
                    data-bs-slide-to="<?= $i ?>"
                    class="<?= ($i == 0) ? 'active' : '' ?>">
                </button>
            <?php $i++; endwhile; ?>
        </div>
        <div class="carousel-inner rounded shadow">
            <?php
            $i = 0;
            mysqli_data_seek($slides, 0);
            while ($slide = mysqli_fetch_assoc($slides)):
            ?>
                <div class="carousel-item <?= ($i == 0) ? 'active' : '' ?>">
                    <img src="assets/sliders/<?= htmlspecialchars($slide['image']) ?>"
                         class="d-block w-100"
                         style="max-height:450px; object-fit:cover;">
                </div>
            <?php $i++; endwhile; ?>
        </div>
        <button class="carousel-control-prev" type="button"
            data-bs-target="#carouselExampleIndicators" data-bs-slide="prev">
            <span class="carousel-control-prev-icon"></span>
        </button>
        <button class="carousel-control-next" type="button"
            data-bs-target="#carouselExampleIndicators" data-bs-slide="next">
            <span class="carousel-control-next-icon"></span>
        </button>
    </div>
</div>
<?php endif; ?>

<div class="container-fluid mt-3">
    <div class="row">
        <!-- ================= SIDEBAR ================= -->
        <?php include "sidebar.php"; ?>

        <!-- ================= PRODUCTS ================= -->
        <div class="col-md-10">
            <h4 class="mb-3 fw-bold">
                <?= $selectedCategoryId ? 'Category Products' : 'Latest Products' ?>
            </h4>

            <div class="row g-4">
                <?php if (!$products): ?>
                    <p class="text-muted">No products found.</p>
                <?php endif; ?>

                <?php foreach ($products as $p): ?>
                    <div class="col-md-3">
                        <div class="card h-100 position-relative">
                            <?php if ($p['stock'] > 0): ?>
                                <span class="badge bg-warning text-dark badge-stock">
                                    <?= $p['stock'] ?> in stock
                                </span>
                            <?php else: ?>
                                <span class="badge bg-danger badge-stock">Out of stock</span>
                            <?php endif; ?>

                            <img src="<?= $p['image_url'] ?: 'assets/placeholder.png' ?>"
                                 class="card-img-top"
                                 style="height:200px;object-fit:cover">

                            <div class="card-body">
                                <h6><?= htmlspecialchars($p['name']) ?></h6>
                                <p class="small text-muted"><?= htmlspecialchars($p['category_name']) ?></p>
                                <p class="fw-bold text-primary"><?= inr($p['daily_rate']) ?> / day</p>

                                <a href="product.php?id=<?= $p['id'] ?>"
                                   class="btn btn-outline-primary btn-sm w-100">
                                   View Product
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- ================= PAGINATION ================= -->
            <nav aria-label="Page navigation" class="mt-4">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo max(1, $page - 1); ?>">Previous</a>
                    </li>
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?php echo ($i == $page) ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>">
                        <a class="page-link" href="?page=<?php echo min($totalPages, $page + 1); ?>">Next</a>
                    </li>
                </ul>
            </nav>
        </div>
    </div>
</div>

<?php include "footer.php"; ?>