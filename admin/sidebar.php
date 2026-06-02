<style>
body{
  margin:0;
  font-family: Arial, sans-serif;
}

.sidebar{
  width:250px;
  height:100vh;
  background:#1e1e1e;
  color:#fff;
  position:fixed;
  left:0;
  top:0;
}

.sidebar h3{
  text-align:center;
  padding:15px 0;
  border-bottom:1px solid #333;
}

.sidebar a{
  display:block;
  padding:12px 20px;
  color:#fff;
  text-decoration:none;
  cursor:pointer;
}

.sidebar a:hover{
  background:#0d6efd;
}

.dropdown-btn{
  display:flex;
  justify-content:space-between;
  align-items:center;
}

.dropdown-container{
  display:none;
  background:#2a2a2a;
}

.dropdown-container a{
  padding-left:40px;
  font-size:14px;
}

.active{
  display:block;
}
</style>


<div class="sidebar">
  <h3>Admin Panel</h3>

  <a href="index.php">Dashboard</a>

  <!-- PRODUCTS -->
  <a class="dropdown-btn">Products <span>▼</span></a>
  <div class="dropdown-container">
    <a href="insert_product.php">Insert Product</a>
    <a href="view_products.php">View Products</a>
    
  </div>

  <!-- CATEGORIES -->
  <a class="dropdown-btn">Categories <span>▼</span></a>
  <div class="dropdown-container">
    <a href="insert_category.php">Insert Category</a>
     <a href="view_category.php">View Category</a>
    
  </div>

  <!-- Caraousal -->
  <a class="dropdown-btn">Caraousal <span>▼</span></a>
  <div class="dropdown-container">
    <a href="insert_slide.php">Insert Slide</a>
    <a href="view_slides.php">View Slide</a>
  </div>

  <!-- ORDERS -->
  <a href="view_orders.php">Orders</a>

  <li>
  <a href="view_bills.php"> Bills</a>
  </li>
  <li class="nav-item">
    <a href="view_extension_requests.php" class="nav-link">
        Extension Requests
    </a>
</li> 
  <!-- LOGOUT -->
  <a href="logout.php">Logout</a>
</div>


<script>
const dropdowns = document.querySelectorAll(".dropdown-btn");

dropdowns.forEach(btn => {
  btn.addEventListener("click", function(){
    const dropdown = this.nextElementSibling;
    dropdown.classList.toggle("active");
  });
});
</script>
