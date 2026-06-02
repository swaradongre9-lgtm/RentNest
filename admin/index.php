<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

require_once "../db.php";
include "header.php";
include "sidebar.php";
/* ===================== COUNTS ===================== */

$totalOrders = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders")
)['total'] ?? 0;

$completedOrders = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE order_status='completed'")
)['total'] ?? 0;

$pendingOrders = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM orders WHERE order_status='pending'")
)['total'] ?? 0;

$totalRevenue = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT SUM(total_amount) AS total FROM orders WHERE order_status='completed'")
)['total'] ?? 0;

$totalProducts = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM products"));
$totalUsers    = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM users"));

/* ===================== GET DATE FILTERS ===================== */

// Get date range from URL or set defaults
$daily_start = isset($_GET['daily_start']) ? $_GET['daily_start'] : date('Y-m-d', strtotime('-7 days'));
$daily_end = isset($_GET['daily_end']) ? $_GET['daily_end'] : date('Y-m-d');
$monthly_start = isset($_GET['monthly_start']) ? $_GET['monthly_start'] : date('Y-m-d', strtotime('-6 months'));
$monthly_end = isset($_GET['monthly_end']) ? $_GET['monthly_end'] : date('Y-m-d');

/* ===================== REVENUE DATA FOR GRAPHS ===================== */

// Fetch daily revenue based on selected date range
$revenue_labels = [];
$revenue_data = [];

// Calculate number of days in range
$start_date = new DateTime($daily_start);
$end_date = new DateTime($daily_end);
$interval = $start_date->diff($end_date);
$days_count = $interval->days + 1;

$sql_daily = "
    SELECT 
        DATE(created_at) as date,
        SUM(total_amount) as daily_revenue
    FROM orders
    WHERE order_status = 'completed' 
        AND DATE(created_at) BETWEEN '$daily_start' AND '$daily_end'
    GROUP BY DATE(created_at)
    ORDER BY date ASC
";
$daily_result = mysqli_query($conn, $sql_daily);

$daily_revenue = [];
while ($row = mysqli_fetch_assoc($daily_result)) {
    $daily_revenue[$row['date']] = $row['daily_revenue'];
}

// Fill in all dates in range
for ($i = 0; $i < $days_count; $i++) {
    $date = date('Y-m-d', strtotime("$daily_start + $i days"));
    $revenue_labels[] = date('d M', strtotime($date));
    $revenue_data[] = isset($daily_revenue[$date]) ? (float)$daily_revenue[$date] : 0;
}

// Fetch monthly revenue based on selected date range
$monthly_labels = [];
$monthly_data = [];
$monthly_colors = [];

$sql_monthly = "
    SELECT 
        DATE_FORMAT(created_at, '%Y-%m') as month,
        SUM(total_amount) as monthly_revenue
    FROM orders
    WHERE order_status = 'completed' 
        AND DATE(created_at) BETWEEN '$monthly_start' AND '$monthly_end'
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month ASC
";
$monthly_result = mysqli_query($conn, $sql_monthly);

$monthly_revenue = [];
while ($row = mysqli_fetch_assoc($monthly_result)) {
    $monthly_revenue[$row['month']] = $row['monthly_revenue'];
}

// Get all months in range
$start_month = new DateTime($monthly_start);
$end_month = new DateTime($monthly_end);
$month_interval = $start_month->diff($end_month);
$month_count = ($month_interval->y * 12) + $month_interval->m + 1;

$pie_colors = [
    '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF', '#FF9F40',
    '#E7E9ED', '#8E5EA2', '#3C9697', '#F4B942', '#6A4E9B', '#D9534F'
];

for ($i = 0; $i < $month_count; $i++) {
    $month = date('Y-m', strtotime("$monthly_start + $i months"));
    $month_name = date('M Y', strtotime($month));
    $revenue = isset($monthly_revenue[$month]) ? (float)$monthly_revenue[$month] : 0;
    
    // Only include months with revenue > 0 for pie chart
    if ($revenue > 0) {
        $monthly_labels[] = $month_name;
        $monthly_data[] = $revenue;
        $monthly_colors[] = $pie_colors[count($monthly_colors) % count($pie_colors)];
    }
}

// If no data, show placeholder
if (empty($monthly_data)) {
    $monthly_labels = ['No Data'];
    $monthly_data = [1];
    $monthly_colors = ['#CCCCCC'];
}

/* ===================== LIST DATA ===================== */

$ordersCompleted = mysqli_query($conn, "SELECT o.*, u.name AS user_name FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE order_status='completed' ORDER BY created_at DESC");
$ordersPending   = mysqli_query($conn, "SELECT o.*, u.name AS user_name FROM orders o LEFT JOIN users u ON u.id = o.user_id WHERE order_status='pending' ORDER BY created_at DESC");
$ordersAll       = mysqli_query($conn, "SELECT o.*, u.name AS user_name FROM orders o LEFT JOIN users u ON u.id = o.user_id ORDER BY created_at DESC");
$usersList       = mysqli_query($conn, "SELECT * FROM users ORDER BY id DESC");
?>

<!-- Add Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<!-- Main content with margin to avoid sidebar -->
<div style="margin-left: 280px; padding: 20px;">
    <h3 class="mb-4">📊 Dashboard</h3>

    <!-- Dashboard Cards -->
    <div class="row g-3">
        <div class="col-md-3">
            <div class="card text-center shadow-sm h-100" data-bs-toggle="modal" data-bs-target="#allOrdersModal" style="cursor: pointer;">
                <div class="card-body">
                    <i class="bi bi-cart fs-1 text-primary"></i>
                    <h5 class="mt-2">Total Orders</h5>
                    <h3 class="text-primary"><?= $totalOrders ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-center shadow-sm h-100" data-bs-toggle="modal" data-bs-target="#completedOrdersModal" style="cursor: pointer;">
                <div class="card-body">
                    <i class="bi bi-check-circle fs-1 text-success"></i>
                    <h5 class="mt-2">Completed Orders</h5>
                    <h3 class="text-success"><?= $completedOrders ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-center shadow-sm h-100" data-bs-toggle="modal" data-bs-target="#pendingOrdersModal" style="cursor: pointer;">
                <div class="card-body">
                    <i class="bi bi-hourglass-split fs-1 text-warning"></i>
                    <h5 class="mt-2">Pending Orders</h5>
                    <h3 class="text-warning"><?= $pendingOrders ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-center shadow-sm h-100">
                <div class="card-body">
                    <i class="bi bi-currency-rupee fs-1 text-success"></i>
                    <h5 class="mt-2">Total Revenue</h5>
                    <h3 class="text-success">₹<?= number_format($totalRevenue, 2) ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-center shadow-sm h-100">
                <div class="card-body">
                    <i class="bi bi-box fs-1 text-info"></i>
                    <h5 class="mt-2">Total Products</h5>
                    <h3 class="text-info"><?= $totalProducts ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3">
            <div class="card text-center shadow-sm h-100" data-bs-toggle="modal" data-bs-target="#usersModal" style="cursor: pointer;">
                <div class="card-body">
                    <i class="bi bi-people fs-1 text-primary"></i>
                    <h5 class="mt-2">Total Users</h5>
                    <h3 class="text-primary"><?= $totalUsers ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- ===================== REVENUE GRAPHS WITH CALENDAR ===================== -->
    
    <!-- Daily Revenue Chart with Date Picker -->
    <div class="row mt-4">
        <div class="col-md-12">
            <div class="card shadow">
                <div class="card-header bg-dark text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">📊 Daily Revenue Trend</h5>
                        <form method="GET" class="d-flex gap-2">
                            <input type="date" name="daily_start" class="form-control form-control-sm" value="<?= $daily_start ?>" style="width: auto;">
                            <span class="text-white align-self-center">to</span>
                            <input type="date" name="daily_end" class="form-control form-control-sm" value="<?= $daily_end ?>" style="width: auto;">
                            <button type="submit" class="btn btn-sm btn-outline-light">Apply</button>
                            <a href="?daily_start=<?= date('Y-m-d', strtotime('-7 days')) ?>&daily_end=<?= date('Y-m-d') ?>" class="btn btn-sm btn-outline-light">Last 7 Days</a>
                            <a href="?daily_start=<?= date('Y-m-d', strtotime('-30 days')) ?>&daily_end=<?= date('Y-m-d') ?>" class="btn btn-sm btn-outline-light">Last 30 Days</a>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="dailyRevenueChart" height="100"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Monthly Revenue Pie Chart with Date Picker -->
    <div class="row mt-4">
        <div class="col-md-8 offset-md-2">
            <div class="card shadow">
                <div class="card-header bg-dark text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">🥧 Monthly Revenue Distribution</h5>
                        <form method="GET" class="d-flex gap-2">
                            <input type="date" name="monthly_start" class="form-control form-control-sm" value="<?= $monthly_start ?>" style="width: auto;">
                            <span class="text-white align-self-center">to</span>
                            <input type="date" name="monthly_end" class="form-control form-control-sm" value="<?= $monthly_end ?>" style="width: auto;">
                            <button type="submit" class="btn btn-sm btn-outline-light">Apply</button>
                            <a href="?monthly_start=<?= date('Y-m-d', strtotime('-6 months')) ?>&monthly_end=<?= date('Y-m-d') ?>" class="btn btn-sm btn-outline-light">Last 6 Months</a>
                            <a href="?monthly_start=<?= date('Y-m-d', strtotime('-12 months')) ?>&monthly_end=<?= date('Y-m-d') ?>" class="btn btn-sm btn-outline-light">Last 12 Months</a>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <canvas id="monthlyRevenuePieChart" height="300"></canvas>
                    <div class="mt-3 text-center">
                        <small class="text-muted">Click on legend to filter | Hover for details</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ALL ORDERS MODAL -->
<div class="modal fade" id="allOrdersModal" tabindex="-1">
<div class="modal-dialog modal-xl">
<div class="modal-content">
<div class="modal-header bg-dark text-white">
    <h5 class="modal-title">All Orders</h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body p-0">
    <table class="table table-bordered table-striped mb-0">
        <thead class="table-dark">
            32-<th>ID</th><th>User</th><th>Total</th><th>Status</th><th>Date</th>  </thead>
        <tbody>
        <?php while($o = mysqli_fetch_assoc($ordersAll)): ?>
          <tr>
            <td>#<?= $o['id'] ?></td>
            <td><?= htmlspecialchars($o['user_name'] ?? 'Guest') ?></td>
            <td>₹<?= number_format($o['total_amount'], 2) ?></td>
            <td><?= ucfirst($o['order_status']) ?></td>
            <td><?= date("d M Y, h:i A", strtotime($o['created_at'])) ?></td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
</div>
</div>
</div>
</div>

<!-- COMPLETED ORDERS MODAL -->
<div class="modal fade" id="completedOrdersModal" tabindex="-1">
<div class="modal-dialog modal-xl">
<div class="modal-content">
<div class="modal-header bg-success text-white">
    <h5 class="modal-title">Completed Orders</h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body p-0">
    <table class="table table-bordered table-striped mb-0">
        <thead class="table-dark">
            32-<th>ID</th><th>User</th><th>Total</th><th>Date</th>  </thead>
        <tbody>
        <?php while($o = mysqli_fetch_assoc($ordersCompleted)): ?>
          <tr>
            <td>#<?= $o['id'] ?></td>
            <td><?= htmlspecialchars($o['user_name'] ?? 'Guest') ?></td>
            <td>₹<?= number_format($o['total_amount'], 2) ?></td>
            <td><?= date("d M Y, h:i A", strtotime($o['created_at'])) ?></td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
</div>
</div>
</div>
</div>

<!-- PENDING ORDERS MODAL -->
<div class="modal fade" id="pendingOrdersModal" tabindex="-1">
<div class="modal-dialog modal-xl">
<div class="modal-content">
<div class="modal-header bg-warning">
    <h5 class="modal-title">Pending Orders</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body p-0">
    <table class="table table-bordered table-striped mb-0">
        <thead class="table-dark">
            32-<th>ID</th><th>User</th><th>Total</th><th>Date</th>  </thead>
        <tbody>
        <?php while($o = mysqli_fetch_assoc($ordersPending)): ?>
          <tr>
            <td>#<?= $o['id'] ?></td>
            <td><?= htmlspecialchars($o['user_name'] ?? 'Guest') ?></td>
            <td>₹<?= number_format($o['total_amount'], 2) ?></td>
            <td><?= date("d M Y, h:i A", strtotime($o['created_at'])) ?></td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
</div>
</div>
</div>
</div>

<!-- USERS MODAL -->
<div class="modal fade" id="usersModal" tabindex="-1">
<div class="modal-dialog modal-xl">
<div class="modal-content">
<div class="modal-header bg-dark text-white">
    <h5 class="modal-title">Users</h5>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
</div>
<div class="modal-body p-0">
    <table class="table table-bordered table-striped mb-0">
        <thead class="table-dark">
            32-<th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Action</th>  </thead>
        <tbody>
        <?php while($u = mysqli_fetch_assoc($usersList)): ?>
          <tr>
            <td>#<?= $u['id'] ?></td>
            <td><?= htmlspecialchars($u['name']) ?></td>
            <td><?= htmlspecialchars($u['email']) ?></td>
            <td><?= htmlspecialchars($u['phone']) ?></td>
            <td>
                <a href="edit_user.php?id=<?= $u['id'] ?>" class="btn btn-primary btn-sm">Edit</a>
                <a href="delete_user.php?id=<?= $u['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete user?')">Delete</a>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
</div>
</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Daily Revenue Chart (Line Chart)
const ctx1 = document.getElementById('dailyRevenueChart').getContext('2d');
let dailyChart = new Chart(ctx1, {
    type: 'line',
    data: {
        labels: <?php echo json_encode($revenue_labels); ?>,
        datasets: [{
            label: 'Daily Revenue (₹)',
            data: <?php echo json_encode($revenue_data); ?>,
            backgroundColor: 'rgba(54, 162, 235, 0.2)',
            borderColor: 'rgba(54, 162, 235, 1)',
            borderWidth: 2,
            tension: 0.3,
            fill: true,
            pointBackgroundColor: 'rgba(54, 162, 235, 1)',
            pointRadius: 4,
            pointHoverRadius: 6,
            pointBorderColor: '#fff',
            pointBorderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'top',
                labels: {
                    font: {
                        size: 12
                    }
                }
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return '₹ ' + context.raw.toLocaleString('en-IN');
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: {
                    color: 'rgba(0, 0, 0, 0.05)'
                },
                ticks: {
                    callback: function(value) {
                        return '₹' + value.toLocaleString('en-IN');
                    }
                }
            },
            x: {
                grid: {
                    display: false
                }
            }
        }
    }
});

// Monthly Revenue Pie Chart
const ctx2 = document.getElementById('monthlyRevenuePieChart').getContext('2d');
let monthlyChart = new Chart(ctx2, {
    type: 'pie',
    data: {
        labels: <?php echo json_encode($monthly_labels); ?>,
        datasets: [{
            data: <?php echo json_encode($monthly_data); ?>,
            backgroundColor: <?php echo json_encode($monthly_colors); ?>,
            borderColor: '#ffffff',
            borderWidth: 2,
            hoverOffset: 10
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: true,
        plugins: {
            legend: {
                position: 'right',
                labels: {
                    font: {
                        size: 11
                    },
                    generateLabels: function(chart) {
                        const data = chart.data;
                        if (data.labels.length && data.datasets.length) {
                            return data.labels.map((label, i) => {
                                const value = data.datasets[0].data[i];
                                const total = data.datasets[0].data.reduce((a, b) => a + b, 0);
                                const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                                return {
                                    text: `${label}: ₹${value.toLocaleString('en-IN')} (${percentage}%)`,
                                    fillStyle: data.datasets[0].backgroundColor[i],
                                    index: i
                                };
                            });
                        }
                        return [];
                    }
                }
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        const label = context.label || '';
                        const value = context.raw || 0;
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : 0;
                        return `${label}: ₹${value.toLocaleString('en-IN')} (${percentage}%)`;
                    }
                }
            }
        }
    }
});
</script>

<?php include "footer.php"; ?>