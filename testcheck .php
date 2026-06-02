<?php
session_start();

$total_rental  = 0;
$total_deposit = 0;
if (!empty($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $total_rental  += $item['rental_amount'] ?? 0;
        $total_deposit += $item['deposit_amount'] ?? 0;
    }
}

$DB_HOST = "127.0.0.1";
$DB_NAME = "rental_app";
$DB_USER = "root";
$DB_PASS = "";

$conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if (!$conn) die("DB Connection failed: " . mysqli_connect_error());

require "db.php";
include "header.php";

// ── Helpers ──────────────────────────────────────────────
function conv_to_days($value, $type) {
    $value = intval($value);
    if ($value <= 0) return 0;
    switch ($type) {
        case 'days':   return $value;
        case 'months': return $value * 30;
        case 'years':  return $value * 365;
        default:       return $value;
    }
}

function get_coupon_discount($code, $subtotal) {
    $code = trim(strtoupper($code));
    if ($code === '') return ['type'=>'none','amount'=>0,'label'=>''];
    if ($code === 'WELCOME10') return ['type'=>'percent','amount'=>10,'label'=>'WELCOME10 (10% off)'];
    if ($code === 'FLAT500')   return ['type'=>'flat',   'amount'=>500,'label'=>'FLAT500 (₹500 off)'];
    return ['type'=>'none','amount'=>0,'label'=>'Invalid coupon'];
}

// ── User ─────────────────────────────────────────────────
$user = null;
if (isset($_SESSION['user_id'])) {
    $uid = intval($_SESSION['user_id']);
    $uq  = mysqli_query($conn, "SELECT name, phone, address FROM users WHERE id = $uid");
    $user = mysqli_fetch_assoc($uq);
}

// ── Build cart_items ──────────────────────────────────────
$session_cart = $_SESSION['cart'] ?? [];
$cart_items   = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_type']) && $_POST['action_type'] === 'rent' && isset($_POST['product_id'])) {
    $cart_items[] = [
        'product_id'    => intval($_POST['product_id']),
        'quantity'      => intval($_POST['quantity']),
        'duration'      => intval($_POST['duration_value']),
        'duration_type' => $_POST['duration_type'] ?? 'days',
    ];
    $_SESSION['last_checkout_items'] = $cart_items;
} elseif (!empty($session_cart)) {
    $cart_items = $session_cart;
} elseif (isset($_SESSION['last_checkout_items'])) {
    $cart_items = $_SESSION['last_checkout_items'];
}

// ── Shared state ──────────────────────────────────────────
$applied_coupon_code = '';
$coupon_info         = ['type'=>'none','amount'=>0,'label'=>''];
$message             = '';

// ── Helper: compute display totals ────────────────────────
function compute_display_totals($cart_items, $conn, $applied_coupon_code) {
    $items    = [];
    $subtotal = 0.0;

    foreach ($cart_items as $ci) {
        $pid   = intval($ci['product_id']);
        $qty   = max(1, intval($ci['quantity']));
        $dval  = max(1, intval($ci['duration'] ?? $ci['duration_value'] ?? 1));
        $dtype = $ci['duration_type'] ?? 'days';

        $rs = mysqli_query($conn, "SELECT id, name, daily_rate, stock, image_url FROM products WHERE id = $pid LIMIT 1");
        if (!$rs || mysqli_num_rows($rs) == 0) continue;
        $prod = mysqli_fetch_assoc($rs);

        $days       = conv_to_days($dval, $dtype);
        $line_total = floatval($prod['daily_rate']) * $qty * $days;

        $items[] = [
            'product_id'     => $pid,
            'name'           => $prod['name'],
            'daily_rate'     => floatval($prod['daily_rate']),
            'quantity'       => $qty,
            'duration_value' => $dval,
            'duration_type'  => $dtype,
            'duration_days'  => $days,
            'line_total'     => $line_total,
            'stock'          => $prod['stock'],
            'image_url'      => $prod['image_url'],
        ];
        $subtotal += $line_total;
    }

    $dur_disc_pct = 0.0;
    foreach ($items as $it) {
        if ($it['duration_days'] > 90) { $dur_disc_pct = 0.10; break; }
    }
    $dur_disc_amt = $subtotal * $dur_disc_pct;

    $coupon_info = get_coupon_discount($applied_coupon_code, $subtotal - $dur_disc_amt);
    $coupon_amt  = 0.0;
    if ($coupon_info['type'] === 'percent') {
        $coupon_amt = ($coupon_info['amount'] / 100.0) * ($subtotal - $dur_disc_amt);
    } elseif ($coupon_info['type'] === 'flat') {
        $coupon_amt = min($coupon_info['amount'], max(0, $subtotal - $dur_disc_amt));
    }

    $grand_total = max(0, $subtotal - $dur_disc_amt - $coupon_amt);

    return [
        'items'        => $items,
        'subtotal'     => $subtotal,
        'dur_disc_pct' => $dur_disc_pct,
        'dur_disc_amt' => $dur_disc_amt,
        'coupon_info'  => $coupon_info,
        'coupon_amt'   => $coupon_amt,
        'grand_total'  => $grand_total,
    ];
}

// ── APPLY COUPON ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_coupon'])) {
    $applied_coupon_code = trim($_POST['coupon_code'] ?? '');
    if (empty($cart_items) && !empty($_SESSION['cart'])) {
        $cart_items = $_SESSION['cart'];
    }
}

// ── PLACE ORDER ───────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {

    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php?redirect=checkout.php");
        exit;
    }

    $applied_coupon_code = trim($_POST['coupon_code'] ?? '');
    $payment_method      = $_POST['payment_method'] ?? 'cod';

    if (empty($cart_items) && !empty($_SESSION['cart']))               $cart_items = $_SESSION['cart'];
    if (empty($cart_items) && isset($_SESSION['last_checkout_items'])) $cart_items = $_SESSION['last_checkout_items'];

    $d = compute_display_totals($cart_items, $conn, $applied_coupon_code);

    $errors = [];
    foreach ($d['items'] as $it) {
        if ($it['duration_days'] <= 0) $errors[] = "Invalid duration for " . htmlspecialchars($it['name']);
        $rs   = mysqli_query($conn, "SELECT stock FROM products WHERE id={$it['product_id']} LIMIT 1");
        $live = mysqli_fetch_assoc($rs);
        if ($it['quantity'] > intval($live['stock'])) {
            $errors[] = "Only {$live['stock']} units available for " . htmlspecialchars($it['name']);
        }
    }

    if (!empty($errors)) {
        $message = implode("<br>", $errors);
    } else {
        $grand_total    = $d['grand_total'];
        $deposit_amount = $total_deposit;
        $user_id        = intval($_SESSION['user_id']);

        $can_insert = false;
        $res = mysqli_query($conn, "SHOW TABLES LIKE 'orders'");
        if ($res && mysqli_num_rows($res) > 0) $can_insert = true;

        if ($can_insert) {
            mysqli_begin_transaction($conn);
            try {
                $stmt = mysqli_prepare($conn, "
                    INSERT INTO orders
                    (user_id, subtotal, duration_discount, coupon_code, coupon_amount, tax, grand_total, total_amount, payment_method, deposit_amount, agreed_to_terms)
                    VALUES (?,?,?,?,?,?,?,?,?,?,1)
                ");
                $tax = 0.0;
                mysqli_stmt_bind_param($stmt, "iddsddddsd",
                    $user_id,
                    $d['subtotal'],
                    $d['dur_disc_amt'],
                    $applied_coupon_code,
                    $d['coupon_amt'],
                    $tax,
                    $grand_total,
                    $grand_total,
                    $payment_method,
                    $deposit_amount
                );
                mysqli_stmt_execute($stmt);
                $order_id = mysqli_insert_id($conn);

                foreach ($_SESSION['cart'] as $item) {
                    $pid        = intval($item['product_id']);
                    $price      = floatval($item['price'] ?? $item['daily_rate'] ?? 0);
                    $qty        = intval($item['quantity']);
                    $duration   = intval($item['duration'] ?? $item['duration_value'] ?? 1);
                    $line_total = floatval($item['line_total'] ?? 0);
                    mysqli_query($conn,
                        "INSERT INTO order_items (order_id, product_id, price, quantity, duration, line_total)
                         VALUES ('$order_id','$pid','$price','$qty','$duration','$line_total')"
                    );
                }

                mysqli_commit($conn);

                // ✅ Clear cart, store last order, redirect
                $_SESSION['last_order'] = [
                    'order_id'       => $order_id,
                    'total'          => $grand_total,
                    'payment_method' => $payment_method
                ];
                unset($_SESSION['cart']);
                unset($_SESSION['last_checkout_items']);
                header("Location: order_success.php");
                exit;

            } catch (Exception $e) {
                mysqli_rollback($conn);
                $message = "Order failed: " . $e->getMessage();
            }

        } else {
            // Simulate — still clear cart and redirect
            $_SESSION['last_order'] = [
                'order_id'       => 'SIM-' . time(),
                'total'          => $d['grand_total'],
                'payment_method' => $payment_method
            ];
            unset($_SESSION['cart']);
            unset($_SESSION['last_checkout_items']);
            header("Location: order_success.php");
            exit;
        }
    }
}

// ── Compute display totals for rendering ─────────────────
$d                                = compute_display_totals($cart_items, $conn, $applied_coupon_code);
$display_items                    = $d['items'];
$display_subtotal                 = $d['subtotal'];
$display_duration_discount        = $d['dur_disc_pct'];
$display_duration_discount_amount = $d['dur_disc_amt'];
$coupon_info                      = $d['coupon_info'];
$display_coupon_amount            = $d['coupon_amt'];
$display_grand_total              = $d['grand_total'];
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

    <!-- LEFT: Delivery Address -->
    <aside class="col-md-2 mb-4">
      <hr>
      <div class="card p-3 mb-3">
        <h5>Delivery Address</h5>
        <p><strong>Name:</strong> <?= htmlspecialchars($user['name'] ?? '') ?></p>
        <p><strong>Phone:</strong> <?= htmlspecialchars($user['phone'] ?? 'Not added') ?></p>
        <p><strong>Address:</strong><br><?= nl2br(htmlspecialchars($user['address'] ?? 'Not added')) ?></p>
        <a href="edit_profile.php" class="btn btn-sm btn-outline-primary">Change Address</a>
      </div>
    </aside>

    <!-- MIDDLE: Cart Items -->
    <div class="col-md-6">
      <h4>Cart / Items</h4>
      <?php if (empty($display_items)): ?>
        <div class="alert alert-info">No items in cart.</div>
      <?php else: ?>
        <?php foreach ($display_items as $it): ?>
          <div class="card mb-3">
            <div class="row g-0">
              <div class="col-md-3">
                <img src="<?= !empty($it['image_url']) ? htmlspecialchars($it['image_url']) : 'assets/placeholder.png' ?>"
                     class="img-fluid rounded-start" alt="<?= htmlspecialchars($it['name']) ?>">
              </div>
              <div class="col-md-9">
                <div class="card-body">
                  <h5 class="card-title"><?= htmlspecialchars($it['name']) ?></h5>
                  <p class="mb-1">Rate: ₹<?= number_format($it['daily_rate'],2) ?> / day</p>
                  <p class="mb-1">Quantity: <?= intval($it['quantity']) ?> (Stock: <?= intval($it['stock']) ?>)</p>
                  <p class="mb-1">Duration: <?= intval($it['duration_value']) ?> <?= htmlspecialchars($it['duration_type']) ?> (<?= intval($it['duration_days']) ?> days)</p>
                  <p class="fw-bold">Line total: ₹<?= number_format($it['line_total'],2) ?></p>
                </div>
                <a href="remove_from_cart.php?id=<?= intval($it['product_id']) ?>"
                   class="btn btn-sm btn-outline-danger shadow position-absolute top-50 end-0 me-4 translate-middle-y">
                  Remove
                </a>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>

      <?php if (!empty($message)): ?>
        <div class="alert alert-danger"><?= $message ?></div>
      <?php endif; ?>
    </div>

    <!-- RIGHT: Payment Summary -->
    <div class="col-md-4">
      <div class="card p-3">
        <h5>Payment Summary</h5>

        <p>Subtotal: <strong>₹<?= number_format($display_subtotal,2) ?></strong></p>

        <?php if ($display_duration_discount > 0): ?>
          <p class="text-success">
            Duration Discount (<?= $display_duration_discount*100 ?>%):
            <strong>-₹<?= number_format($display_duration_discount_amount,2) ?></strong>
          </p>
        <?php else: ?>
          <p>Duration Discount: <strong>0%</strong></p>
        <?php endif; ?>

        <?php if (!empty($applied_coupon_code) && $coupon_info['type'] !== 'none'): ?>
          <p class="text-success">
            Coupon (<?= htmlspecialchars($coupon_info['label']) ?>):
            <strong>-₹<?= number_format($display_coupon_amount,2) ?></strong>
          </p>
        <?php else: ?>
          <p>Coupon: <strong>—</strong></p>
        <?php endif; ?>

        <p><strong>Rental Amount:</strong>
          ₹<?= number_format($display_subtotal - $display_duration_discount_amount - $display_coupon_amount, 2) ?>
        </p>
        <p class="text-warning">
          <strong>Security Deposit (50%):</strong>
          ₹<?= number_format($display_subtotal * 0.5, 2) ?>
        </p>
        <hr>
        <h4>Total Payable:
          ₹<?= number_format($display_grand_total + ($display_subtotal * 0.5), 2) ?>
        </h4>

        <form method="post" id="checkoutForm" class="mt-3">

          <!-- Coupon -->
          <div class="mb-2">
            <label class="form-label">Coupon Code</label>
            <div class="input-group">
              <input type="text" name="coupon_code" id="couponInput" class="form-control"
                     placeholder="Enter coupon code"
                     value="<?= htmlspecialchars($applied_coupon_code) ?>">
              <button type="submit" name="apply_coupon" class="btn btn-outline-primary">Apply</button>
            </div>

            <?php if (!empty($applied_coupon_code) && $coupon_info['type'] !== 'none'): ?>
              <div class="alert alert-success py-2 mt-2">
                ✅ <strong><?= htmlspecialchars($coupon_info['label']) ?></strong> applied!
                You saved ₹<?= number_format($display_coupon_amount,2) ?>
              </div>
            <?php elseif (!empty($applied_coupon_code) && $coupon_info['type'] === 'none'): ?>
              <div class="alert alert-danger py-2 mt-2">
                ❌ Invalid coupon. Try <strong>WELCOME10</strong> or <strong>FLAT500</strong>
              </div>
            <?php endif; ?>
          </div>

          <hr>

          <!-- Terms -->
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

          <!-- Payment Method -->
          <div class="mb-2">
            <label class="form-label">Payment Method</label>
            <select name="payment_method" id="paymentMethodSelect" class="form-select" required>
              <option value="">-- Select Payment Method --</option>
              <option value="upi">UPI</option>
              <option value="card">Card</option>
              <option value="cod">Cash on Delivery</option>
            </select>
          </div>

          <!-- UPI -->
          <div id="upiSection" class="payment-section d-none mb-3">
            <label class="form-label">Enter UPI ID</label>
            <input type="text" id="upiInput" class="form-control" placeholder="Enter UPI ID (e.g. name@upi)">
          </div>

          <!-- Card -->
          <div id="cardSection" class="payment-section d-none mb-3">
            <label class="form-label">Enter Card Number</label>
            <input type="text" id="cardInput" class="form-control" placeholder="Enter Card Number" maxlength="16">
          </div>

          <!-- COD -->
          <div id="codSection" class="payment-section d-none mb-3">
            <div class="alert alert-info mb-0">
              <i class="bi bi-cash-coin me-2"></i> You selected <strong>Cash on Delivery</strong>.
              Please keep the exact amount ready at delivery.
            </div>
          </div>

          <!-- Error/Message Box -->
          <div id="paymentMessage" class="mt-2 mb-2"></div>

          <!-- Hidden fields -->
          <input type="hidden" name="place_order" value="1">

          <?php if (!empty($_SESSION['last_checkout_items'])): ?>
            <?php foreach ($_SESSION['last_checkout_items'] as $idx => $ci): ?>
              <input type="hidden" name="items[<?= $idx ?>][product_id]"     value="<?= intval($ci['product_id']) ?>">
              <input type="hidden" name="items[<?= $idx ?>][quantity]"       value="<?= intval($ci['quantity']) ?>">
              <input type="hidden" name="items[<?= $idx ?>][duration_value]" value="<?= intval($ci['duration_value'] ?? $ci['duration'] ?? 1) ?>">
              <input type="hidden" name="items[<?= $idx ?>][duration_type]"  value="<?= htmlspecialchars($ci['duration_type']) ?>">
            <?php endforeach; ?>
          <?php endif; ?>

          <!-- Place Order Button (JS validates first, popup shows, OK submits form) -->
          <button type="button" class="btn btn-success w-100" onclick="validateAndPlaceOrder()">
            Place Order
          </button>

        </form>
      </div>
    </div>

  </div>
</div>

<!-- ✅ Success Modal — OK button submits the form to PHP -->
<div class="modal fade" id="successModal" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content text-center p-4">
      <div class="modal-body">
        <div class="mb-3">
          <i class="bi bi-check-circle-fill text-success" style="font-size:60px;"></i>
        </div>
        <h4 class="fw-bold">Order Placed Successfully!</h4>
        <p class="text-muted">Thank you for your order. We will process it shortly.</p>
      </div>
      <div class="modal-footer justify-content-center border-0">
        <button type="button" class="btn btn-success px-5" id="confirmOrderBtn">OK</button>
      </div>
    </div>
  </div>
</div>

<!-- Rental Agreement Modal -->
<div class="modal fade" id="rentalAgreementModal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-warning">
        <h5 class="modal-title">📜 Rental Agreement</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <h6>1. Security Deposit</h6>
        <p>50% of the total rental amount is collected as a refundable security deposit.</p>
        <h6>2. Damage Policy</h6>
        <p>The user is fully responsible for any damage during the rental period. Damage cost will be deducted from the deposit. Remaining deposit refunded within 7 working days.</p>
        <h6>3. Late Payment Terms</h6>
        <p>Interest of 2% per day will be charged on outstanding amounts after the due date.</p>
        <h6>4. Refund Policy</h6>
        <p>No damages: Full deposit refunded within 7 days.<br>
           With damages: Remaining deposit after deduction refunded.<br>
           Non-payment: Deposit adjusted against unpaid amount + interest.</p>
        <h6>5. Rental Extension Terms</h6>
        <p><strong>5.1</strong> Extension requests subject to availability.<br>
           <strong>5.2</strong> Full rental + 50% extra deposit charged for extension period.<br>
           <strong>5.3</strong> Late return: 5% per day interest on rental amount.</p>
        <h6>6. Agreement</h6>
        <p>By accepting, the user acknowledges all terms above.</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        <button type="button" class="btn btn-warning" id="agreeFromModal" data-bs-dismiss="modal">I Agree</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
const CORRECT_CODE  = "12345";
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
    const method = paymentSelect.value;
    const msgBox = document.getElementById('paymentMessage');
    msgBox.innerHTML = '';

    // 1. Terms check
    if (!document.getElementById('agreeTerms').checked) {
        msgBox.innerHTML = `<div class="alert alert-danger py-2">
            <i class="bi bi-x-circle-fill me-2"></i> Please agree to the Rental Agreement.</div>`;
        return false;
    }

    // 2. Payment method check
    if (!method) {
        msgBox.innerHTML = `<div class="alert alert-danger py-2">
            <i class="bi bi-x-circle-fill me-2"></i> Please select a payment method.</div>`;
        return false;
    }

    // 3. COD — valid, show popup
    if (method === 'cod') {
        new bootstrap.Modal(document.getElementById('successModal')).show();
        return true;
    }

    // 4. UPI / Card — check code
    const inputId = method === 'upi' ? 'upiInput' : 'cardInput';
    const value   = document.getElementById(inputId)?.value.trim();

    if (!value) {
        msgBox.innerHTML = `<div class="alert alert-danger py-2">
            <i class="bi bi-x-circle-fill me-2"></i> Please enter your payment code.</div>`;
        return false;
    }

    if (value === CORRECT_CODE) {
        new bootstrap.Modal(document.getElementById('successModal')).show();
        return true;
    } else {
        msgBox.innerHTML = `<div class="alert alert-danger py-2">
            <i class="bi bi-x-circle-fill me-2"></i> Invalid code. Please enter the correct payment code.</div>`;
        return false;
    }
}

// ✅ KEY FIX: OK button submits the form to PHP
// PHP then clears $_SESSION['cart'] and redirects to order_success.php
document.getElementById('confirmOrderBtn').addEventListener('click', function () {
    document.getElementById('checkoutForm').submit();
});

// Agree from modal → check the checkbox
const agreeFromModal = document.getElementById('agreeFromModal');
if (agreeFromModal) {
    agreeFromModal.addEventListener('click', function () {
        document.getElementById('agreeTerms').checked = true;
        setTimeout(() => {
            document.body.classList.remove('modal-open');
            document.body.style.overflow = 'auto';
            document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
        }, 200);
    });
}
</script>

<style>
body { background: linear-gradient(135deg, rgb(205,225,238), #d3e2ea); }
</style>

<?php
include "footer.php";
mysqli_close($conn);
?>