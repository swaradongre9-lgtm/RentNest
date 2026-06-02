<?php
$conn = mysqli_connect("localhost", "root", "", "rental_app");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
require_once "../db.php";
include "header.php";   
include "sidebar.php";  

/* STEP 1: Get ID safely */
$id = isset($_GET['id']) ? $_GET['id'] : 0;

/*  STEP 2: Fetch product FIRST (VERY IMPORTANT) */
$product = null;
$result = mysqli_query($conn, "SELECT * FROM products WHERE id='$id'");

if ($result && mysqli_num_rows($result) > 0) {
    $product = mysqli_fetch_assoc($result);
} else {
    die("Product not found");
}

/*  STEP 3: Handle update */
if (isset($_POST['update'])) {

    $name = $_POST['productName'];
    $desc = $_POST['description'];
    $price = $_POST['price'];

    /*  FIX: Always get valid category */
    $category = isset($_POST['category']) ? $_POST['category'] : $product['category_id'];

    if (empty($category)) {
        $category = $product['category_id'];
    }

    /*  FINAL UPDATE QUERY */
    $query = "UPDATE products 
              SET name='$name', 
                  description='$desc', 
                  daily_rate='$price', 
                  category_id='$category'
              WHERE id='$id'";

    if (mysqli_query($conn, $query)) {
        echo "<script>alert('Product Updated Successfully'); window.location='view_products.php';</script>";
        exit();
    } else {
        echo "Error: " . mysqli_error($conn);
    }
}
?>



<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Products</title>
    <style>
        /* Reset */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            display: flex;
            min-height: 100vh;
            flex-direction: column;
        }

        /* Header */
        header {
            width: 100%;
            height: 60px;
            background-color: #54a857;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: bold;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }

        /* Main layout */
        .container {
            display: flex;
            flex: 1;
        }


        /* Content area */
        .content {
            flex: 1;
            display: flex;
            justify-content: center; /* horizontal center */
            align-items: center;     /* vertical center */
            padding: 20px;
            background-color: #f4f4f4;
        }

        /* Edit product form */
        .edit-form {
            background-color: white;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
            width: 400px;
        }

        .edit-form h2 {
            margin-bottom: 20px;
            text-align: center;
            color: #333;
        }

        .edit-form label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
        }

        .edit-form input, 
        .edit-form textarea, 
        .edit-form select {
            width: 100%;
            padding: 8px 10px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }

        .edit-form button {
            width: 100%;
            padding: 10px;
            background-color: #4CAF50;
            border: none;
            color: white;
            font-size: 16px;
            cursor: pointer;
            border-radius: 4px;
        }

        .edit-form button:hover {
            background-color: #45a049;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .container {
                flex-direction: column;
            }
            .sidebar {
                width: 100%;
                display: flex;
                justify-content: space-around;
            }
            .content {
                padding: 10px;
            }
            .edit-form {
                width: 100%;
            }
        }
    </style>
</head>
<body>



    <div class="container"> 

        <div class="content">
            <form class="edit-form" method="POST" enctype="multipart/form-data">

    <h2>Edit Product</h2>

    <label>Product Name</label>
    <input type="text" name="productName" value="<?php echo $product['name']; ?>" required>

    <label>Description</label>
    <textarea name="description" required><?php echo $product['description']; ?></textarea>

    <label>Price</label>
    <input type="number" name="price" value="<?php echo $product['daily_rate']; ?>" required>

    <label>Category</label>
   <select name="category">
    <?php
    $cat_result = mysqli_query($conn, "SELECT * FROM categories");
    while ($row = mysqli_fetch_assoc($cat_result)) {

        $selected = ($row['id'] == $product['category_id']) ? "selected" : "";

        echo "<option value='{$row['id']}' $selected>{$row['name']}</option>";
    }
    ?>
</select>

    <label>Current Image</label><br>
    <img src="<?php echo $product['image_url']; ?>" width="100"><br><br>

    <label>Update Image</label>
    <input type="file" name="image">

    <button type="submit" name="update">Update Product</button>

    </form>
    </div>

</body>
</html>