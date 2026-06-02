<div class="row">
  <!-- Sidebar -->
  <aside class="col-md-2 mb-4 mr-2 list-group" role="tablist">
    <div class="sticky-sidebar">
      
      <h4 class="mb-3 fw-bold">Categories</h4>

      <div class="category-sidebar shadow-sm">
        <div class="list-group">
          <a href="index.php"
             class="list-group-item list-group-item-action <?= !isset($_GET['category']) ? 'active' : '' ?>">
            All
          </a>

          <?php foreach ($categories as $cat): ?>
            <a href="index.php?category=<?= $cat['id'] ?>"
               class="list-group-item list-group-item-action d-flex justify-content-between align-items-center
               <?= (isset($_GET['category']) && $_GET['category'] == $cat['id']) ? 'active' : '' ?>">
              <?= ucfirst($cat['name']) ?>
              <?php 
              // Safe way to get count - checks if product_count exists, if not uses 0
              $count = $cat['product_count'] ?? $cat['count'] ?? 0;
              ?>
              <span class="badge bg-primary rounded-pill"><?= $count ?></span>
            </a>
          <?php endforeach; ?>
        </div>

        <h6 class="mt-4">Recently Added</h6>
        <ul class="list-unstyled">
          <?php
          $rec_sql = "SELECT id, name FROM products ORDER BY created_at DESC LIMIT 5";
          $rec_q = mysqli_query($conn, $rec_sql);
          while ($r = mysqli_fetch_assoc($rec_q)): ?>
            <li><a href="product.php?id=<?php echo $r['id']; ?>"><?php echo htmlspecialchars($r['name']); ?></a></li>
          <?php endwhile; ?>
        </ul>
      </div>
    </div>
  </aside>