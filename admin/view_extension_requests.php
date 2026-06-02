<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

require_once "../db.php";
include "header.php";
include "sidebar.php";

// Handle status update if form submitted
if (isset($_POST['update_status'])) {
    $request_id = (int)$_POST['request_id'];
    $status = isset($_POST['status_value']) ? $_POST['status_value'] : $_POST['status'];
    $admin_notes = isset($_POST['admin_notes']) ? mysqli_real_escape_string($conn, $_POST['admin_notes']) : '';
    
    if ($status == 'approved') {
        // Get request details
        $req_sql = "SELECT * FROM extension_requests WHERE id = $request_id";
        $req_result = mysqli_query($conn, $req_sql);
        $request = mysqli_fetch_assoc($req_result);
        
        if ($request) {
            // Update order with extended date
            $update_sql = "UPDATE orders SET 
                           extended_until = DATE_ADD(IFNULL(extended_until, NOW()), INTERVAL {$request['requested_days']} DAY),
                           total_extension_requests = total_extension_requests + 1
                           WHERE id = {$request['order_id']}";
            mysqli_query($conn, $update_sql);
            
            // Add extension items to order_items
            $order_items = mysqli_query($conn, "SELECT * FROM order_items WHERE order_id = {$request['order_id']} AND is_extension = 0");
            while ($item = mysqli_fetch_assoc($order_items)) {
                $extended_total = $item['price'] * $item['quantity'] * $request['requested_days'];
                mysqli_query($conn, "INSERT INTO order_items 
                                     (order_id, product_id, price, quantity, duration, line_total, is_extension) 
                                     VALUES ({$request['order_id']}, {$item['product_id']}, {$item['price']}, 
                                             {$item['quantity']}, {$request['requested_days']}, $extended_total, 1)");
            }
            
            $_SESSION['message'] = "Extension request #$request_id approved successfully!";
        }
    } else {
        $_SESSION['message'] = "Extension request #$request_id rejected.";
    }
    
    // Update request status
    $update_sql = "UPDATE extension_requests 
                   SET status = '$status', admin_notes = '$admin_notes', updated_at = NOW() 
                   WHERE id = $request_id";
    mysqli_query($conn, $update_sql);
    
    header("Location: view_extension_requests.php");
    exit;
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn, "DELETE FROM extension_requests WHERE id = $id");
    $_SESSION['message'] = "Extension request deleted.";
    header("Location: view_extension_requests.php");
    exit;
}

// Fetch all extension requests
$requests = mysqli_query($conn, "SELECT er.*, u.name as user_name, u.email, o.total_amount 
                                 FROM extension_requests er 
                                 JOIN users u ON u.id = er.user_id 
                                 JOIN orders o ON o.id = er.order_id 
                                 ORDER BY er.created_at DESC");

$message = isset($_SESSION['message']) ? $_SESSION['message'] : '';
unset($_SESSION['message']);
?>

<div style="margin-left: 250px; padding: 20px;">
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="mb-0">Extension Requests</h3>
    </div>
    
    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <div class="card shadow">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-striped mb-0">
                    <thead class="table-dark">
                       
                            <th>ID</th>
                            <th>User</th>
                            <th>Order ID</th>
                            <th>Requested Duration</th>
                            <th>Extended Amount</th>
                            <th>Additional Deposit</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($requests) == 0): ?>

                                <td colspan="9" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox" style="font-size: 48px;"></i><br>
                                    No extension requests found.

                            </thead>
                        <?php else: ?>
                            <?php while ($req = mysqli_fetch_assoc($requests)): ?>
                                <form method="post" style="display: inline;">

                                    <td class="align-middle">#<?= $req['id'] ?>
                                    <td class="align-middle">
                                        <strong><?= htmlspecialchars($req['user_name']) ?></strong><br>
                                        <small class="text-muted"><?= $req['email'] ?></small>

                                    <td class="align-middle">#<?= $req['order_id'] ?>
                                    <td class="align-middle">
                                        <?= $req['requested_duration'] ?> <?= $req['requested_duration_type'] ?>
                                        <br><small class="text-muted">(<?= $req['requested_days'] ?> days)</small>

                                    <td class="align-middle text-primary">₹<?= number_format($req['extended_amount'], 2) ?>
                                    <td class="align-middle text-warning">₹<?= number_format($req['additional_deposit'], 2) ?>
                                    <td class="align-middle"><?= htmlspecialchars($req['reason']) ?>
                                    <td class="align-middle">
                                        <span class="badge bg-<?= 
                                            $req['status'] == 'approved' ? 'success' : 
                                            ($req['status'] == 'rejected' ? 'danger' : 'warning');
                                        ?>">
                                            <?= ucfirst($req['status']) ?>
                                        </span>
                                 
                                    <td class="align-middle">
                                        <?php if ($req['status'] == 'pending'): ?>
                                            <input type="hidden" name="request_id" value="<?= $req['id'] ?>">
                                            <input type="hidden" name="status" value="update">
                                            <input type="hidden" name="status_value" id="status_value_<?= $req['id'] ?>">
                                            <button type="button" class="btn btn-sm btn-success mb-1" onclick="submitStatus(<?= $req['id'] ?>, 'approved')">
                                                <i class="bi bi-check-lg"></i> Approve
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger mb-1" onclick="submitStatus(<?= $req['id'] ?>, 'rejected')">
                                                <i class="bi bi-x-lg"></i> Reject
                                            </button>
                                            <div id="notes_div_<?= $req['id'] ?>" style="display:none; margin-top:5px;">
                                                <textarea name="admin_notes" class="form-control form-control-sm" rows="2" placeholder="Enter notes..."></textarea>
                                                <button type="submit" name="update_status" class="btn btn-sm btn-primary mt-1">Confirm</button>
                                            </div>
                                        <?php endif; ?>
                                        <a href="?delete=<?= $req['id'] ?>" class="btn btn-sm btn-secondary" 
                                           onclick="return confirm('Are you sure you want to delete this request?')">
                                            <i class="bi bi-trash"></i> Delete
                                        </a>
                                    </td>
                                </tr>
                                </form>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function submitStatus(id, status) {
    var notesDiv = document.getElementById('notes_div_' + id);
    var statusInput = document.getElementById('status_value_' + id);
    
    if (notesDiv.style.display === 'none') {
        // First click - show notes input
        notesDiv.style.display = 'block';
        statusInput.value = status;
    } else {
        // Second click - submit the form
        var form = notesDiv.closest('form');
        if (form) {
            form.submit();
        }
    }
}
</script>

<?php include "footer.php"; ?>