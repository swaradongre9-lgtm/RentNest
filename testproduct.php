<?php
// product.php (single-file version)
// Place this file on your server (e.g. public_html/product.php)
// It expects a MySQL database with tables: categories, products (id, category_id, name, description, daily_rate, image_url, stock, created_at)

session_start();

// ---- Configuration ----
$DB_HOST = "127.0.0.1";
$DB_NAME = "rental_app";
$DB_USER = "root";
$DB_PASS = "";

// Connect
$conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if (!$conn) {
    die("DB Connection failed: " . mysqli_connect_error());
}

// Secure product id from GET
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    // safe redirect or message
    echo "Invalid product id.";
    exit;
}

// Fetch categories (sidebar)
$categories = [];
$cat_sql = "SELECT id, name FROM categories ORDER BY name ASC";
if ($cat_q = mysqli_query($conn, $cat_sql)) {
    while ($r = mysqli_fetch_assoc($cat_q)) {
        $categories[] = $r;
    }
}

// Fetch product
$product = null;
$sql = "
    SELECT p.*, c.name AS category_name
    FROM products p
    JOIN categories c ON c.id = p.category_id
    WHERE p.id = $id
    LIMIT 1
";
if ($q = mysqli_query($conn, $sql)) {
    $product = mysqli_fetch_assoc($q);
}

if (!$product) {
    echo "Product not found.";
    exit;
}

// Fetch recommended (simple)
$recommended_products = [];
$recommended_sql = "
    SELECT id, name, daily_rate, image_url
    FROM products
    WHERE id != $id
    ORDER BY created_at DESC
    LIMIT 4
";
if ($rq = mysqli_query($conn, $recommended_sql)) {
    while ($r = mysqli_fetch_assoc($rq)) $recommended_products[] = $r;
}

// Login check
$isLoggedIn = isset($_SESSION['user_id']);
$isLoggedIn = isset($_SESSION['user_id']);

// Include header (assumes header.php contains opening HTML, bootstrap css/js)
include "header.php";

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title><?php echo htmlspecialchars($product['name']); ?> — RentNest</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">

  <!-- Bootstrap CSS (CDN) -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    body { background:#f8f9fa; }
    .card { border-radius:12px; }
    .sticky-sidebar { position:sticky; top:20px; }
  </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="/">RentNest</a>
    <div>
      <?php if ($isLoggedIn): ?>
        <span class="me-2">Hello, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></span>
        <a href="logout.php" class="btn btn-outline-secondary btn-sm">Logout</a>
      <?php else: ?>
        <a href="login.php" class="btn btn-primary btn-sm">Login</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<div class="container my-4">
  <div class="row">
    <!-- Sidebar -->
    <aside class="col-md-3">
      <div class="sticky-sidebar">
        <h5 class="mb-3">Categories</h5>
        <ul class="list-group mb-4">
          <?php foreach ($categories as $c): ?>
            <li class="list-group-item">
              <a href="search.php?category=<?php echo intval($c['id']); ?>">
                <?php echo htmlspecialchars($c['name']); ?>
              </a>
            </li>
          <?php endforeach; ?>
        </ul>

        <h6 class="mt-4">Recommended</h6>
        <ul class="list-unstyled">
          <?php
          $rec_sql = "SELECT id, name FROM products ORDER BY created_at DESC LIMIT 5";
          if ($rec_q = mysqli_query($conn, $rec_sql)) {
              while ($rec = mysqli_fetch_assoc($rec_q)): ?>
                <li><a href="product.php?id=<?php echo $rec['id']; ?>"><?php echo htmlspecialchars($rec['name']); ?></a></li>
          <?php endwhile; } ?>
        </ul>
      </div>
    </aside>

    <!-- Main -->
    <main class="col-md-9">
      <div class="card shadow-lg p-4 mb-4">
        <div class="row g-3">
          <div class="col-md-5">
            <?php $image = !empty($product['image_url']) ? $product['image_url'] : 'assets/placeholder.png'; ?>
            <img src="<?php echo htmlspecialchars($image); ?>" class="img-fluid rounded" alt="<?php echo htmlspecialchars($product['name']); ?>">
          </div>

          <div class="col-md-7">
            <h2 class="fw-bold"><?php echo htmlspecialchars($product['name']); ?></h2>
            <p class="text-muted mb-1">
              <i class="bi bi-tag"></i> Category: <?php echo htmlspecialchars($product['category_name']); ?>
            </p>

            <?php if (!empty($product['stock']) && $product['stock'] > 0): ?>
              <span class="badge bg-success mb-2"><?php echo intval($product['stock']); ?> in stock</span>
            <?php else: ?>
              <span class="badge bg-danger mb-2">Out of stock</span>
            <?php endif; ?>

            <h4 class="text-primary my-3">₹<?php echo number_format($product['daily_rate'], 2); ?> / day</h4>
            <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>

            <!-- Actions -->
            <?php if (!empty($product['stock']) && $product['stock'] > 0): ?>
              <?php if ($isLoggedIn): ?>
                <div class="d-flex gap-2">
                  <button class="btn btn-primary btn-lg" onclick="openRentModal(<?php echo $product['id']; ?>,'rent')">
                    <i class="bi bi-cart-plus"></i> Rent This Product
                  </button>
                  <button class="btn btn-warning btn-lg" onclick="openRentModal(<?php echo $product['id']; ?>,'cart')">
                    <i class="bi bi-bag-plus"></i> Add to Cart
                  </button>
                </div>
              <?php else: ?>
                <a class="btn btn-primary btn-lg" href="login.php?redirect=product.php?id=<?php echo $product['id']; ?>">
                  <i class="bi bi-person-check"></i> Login to Rent
                </a>
              <?php endif; ?>
            <?php else: ?>
              <button class="btn btn-secondary btn-lg" disabled>Not Available</button>
            <?php endif; ?>

          </div>
        </div>
      </div>

      <!-- Recommended grid -->
      <?php if (!empty($recommended_products)): ?>
        <h4 class="mb-3">You may also like</h4>
        <div class="row g-3 mb-5">
          <?php foreach ($recommended_products as $rp): ?>
            <div class="col-md-3">
              <div class="card h-100">
                <img src="<?php echo !empty($rp['image_url']) ? htmlspecialchars($rp['image_url']) : 'assets/placeholder.png'; ?>" class="card-img-top" alt="<?php echo htmlspecialchars($rp['name']); ?>">
                <div class="card-body d-flex flex-column">
                  <h6 class="card-title"><?php echo htmlspecialchars($rp['name']); ?></h6>
                  <p class="fw-bold text-primary mb-2">₹<?php echo number_format($rp['daily_rate'],2); ?> / day</p>
                  <a href="product.php?id=<?php echo $rp['id']; ?>" class="btn btn-sm btn-outline-primary mt-auto">View</a>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

    </main>
  </div>
</div>

<!-- Modal (Quantity + Duration) -->
<div class="modal fade" id="rentModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form id="rentForm" action="checkout.php" method="post" class="needs-validation" novalidate>
        <div class="modal-header">
          <h5 class="modal-title">Rental Details</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>

        <div class="modal-body">
          <input type="hidden" name="product_id" id="modal_product_id" value="">
          <input type="hidden" name="action_type" id="modal_action_type" value="rent">

          <div class="mb-3">
            <label class="form-label">Quantity</label>
            <input type="number"
                   name="quantity"
                   id="modal_quantity"
                   class="form-control"
                   min="1"
                   max="<?php echo intval($product['stock']); ?>"
                   value="1"
                   required>
            <div class="invalid-feedback">Please enter a valid quantity (1 - <?php echo intval($product['stock']); ?>).</div>
          </div>

          <div class="mb-3">
            <label class="form-label">Rental Duration</label>
            <div class="input-group">
              <input type="number"
                     name="duration_value"
                     id="duration_value"
                     class="form-control"
                     min="1"
                     value="1"
                     required>
              <select name="duration_type" id="duration_type" class="form-select" required>
                <option value="days">Days</option>
                <option value="months">Months</option>
                <option value="years">Years</option>
              </select>
              <div class="invalid-feedback">Enter duration and unit.</div>
            </div>
          </div>

          <div id="modal_error" class="text-danger d-none"></div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Proceed to Checkout</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Bootstrap JS (CDN) and a small script -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
(function(){
  // Open modal and set fields
  window.openRentModal = function(productId, actionType) {
    document.getElementById('modal_product_id').value = productId;
    document.getElementById('modal_action_type').value = actionType === 'cart' ? 'cart' : 'rent';
    document.getElementById('modal_quantity').value = 1;
    document.getElementById('duration_value').value = 1;
    document.getElementById('duration_type').value = 'days';
    document.getElementById('modal_error').classList.add('d-none');

    var modalEl = document.getElementById('rentModal');
    var modal = new bootstrap.Modal(modalEl);
    modal.show();
  };

  // Client validation and stock check
  var form = document.getElementById('rentForm');
  form.addEventListener('submit', function(e){
    var qtyEl = document.getElementById('modal_quantity');
    var qty = parseInt(qtyEl.value) || 0;
    var maxQty = parseInt(qtyEl.max) || 0;
    var dur = parseInt(document.getElementById('duration_value').value) || 0;

    if (qty < 1 || qty > maxQty) {
      e.preventDefault();
      showError('Quantity must be between 1 and ' + maxQty + '.');
      qtyEl.classList.add('is-invalid');
      return false;
    } else {
      qtyEl.classList.remove('is-invalid');
    }

    if (dur < 1) {
      e.preventDefault();
      showError('Duration must be at least 1.');
      document.getElementById('duration_value').classList.add('is-invalid');
      return false;
    } else {
      document.getElementById('duration_value').classList.remove('is-invalid');
    }

    // If all ok, allow form to submit to checkout.php
  });

  function showError(msg){
    var box = document.getElementById('modal_error');
    box.textContent = msg;
    box.classList.remove('d-none');
  }
})();
</script>

</body>
</html>

<?php
// Close DB connection
include "footer.php";
mysqli_close($conn);
?>
