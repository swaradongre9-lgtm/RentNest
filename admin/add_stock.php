<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

require_once "../db.php";
include "header.php";
include "sidebar.php";

// Handle stock update
if (isset($_POST['update_stock'])) {

    $product_id = $_POST['product_id'];
    $stock = $_POST['stock'];

    // Check if stock is negative
    if ($stock < 0) {
        echo "<script>alert('Stock quantity cannot be negative. Enter a valid quantity (0 or more).');</script>";
    } else {
        // If stock is 0, update stock to 0 (out of stock)
        $query = "UPDATE products SET stock = $stock WHERE id = $product_id";

        if (mysqli_query($conn, $query)) {
            if ($stock == 0) {
                echo "<script>alert('Product is now OUT OF STOCK!');</script>";
            } else {
                echo "<script>alert('Stock Updated Successfully! New stock: $stock');</script>";
            }
            // Redirect to refresh page
            echo "<script>window.location.href = 'add_stock.php';</script>";
        } else {
            echo "Error: " . mysqli_error($conn);
        }
    }
}
?>

<!-- SAME LAYOUT AS EDIT PRODUCT -->
<div style="margin-left:250px; padding:20px;">

    <div class="content" style="display:flex; justify-content:center; align-items:center; min-height:80vh;">

        <form class="edit-form" method="POST" style="
            background:white;
            padding:30px;
            border-radius:8px;
            box-shadow:0 4px 10px rgba(0,0,0,0.1);
            width:600px;
        ">

            <h2 style="text-align:center; margin-bottom:20px;">Add Stock</h2>

            <!-- Product Dropdown -->
            <label><b>Select Product</b></label>
            <select name="product_id" required style="width:100%; padding:10px; margin-bottom:15px;">
                <option value="">Select Product</option>

                <?php
                $res = mysqli_query($conn, "SELECT * FROM products");
                while ($row = mysqli_fetch_assoc($res)) {
                    // Show stock status in dropdown
                    $stock_status = ($row['stock'] <= 0) ? "OUT OF STOCK" : "Stock: " . $row['stock'];
                    echo "<option value='".$row['id']."'>".$row['name']." (".$stock_status.")</option>";
                }
                ?>
            </select>

            <!-- Stock Input -->
            <label><b>Enter Stock Quantity</b></label>
            <input type="number" name="stock" min="0" required 
                   style="width:100%; padding:10px; margin-bottom:15px;">
            <small style="display:block; margin-top:-10px; margin-bottom:15px; color:#666;">
                Enter <strong>0</strong> to set product as <strong>OUT OF STOCK</strong><br>
                Enter positive number to update stock quantity
            </small>

            <button type="submit" name="update_stock" style="
                width:100%;
                padding:10px;
                background:#4CAF50;
                color:white;
                border:none;
                border-radius:4px;
                font-size:16px;
                cursor:pointer;
            ">
                Update Stock
            </button>

        </form>

    </div>

</div>

<?php include "footer.php"; ?>