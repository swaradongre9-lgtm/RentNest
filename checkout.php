<?php
// checkout.php - RentNest
// Handles checkout for single rent action (from product page) or cart (session)
// Implements:
// - item listing (left)
// - payment and coupon on right
// - >3 months discount (10%)
// - coupon codes (WELCOME10 -> 10% , FLAT500 -> flat 500)
// - stock validation, totals, inserts order (if tables exist)
ob_start(); 
session_start();

// Initialize coupon session if not set
if (!isset($_SESSION['coupon_code'])) {
    $_SESSION['coupon_code'] = '';
}

// Calculate deposit from cart
$total_rental = 0;
$total_deposit = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $total_rental += $item['rental_amount']??0;
        $total_deposit += $item['deposit_amount']??0;
    }
}
// DB config
$DB_HOST = "127.0.0.1";
$DB_NAME = "rental_app";
$DB_USER = "root";
$DB_PASS = "";
// Connect
$conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if (!$conn) {
    die("DB Connection failed: " . mysqli_connect_error());
}

// Database Configuration
  require "db.php";
  include "header.php";

// Helpers
function conv_to_days($value, $type) {
    $value = intval($value);
    if ($value <= 0) return 0;
    switch ($type) {
        case 'days': return $value;
        case 'months': return $value * 30; // approximate
        case 'years': return $value * 365;
        default: return $value;
    }
}

$user = null;
if (isset($_SESSION['user_id'])) {
    $uid = intval($_SESSION['user_id']);
    $uq = mysqli_query($conn, "SELECT name, phone, address FROM users WHERE id = $uid");
    $user = mysqli_fetch_assoc($uq);
}


$user_address = [];

if (isset($_SESSION['user_id'])) {
    $uid = $_SESSION['user_id'];
    $q = mysqli_query($conn, "SELECT name, phone, address FROM users WHERE id=$uid");
    $user_address = mysqli_fetch_assoc($q);
}


// Coupon logic (simple built-in map). You may replace this with DB table lookup.
// Coupon logic with minimum order requirements
function get_coupon_discount($code, $subtotal) {
    $code = trim(strtoupper($code));
    if ($code === '') return ['type'=>'none','amount'=>0,'label'=>''];
    
    // Define coupons with their minimum order requirements
    $coupons = [
        'WELCOME10' => [
            'type' => 'percent',
            'amount' => 10,
            'min_order' => 1000,  // Minimum ₹1000 to use this coupon
            'label' => 'WELCOME10 (10% off on orders above ₹1000)'
        ],
        'FLAT500' => [
            'type' => 'flat',
            'amount' => 500,
            'min_order' => 2500,  // Minimum ₹2500 to use this coupon
            'label' => 'FLAT500 (₹500 off on orders above ₹2500)'
        ]
    ];
    
    // Check if coupon exists
    if (isset($coupons[$code])) {
        $coupon = $coupons[$code];
        
        // Check if order meets minimum amount requirement
        if ($subtotal < $coupon['min_order']) {
            return [
                'type' => 'none',
                'amount' => 0,
                'label' => "Coupon {$code} requires minimum order of ₹" . number_format($coupon['min_order'], 2) . ". Current total: ₹" . number_format($subtotal, 2)
            ];
        }
        
        return [
            'type' => $coupon['type'],
            'amount' => $coupon['amount'],
            'label' => $coupon['label']
        ];
    }
    
    return ['type'=>'none','amount'=>0,'label'=>'Invalid coupon'];
}
// each item: ['product_id'=>.., 'quantity'=>.., 'duration_value'=>.., 'duration_type'=>..]
$session_cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];

// If coming from product modal (single rent), convert POST to $cart_items
$cart_items = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type']) && $_POST['action_type'] === 'rent' && isset($_POST['product_id'])) {
    // Single item checkout from modal
    $p_id = intval($_POST['product_id']);
    $qty = intval($_POST['quantity']);
    $duration_value = intval($_POST['duration_value']);
    $duration_type = $_POST['duration_type'] ?? 'days';

    $cart_items[] = [
        'product_id' => $p_id,
        'quantity' => $qty,
        'duration_value' => $duration_value,
        'duration_type' => $duration_type
    ];
    // Also store in session temp so user can see as cart (optional)
    $_SESSION['last_checkout_items'] = $cart_items;
} elseif (!empty($session_cart)) {
    // Cart checkout from session
    $cart_items = $session_cart;
} elseif (isset($_SESSION['last_checkout_items'])) {
    $cart_items = $_SESSION['last_checkout_items'];
}

// If user submitted coupon or placed order via POST with place_order set
$applied_coupon_code = '';
$coupon_info = ['type'=>'none','amount'=>0,'label'=>''];
$coupon_message = '';
$message = '';
$order_result = null;
$order_success_data = null; // Store order success data for popup

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle coupon application
    if (isset($_POST['apply_coupon'])) {
        $applied_coupon_code = trim($_POST['coupon_code']);
        
        // Store in session
        if (!empty($applied_coupon_code)) {
            $_SESSION['coupon_code'] = $applied_coupon_code;
            $coupon_message = '<div class="alert alert-success">Coupon applied: ' . htmlspecialchars($applied_coupon_code) . '</div>';
        } else {
            $_SESSION['coupon_code'] = '';
            $coupon_message = '<div class="alert alert-warning">Please enter a coupon code</div>';
        }
        
        // Redirect to avoid form resubmission
        header("Location: checkout.php");
        exit;
    }
}

// Get coupon code from session
$applied_coupon_code = isset($_SESSION['coupon_code']) ? $_SESSION['coupon_code'] : '';

// If placing order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    // Required: user must be logged in
    if (!isset($_POST['agree_terms']) || $_POST['agree_terms'] != '1') {
        $message = '<div class="alert alert-danger">You must agree to the Rental Agreement to proceed.</div>';
        $agreement_error = true;
    }
    
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php?redirect=checkout.php");
        exit;
    }
    
    $payment_method = $_POST['payment_method'] ?? 'cod';
    $applied_coupon_code = trim($_POST['coupon_code'] ?? '');
    
    if (!isset($agreement_error)) {
        // Rebuild cart_items from session if available and no direct POST items
        if (empty($cart_items) && !empty($_SESSION['cart'])) {
            $cart_items = $_SESSION['cart'];
        }
        if (empty($cart_items) && isset($_SESSION['last_checkout_items'])) {
            $cart_items = $_SESSION['last_checkout_items'];
        }

        // Validate cart and compute totals (also check stock)
        $errors = [];
        $order_items = [];
        $subtotal = 0.0;
        foreach ($cart_items as $ci) {
            $pid = intval($ci['product_id']);
            $qty = max(1, intval($ci['quantity']));
            $dval = max(1, intval($ci['duration'] ?? $ci['duration_value'] ?? 1));
            $dtype = $ci['duration_type'] ?? 'days';

            // fetch product live data and stock
            $rs = mysqli_query($conn, "SELECT id, name, daily_rate, stock FROM products WHERE id = $pid LIMIT 1");
            if (!$rs || mysqli_num_rows($rs) == 0) {
                $errors[] = "Product #$pid not found.";
                continue;
            }
            $prod = mysqli_fetch_assoc($rs);
            if ($qty > intval($prod['stock'])) {
                $errors[] = "Only " . intval($prod['stock']) . " units available for " . htmlspecialchars($prod['name']);
                continue;
            }
            $days = conv_to_days($dval, $dtype);
            if ($days <= 0) { $errors[] = "Invalid duration for " . htmlspecialchars($prod['name']); continue; }

            $line_total = floatval($prod['daily_rate']) * $qty * $days;
            $subtotal += $line_total;

            $order_items[] = [
                'product_id'=>$pid,
                'name'=>$prod['name'],
                'daily_rate'=>floatval($prod['daily_rate']),
                'quantity'=>$qty,
                'duration_value'=>$dval,
                'duration_type'=>$dtype,
                'duration_days'=>$days,
                'line_total'=>$line_total
            ];
        }

        if (!empty($errors)) {
            $message = implode("<br>", $errors);
        } else {
            // Apply duration discount: if any item has duration > 3 months ( >90 days ) -> 10% off subtotal
            $duration_discount = 0.0;
            foreach ($order_items as $it) {
                if ($it['duration_days'] > 90) {
                    $duration_discount = max($duration_discount, 0.10); // 10%
                }
            }

            $duration_discount_amount = $subtotal * $duration_discount;

            // Apply coupon
            $coupon_info = get_coupon_discount($applied_coupon_code, $subtotal - $duration_discount_amount);
            $coupon_amount = 0.0;
            if ($coupon_info['type'] === 'percent') {
                $coupon_amount = ($coupon_info['amount']/100.0) * ($subtotal - $duration_discount_amount);
            } elseif ($coupon_info['type'] === 'flat') {
                $coupon_amount = min($coupon_info['amount'], ($subtotal - $duration_discount_amount));
            }

            // Final total
            $subtotal = (float) $subtotal;
            $duration_discount_amount = (float) $duration_discount_amount;
            $coupon_amount = (float) $coupon_amount;
            
            $total_amount = $subtotal - $duration_discount_amount - $coupon_amount;
            $grand_total = $total_amount;

            $total_after_discounts = max(0, $subtotal - $duration_discount_amount - $coupon_amount);

            // Example tax (optional) - we keep it simple and set to 0 or 18%
            $tax_rate = 0.00; // set to 0.18 for 18% GST if needed
            $tax_amount = $total_after_discounts * $tax_rate;
            $grand_total = $total_after_discounts + $tax_amount;

            // Insert order into DB if orders tables exist. Wrap in transaction if possible.
            $user_id = intval($_SESSION['user_id']);
            $now = date('Y-m-d H:i:s');

            $can_insert = false;
            $res = mysqli_query($conn, "SHOW TABLES LIKE 'orders'");
            if ($res && mysqli_num_rows($res) > 0) $can_insert = true;

            if ($can_insert) {
                mysqli_begin_transaction($conn);

                try {
                    // 1️⃣ Insert into orders
                    $total_amount = $grand_total;
                    $deposit_amount = $total_deposit;
                    
                    $stmt = mysqli_prepare($conn, "
                        INSERT INTO orders
                        (user_id, subtotal, duration_discount, coupon_code, coupon_amount, tax, grand_total, total_amount, payment_method, deposit_amount, agreed_to_terms)
                        VALUES (?,?,?,?,?,?,?,?,?,?,1)
                    ");
                    
                    mysqli_stmt_bind_param(
                        $stmt,
                        "iddsddddsd",
                        $user_id,
                        $subtotal,
                        $duration_discount_amount,
                        $applied_coupon_code,
                        $coupon_amount,
                        $tax,
                        $grand_total,
                        $total_amount,
                        $payment_method,
                        $deposit_amount,
                    );

                    mysqli_stmt_execute($stmt);
                    $order_id = mysqli_insert_id($conn);

                    // 2️⃣ Insert order items
                    foreach ($_SESSION['cart'] as $item) {
                        $product_id = $item['product_id'];
                        $price = $item['price'] ?? $item['daily_rate'] ?? 0;
                        $qty = $item['quantity'];
                        $duration = $item['duration'] ?? $item['duration_value'] ?? 1;
                        $line_total = $item['line_total'] ?? 0;

                        mysqli_query($conn,
                            "INSERT INTO order_items
                            (order_id, product_id, price, quantity, duration, line_total)
                            VALUES
                            ('$order_id', '$product_id', '$price', '$qty', '$duration', '$line_total')"
                        );
                    }

                    // 3️⃣ Commit
                    mysqli_commit($conn);
                    
                    // Store order data for popup instead of redirecting
                    $order_success_data = [
                        'order_id' => $order_id,
                        'total' => $grand_total,
                        'payment_method' => $payment_method
                    ];
                    
                    // Clear cart
                    unset($_SESSION['cart']);
                    unset($_SESSION['last_checkout_items']);
                    
                    // Don't redirect - stay on same page and show popup

                } catch (Exception $e) {
                    mysqli_rollback($conn);
                    $message = "Order failed: " . $e->getMessage();
                }

            } else {
                // If orders table does not exist, simulate order success
                $order_success_data = [
                    'order_id' => 'SIM-' . time(),
                    'total' => $grand_total,
                    'payment_method' => $payment_method
                ];
                unset($_SESSION['cart']);
                unset($_SESSION['last_checkout_items']);
            }
        }
    }
}


// Compute display totals (when not placing order) for front-end
$display_items = [];
$display_subtotal = 0.0;
foreach ($cart_items as $ci) {
    $pid = intval($ci['product_id']);
    $qty = max(1, intval($ci['quantity']));
    $dval = max(1, intval($ci['duration_value'] ?? $ci['duration'] ?? 1));
    $dtype = $ci['duration_type'] ?? 'days';
    $rs = mysqli_query($conn, "SELECT id, name, daily_rate, stock, image_url FROM products WHERE id = $pid LIMIT 1");
    if (!$rs || mysqli_num_rows($rs) == 0) continue;
    $prod = mysqli_fetch_assoc($rs);
    $days = conv_to_days($dval, $dtype);
    $line_total = floatval($prod['daily_rate']) * $qty * $days;
    $display_items[] = [
        'product_id'=>$pid,
        'name'=>$prod['name'],
        'daily_rate'=>floatval($prod['daily_rate']),
        'quantity'=>$qty,
        'duration_value'=>$dval,
        'duration_type'=>$dtype,
        'duration_days'=>$days,
        'line_total'=>$line_total,
        'stock'=>$prod['stock'],
        'image_url'=>$prod['image_url']
    ];
    $display_subtotal += $line_total;
}

// Re-evaluate discounts for display
$display_duration_discount = 0.0;
foreach ($display_items as $it) {
    if ($it['duration_days'] > 90) { $display_duration_discount = max($display_duration_discount, 0.10); break; }
}
$display_duration_discount_amount = $display_subtotal * $display_duration_discount;
$display_subtotal_after_duration = $display_subtotal - $display_duration_discount_amount;

// Recalculate coupon if user applied (simple)
$coupon_info = get_coupon_discount($applied_coupon_code, $display_subtotal_after_duration);
$display_coupon_amount = 0.0;
if ($coupon_info['type'] === 'percent') {
    $display_coupon_amount = ($coupon_info['amount']/100.0) * $display_subtotal_after_duration;
} elseif ($coupon_info['type'] === 'flat') {
    $display_coupon_amount = min($coupon_info['amount'], max(0, $display_subtotal_after_duration));
}

$display_total_after = max(0, $display_subtotal_after_duration - $display_coupon_amount);
$tax_rate = 0.00;
$display_tax = $display_total_after * $tax_rate;
$display_grand_total = $display_total_after + $display_tax;
$display_security_deposit = $display_subtotal * 0.5;
$display_total_payable = $display_grand_total + $display_security_deposit;


// If coming directly from product.php (RENT)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'rent') {

    $product_id = intval($_POST['product_id']);
    $quantity = intval($_POST['quantity']);
    $duration_value = intval($_POST['duration_value']);
    $duration_type = $_POST['duration_type'];
    
    // Fetch product from DB
    $product_sql = "SELECT * FROM products WHERE id = $product_id LIMIT 1";
    $pquery = mysqli_query($conn, $product_sql);
    $product = mysqli_fetch_assoc($pquery);

    if ($product) {
        // TEMP CART FOR CHECKOUT ONLY (not adding to cart)
        $_SESSION['checkout_item'] = [
            "product_id"     => $product_id,
            "name"           => $product['name'],
            "image"          => $product['image_url'],
            "rate"           => $product['daily_rate'],
            "quantity"       => $quantity,
            "duration_val"   => $duration_value,
            "duration_type"  => $duration_type
        ];
    }

    header("Location: checkout.php");
    
}

?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Checkout — RentNest</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body>
<div class="container my-4">
  <div class="row">
    <aside class="col-md-2 mb-4 list-group"  role="tablist">
    <hr>
<div class="card p-3 mb-3">
  <h5>Delivery Address</h5>

  <p><strong>Name:</strong> <?= htmlspecialchars($user['name'] ?? '') ?></p>
  <p><strong>Phone:</strong> <?= htmlspecialchars($user['phone'] ?? 'Not added') ?></p>
  <p><strong>Address:</strong><br><?= nl2br(htmlspecialchars($user['address'] ?? 'Not added')) ?></p>

  <a href="edit_profile.php" class="btn btn-sm btn-outline-primary">
    Change Address
  </a>
</div>


  </aside>  
  
    <div class="col-md-6">
      <h4>Cart / Items</h4>
      <?php if (empty($display_items)): ?>
        <div class="alert alert-info">No items in cart.</div>
      <?php else: ?>
        <?php foreach ($display_items as $it): ?>
          <div class="card mb-3">
            <div class="row g-0">
              <div class="col-md-3">
                <img src="<?php echo !empty($it['image_url']) ? htmlspecialchars($it['image_url']) : 'assets/placeholder.png'; ?>" class="img-fluid rounded-start" alt="<?php echo htmlspecialchars($it['name']); ?>">
              </div>
              <div class="col-md-9">
                <div class="card-body">
                  <h5 class="card-title"><?php echo htmlspecialchars($it['name']); ?></h5>
                  <p class="mb-1">Rate: ₹<?php echo number_format($it['daily_rate'],2); ?> / day</p>
                  <p class="mb-1">Quantity: <?php echo intval($it['quantity']); ?> (Stock: <?php echo intval($it['stock']); ?>)</p>
                  <p class="mb-1">Duration: <?php echo intval($it['duration_value']); ?> <?php echo htmlspecialchars($it['duration_type']); ?> (<?php echo intval($it['duration_days']); ?> days)</p>
                  <p class="fw-bold">Line total: ₹<?php echo number_format($it['line_total'],2); ?></p>
                </div>
                <a href="remove_from_cart.php?id=<?php echo intval($it['product_id']); ?>"
                 class="btn btn-sm btn-outline-danger shadow position-absolute top-50 end-0 me-4 translate-middle-y">
                 Remove
                </a>
              </div>
              
            </div>
            
          </div>
        <?php endforeach; ?>
      <?php endif; ?>

      <?php if (!empty($message)): ?>
        <div class="alert alert-danger"><?php echo $message; ?></div>
      <?php endif; ?>

      <?php if ($order_result): ?>
        <div class="alert alert-success">
          Order placed successfully. Order ID: <?php echo htmlspecialchars($order_result['order_id']); ?>. Total: ₹<?php echo number_format($order_result['grand_total'],2); ?>
        </div>
      <?php endif; ?>

    </div>

    <div class="col-md-4">
      <div class="card p-3">
        <h5>Payment Summary</h5>
        
        <!-- Show coupon message if any -->
        <?php if (!empty($coupon_message)): ?>
            <?php echo $coupon_message; ?>
        <?php endif; ?>
        
        <p>Subtotal: <strong>₹<?php echo number_format($display_subtotal,2); ?></strong></p>
        
        <?php if ($display_duration_discount_amount > 0): ?>
            <p class="text-success">Duration Discount (10% for >3 months): <strong>-₹<?php echo number_format($display_duration_discount_amount,2); ?></strong></p>
        <?php endif; ?>
        
        <p>After Duration Discount: <strong>₹<?php echo number_format($display_subtotal_after_duration,2); ?></strong></p>
        
        <?php if (!empty($applied_coupon_code) && $coupon_info['type'] !== 'none'): ?>
            <p>Coupon Applied: <strong><?php echo htmlspecialchars($applied_coupon_code); ?></strong> 
               (-₹<?php echo number_format($display_coupon_amount,2); ?>)
               <br><small class="text-muted"><?php echo htmlspecialchars($coupon_info['label']); ?></small>
            </p>
        <?php else: ?>
            <p>Coupon: <em>No coupon applied</em></p>
        <?php endif; ?>
        
        <hr>
        <p><strong>Rental Amount:</strong> ₹<?php echo number_format($display_total_after,2); ?></p>
        <p class="text-warning"><strong>Security Deposit (50%):</strong> ₹<?php echo number_format($display_security_deposit,2); ?></p>
        <hr>
        <h4>Total Payable: ₹<?php echo number_format($display_total_payable,2); ?></h4>
        
        <form method="post" class="mt-3" id="couponForm">
          <div class="mb-2">
            <label class="form-label">Coupon code</label>
            <div class="input-group">
              <input type="text" name="coupon_code" class="form-control" value="<?php echo htmlspecialchars($applied_coupon_code); ?>" placeholder="Enter coupon code">
              <button type="submit" name="apply_coupon" class="btn btn-outline-primary">Apply Coupon</button>
            </div>
          </div>
        </form>

        <hr>
        <form method="post" id="checkoutForm">
        <div class="mb-3">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="agree_terms" id="agreeTerms" value="1">
                <label class="form-check-label" for="agreeTerms">
                    I have read and agree to the 
                    <a href="#" data-bs-toggle="modal" data-bs-target="#rentalAgreementModal">Rental Agreement</a>
                </label>
            </div>
            <small class="text-muted">Security deposit (50%) is refundable as per agreement terms.</small>
        </div>

        <div class="mb-2">
            <label class="form-label">Payment Method</label>
            <select name="payment_method" id="paymentMethodSelect" class="form-select" required>
                <option value="">-- Select Payment Method --</option>
                <option value="upi">UPI</option>
                <option value="card">Card</option>
                <option value="cod">Cash on Delivery</option>
            </select>
        </div>

        <!-- UPI Section -->
        <div id="upiSection" class="payment-section d-none mb-3">
            <label class="form-label">Enter UPI ID</label>
            <input type="text" id="upiInput" name="payment_details" class="form-control" placeholder="Enter UPI ID (e.g. name@upi)">
        </div>

        <!-- Card Section -->
        <div id="cardSection" class="payment-section d-none mb-3">
            <label class="form-label">Enter Card Number</label>
            <input type="text" id="cardInput" name="payment_details" class="form-control" placeholder="Enter Card Number" maxlength="16">
        </div>

        <!-- COD Section -->
        <div id="codSection" class="payment-section d-none mb-3">
            <div class="alert alert-info mb-0">
                <i class="bi bi-cash-coin me-2"></i> You have selected <strong>Cash on Delivery</strong>. Please keep the exact amount ready at the time of delivery.
            </div>
        </div>

        <!-- Global Message Box -->
        <div id="paymentMessage" class="mt-2 mb-2"></div>

          <input type="hidden" name="place_order" value="1">
          <!-- carry over last checkout items if they came from modal -->
          <?php if (!empty($_SESSION['last_checkout_items'])): ?>
            <?php foreach ($_SESSION['last_checkout_items'] as $idx=>$ci): ?>
              <input type="hidden" name="items[<?php echo $idx; ?>][product_id]" value="<?php echo intval($ci['product_id']); ?>">
              <input type="hidden" name="items[<?php echo $idx; ?>][quantity]" value="<?php echo intval($ci['quantity']); ?>">
              <input type="hidden" name="items[<?php echo $idx; ?>][duration_value]" value="<?php echo intval($ci['duration_value']); ?>">
              <input type="hidden" name="items[<?php echo $idx; ?>][duration_type]" value="<?php echo htmlspecialchars($ci['duration_type']); ?>">
            <?php endforeach; ?>
          <?php endif; ?>

          <div class="d-grid gap-2">
            <button type="button" id="placeOrderBtn" onclick="validateAndPlaceOrder()" class="btn btn-success btn-lg">Place Order</button>
          </div>
        </form>

      </div>
    </div>
  </div>
</div>

<!-- ✅ Success Modal with Order Details -->
<div class="modal fade" id="orderSuccessModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center p-4">
      <div class="modal-body">
        <div class="mb-3">
          <i class="bi bi-check-circle-fill text-success" style="font-size:60px;"></i>
        </div>
        <h4 class="fw-bold">Order Placed Successfully!</h4>
        <?php if ($order_success_data): ?>
        <p class="text-muted mt-2">Order ID: #<?php echo $order_success_data['order_id']; ?></p>
        <p class="text-muted">Total Amount: ₹<?php echo number_format($order_success_data['total'], 2); ?></p>
        <p class="text-muted">Payment Method: <?php echo strtoupper($order_success_data['payment_method']); ?></p>
        <?php endif; ?>
        <p class="text-muted">Thank you for your order. We will process it shortly.</p>
      </div>
      <div class="modal-footer justify-content-center border-0">
        <button type="button" class="btn btn-success px-5" id="closeSuccessModalBtn">OK</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="rentalAgreementModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title">📜 Rental Agreement</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6>1. Security Deposit</h6>
                <p>50% of the total rental amount is collected as a refundable security deposit. This deposit protects against product damage and ensures timely payment.</p>
                
                <h6>2. Damage Policy</h6>
                <p>The user is fully responsible for any damage to the rented product during the rental period. Damage cost will be assessed by our team and deducted from the security deposit. The remaining deposit (if any) will be refunded within 7 working days.</p>
                
                <h6>3. Late Payment Terms</h6>
                <p>If the rental amount is not paid by the due date, an interest of 2% per day will be charged on the outstanding amount. This interest will be deducted from the security deposit.</p>
                
                <h6>4. Refund Policy</h6>
                <p>- If no damages: Full security deposit refunded within 7 working days<br>
                - If damages: Remaining deposit after damage deduction refunded<br>
                - If non-payment: Deposit adjusted against unpaid amount + interest, any remaining refunded</p>
                
                <h6>5. Rental Extension Terms</h6>
                <p>
                    <strong>5.1 Extension Request:</strong> User may request to extend the rental period by submitting an extension request form.<br>
                    <strong>5.2 Extension Charges:</strong> The user will be charged the full rental amount for the extended period plus an additional 50% security deposit on the extended amount.<br>
                    <strong>5.3 Approval Process:</strong> All extension requests are subject to approval based on product availability.<br>
                    <strong>5.4 Late Return:</strong> If the product is not returned by the end of the rental period (including any approved extensions), an interest of 5% per day will be charged on the rental amount.
                </p>
                
                <h6>6. Agreement</h6>
                <p>By accepting this agreement, the user acknowledges and accepts all terms and conditions stated above.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
               
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const CORRECT_CODE = "12345";
const paymentSelect = document.getElementById('paymentMethodSelect');
const upiSection    = document.getElementById('upiSection');
const cardSection   = document.getElementById('cardSection');
const codSection    = document.getElementById('codSection');

paymentSelect.addEventListener('change', function () {
    upiSection.classList.add('d-none');
    cardSection.classList.add('d-none');
    codSection.classList.add('d-none');
    document.getElementById('paymentMessage').innerHTML = '';
    if (this.value === 'upi')  upiSection.classList.remove('d-none');
    if (this.value === 'card') cardSection.classList.remove('d-none');
    if (this.value === 'cod')  codSection.classList.remove('d-none');
});

function validateAndPlaceOrder() {
    const method  = paymentSelect.value;
    const msgBox  = document.getElementById('paymentMessage');
    msgBox.innerHTML = '';

    // Check terms agreement
    if (!document.getElementById('agreeTerms').checked) {
        msgBox.innerHTML = `<div class="alert alert-danger py-2">
            <i class="bi bi-x-circle-fill me-2"></i> Please agree to the Rental Agreement.</div>`;
        return false;
    }

    // No payment method selected
    if (!method) {
        msgBox.innerHTML = `<div class="alert alert-danger py-2">
            <i class="bi bi-x-circle-fill me-2"></i> Please select a payment method.</div>`;
        return false;
    }

    // COD — no code needed
    if (method === 'cod') {
        document.getElementById('checkoutForm').submit();
        return true;
    }

    // UPI or Card — check code
    const inputId = method === 'upi' ? 'upiInput' : 'cardInput';
    const value   = document.getElementById(inputId)?.value.trim();

    if (!value) {
        msgBox.innerHTML = `<div class="alert alert-danger py-2">
            <i class="bi bi-x-circle-fill me-2"></i> Please enter your payment code.</div>`;
        return false;
    }

    if (value === CORRECT_CODE) {
        document.getElementById('checkoutForm').submit();
        return true;
    } else {
        msgBox.innerHTML = `<div class="alert alert-danger py-2">
            <i class="bi bi-x-circle-fill me-2"></i> Invalid code. Please enter the correct payment code.</div>`;
        return false;
    }
}

// Show success modal if order was placed
<?php if ($order_success_data): ?>
    document.addEventListener('DOMContentLoaded', function() {
        var successModal = new bootstrap.Modal(document.getElementById('orderSuccessModal'));
        successModal.show();
    });
<?php endif; ?>

// Close modal and refresh page to clear cart
document.getElementById('closeSuccessModalBtn')?.addEventListener('click', function() {
    window.location.href = 'index.php';
});

// Get elements
const agreeCheckbox = document.getElementById('agreeTerms');
const agreeModalBtn = document.getElementById('agreeFromModal');
const placeOrderBtn = document.getElementById('placeOrderBtn');

// Disable place order button initially
if (placeOrderBtn) {
    placeOrderBtn.disabled = true;
}

// When checkbox is manually checked/unchecked
if (agreeCheckbox) {
    agreeCheckbox.addEventListener('change', function() {
        if (placeOrderBtn) {
            placeOrderBtn.disabled = !this.checked;
        }
    });
}

// When "I Agree" button in modal is clicked
if (agreeModalBtn) {
    agreeModalBtn.addEventListener('click', function() {
        if (agreeCheckbox) {
            agreeCheckbox.checked = true;
            if (placeOrderBtn) {
                placeOrderBtn.disabled = false;
            }
        }
        setTimeout(() => {
            document.body.classList.remove('modal-open');
            document.body.style.overflow = 'auto';
            document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
        }, 200);
    });
}
</script>

</body>
</html>
<style>
body {
    background: linear-gradient(135deg, rgb(205,225,238), #d3e2ea);
}
</style>

<?php
include "footer.php";
mysqli_close($conn);
?>