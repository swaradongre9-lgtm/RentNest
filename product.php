<?php
session_start();

// -------------------------------
// Database Configuration
// -------------------------------
  require "db.php";

// -------------------------------
// Get Product ID

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    echo "Invalid Product ID";
    exit;
}

// -------------------------------
// Fetch Categories
// -------------------------------
$categories = [];
$cat_sql = "SELECT id, name FROM categories ORDER BY name ASC";
$cat_query = mysqli_query($conn, $cat_sql);
while ($row = mysqli_fetch_assoc($cat_query)) {
    $categories[] = $row;
}

// -------------------------------
// Fetch Product Details
// -------------------------------
$product = null;
$sql = "
    SELECT p.*, c.name AS category_name
    FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE p.id = $id
    LIMIT 1
";
$query = mysqli_query($conn, $sql);
$product = mysqli_fetch_assoc($query);

if (!$product) {
    echo "Product not found";
    exit;
}

// -------------------------------
// Fetch Recommended Products
// -------------------------------
$recommended_products = [];
$recommended_sql = "
    SELECT id, name, daily_rate, image_url
    FROM products
    WHERE id != $id
    ORDER BY created_at DESC
    LIMIT 4
";
$recommended_query = mysqli_query($conn, $recommended_sql);
while ($rp = mysqli_fetch_assoc($recommended_query)) {
    $recommended_products[] = $rp;
}

// -------------------------------
// Login Check
// -------------------------------
$isLoggedIn = isset($_SESSION['user_id']);

require_once "functions.php";
$pageTitle = "Products - RentNest";

// ----- Pagination Setup -----
$limit = 8; // Show 8 products per page
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Get total product count
$totalProducts = getTotalProducts($conn); // You will add this function in functions.php
$totalPages = ceil($totalProducts / $limit);

// Fetch categories & products for this page
$categories = getCategoriesWithCounts($conn);
$products = getProductsPaginated($conn, $limit, $offset); // New function to fetch limited products


include "header.php";
include "sidebar.php";

?>
<style>
      .list-group-item {
        font-weight: 600;
        color: #1f2937; /* dark readable */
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
.list-group-item {
    border-radius:2px;
    margin-bottom:6px;
}
.list-group-item {
    border-radius:2px;
    margin-bottom:6px;
}
.list-group-item {
    font-weight: 800;
    color: #000000; /* dark readable */
    background: #ffffff;
}
.pagination .page-link {
    border-radius:50px;
}
</style>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($product['name']); ?> | RentNest</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

   
</head>

<body>

    <!-- MAIN PRODUCT CONTENT -->
    <div class="col-md-9">
      <div class="card shadow-lg p-4">
        <div class="row">

          <!-- Product Image -->
          <div class="col-md-5">
            <img src="<?php echo !empty($product['image_url']) ? $product['image_url'] : 'assets/placeholder.png'; ?>"
                 class="img-fluid rounded">
          </div>

          <!-- Product Details -->
          <div class="col-md-7">
            <h2 class="fw-bold"><?php echo htmlspecialchars($product['name']); ?></h2>

            <p class="text-muted">
              <i class="bi bi-tag"></i> Category:
              <?php echo htmlspecialchars($product['category_name']); ?>
            </p>

            <?php if ($product['stock'] > 0): ?>
              <span class="badge bg-success mb-2"><?php echo $product['stock']; ?> in stock</span>
            <?php else: ?>
              <span class="badge bg-danger mb-2">Out of stock</span>
            <?php endif; ?>

            <h4 class="text-primary">₹<?php echo number_format($product['daily_rate']); ?> / day</h4>

            <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>

            <!-- ACTION BUTTONS -->
            <?php if ($product['stock'] > 0): ?>

              <?php if ($isLoggedIn): ?>
              <div class="d-flex gap-2">

               
          
                <!-- Add to Cart Button -->
                <button class="btn btn-warning btn-lg openModal"
                        data-action="cart">
                  <i class="bi bi-bag-plus"></i> Add to Cart
                </button>
              </div>

              <?php else: ?>
                <a href="login.php" class="btn btn-primary btn-lg">Login to Rent</a>
              <?php endif; ?>

            <?php else: ?>
              <button class="btn btn-secondary btn-lg" disabled>Not Available</button>
            <?php endif; ?>

          </div>

        </div>
      </div>

      <!-- Recommended Products -->
      <h3 class="mt-5">You May Also Like</h3>
      <div class="row g-3 mt-2">

        <?php foreach ($recommended_products as $rp): ?>
        <div class="col-md-3">
          <div class="card">
            <img src="<?php echo !empty($rp['image_url']) ? $rp['image_url'] : 'assets/placeholder.png'; ?>"
                 class="card-img-top">
            <div class="card-body">
              <h6><?php echo $rp['name']; ?></h6>
              <p class="fw-bold text-primary">₹<?php echo $rp['daily_rate']; ?>/day</p>
              <a href="product.php?id=<?php echo $rp['id']; ?>" class="btn btn-sm btn-outline-primary">View</a>
            </div>
          </div>
        </div>
        <?php endforeach; ?>

      </div>

    </div>

<!-- RENT / CART MODAL -->
<div class="modal fade" id="rentModal">
  <div class="modal-dialog">
    <div class="modal-content">

      <form id="rentForm" method="POST">

        <div class="modal-header">
          <h5 class="modal-title">Select Quantity & Duration</h5>
          <button class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">

          <input type="hidden" id="modal_action" name="action">
          <input type="hidden" id="modal_product" name="product_id" value="<?php echo $product['id']; ?>">

          <label>Quantity</label>
          <input type="number"
                 class="form-control mb-3"
                 id="modal_quantity"
                 name="quantity"
                 min="1"
                 max="<?php echo $product['stock']; ?>"
                 value="1" required>

          <label>Duration</label>
          <div class="input-group">
            <input type="number" name="duration_value" id="duration_value"
                   min="1" value="1" class="form-control" required>

            <select name="duration_type" id="duration_type" class="form-select">
              <option value="days">Days</option>
              <option value="months">Months</option>
              <option value="years">Years</option>
            </select>
          </div>

          <p id="modal_error" class="text-danger mt-2 d-none"></p>

        </div>

        <div class="modal-footer">
          <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button class="btn btn-primary" id="modalSubmitBtn">Add to Cart</button>
        </div>

      </form>

    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// -------------------------------
// Modal opening logic
// -------------------------------
document.querySelectorAll(".openModal").forEach(btn => {
    btn.addEventListener("click", function() {

        let action = this.dataset.action; // rent OR cart
        document.getElementById("modal_action").value = action;

        // Change modal button text based on action
        document.getElementById("modalSubmitBtn").textContent =
            action === "rent" ? "Proceed to Checkout" : "Add to Cart";

        let modal = new bootstrap.Modal(document.getElementById("rentModal"));
        modal.show();
    });
});

// -------------------------------
// Form Submit Logic
// -------------------------------
document.getElementById("rentForm").addEventListener("submit", function(e) {

    let action = document.getElementById("modal_action").value;

    if (action === "rent") {
        this.action = "checkout.php";
    } else {
        this.action = "add_to_cart.php";
    }

    this.submit();
});
</script>

</body>
</html>

<?php
include "footer.php";
mysqli_close($conn);
?>
