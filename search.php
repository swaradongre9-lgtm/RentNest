<?php
// Database connection (MySQLi)
$DB_HOST = "127.0.0.1";
$DB_NAME = "rental_app"; // your DB name
$DB_USER = "root";       // default XAMPP user
$DB_PASS = "";           // default password is empty

$conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

$q = isset($_GET['q']) ? trim($_GET['q']) : "";
$pageTitle = "Search - RentNest";

$results = [];
if ($q !== "") {
    $q_escaped = mysqli_real_escape_string($conn, $q);
    $sql = "SELECT p.*, c.name AS category_name 
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE p.name LIKE '%$q_escaped%' 
           OR p.description LIKE '%$q_escaped%'
           OR c.name LIKE '%$q_escaped%'
        ORDER BY p.created_at DESC";
    $query = mysqli_query($conn, $sql);
    if ($query) {
        while ($row = mysqli_fetch_assoc($query)) {
            $results[] = $row;
        }
    }
}
include "header.php";
?>

<h4 class="mb-3">Search Results for: <span class="text-primary"><?php echo htmlspecialchars($q); ?></span></h4>

<?php if ($q === ""): ?>
  <div class="alert alert-warning">Please enter a search term.</div>
<?php elseif (empty($results)): ?>
  <div class="alert alert-danger">No products found for "<?php echo htmlspecialchars($q); ?>".</div>
<?php else: ?>
  <div class="row g-3">
    <?php foreach ($results as $p): ?>
      <div class="col-md-4">
        <div class="card h-100 position-relative">
          <?php if (!empty($p['stock'])): ?>
            <span class="badge bg-success badge-stock"><?php echo $p['stock']; ?> in stock</span>
          <?php else: ?>
            <span class="badge bg-danger badge-stock">Out of stock</span>
          <?php endif; ?>
          <img src="<?php echo !empty($p['image_url']) ? $p['image_url'] : 'assets/placeholder.png'; ?>" 
               class="card-img-top" alt="<?php echo htmlspecialchars($p['name']); ?>">
          <div class="card-body">
            <h6 class="card-title"><?php echo htmlspecialchars($p['name']); ?></h6>
            <p class="text-muted small mb-1"><?php echo htmlspecialchars($p['category_name']); ?></p>
            <p class="fw-bold">₹<?php echo number_format($p['daily_rate'], 2); ?> / day</p>
            <a href="product.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-primary">View</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include "footer.php"; ?>

<?php mysqli_close($conn); ?>
