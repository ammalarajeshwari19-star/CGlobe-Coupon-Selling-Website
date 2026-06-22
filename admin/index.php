<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_role('admin');

// Fetch Analytics Data
$total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$total_sellers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'seller'")->fetchColumn();
$total_buyers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

$total_coupons = $pdo->query("SELECT COUNT(*) FROM coupons")->fetchColumn();
$sold_coupons = $pdo->query("SELECT COUNT(*) FROM coupons WHERE status = 'sold'")->fetchColumn();

$revenue = $pdo->query("SELECT SUM(c.selling_price) FROM orders o JOIN coupons c ON o.coupon_id = c.id WHERE o.payment_status = 'success'")->fetchColumn() ?? 0;

// Top Selling Category
$top_category = $pdo->query("
    SELECT cat.name, COUNT(o.id) as sales_count 
    FROM orders o
    JOIN coupons c ON o.coupon_id = c.id
    JOIN categories cat ON c.category_id = cat.id
    WHERE o.payment_status = 'success'
    GROUP BY cat.id
    ORDER BY sales_count DESC
    LIMIT 1
")->fetch();
$top_category_name = $top_category ? $top_category['name'] : 'N/A';

// Data for Charts (Sales over last 7 days)
$sales_data = $pdo->query("
    SELECT DATE(order_date) as date, COUNT(*) as count, SUM(c.selling_price) as daily_revenue
    FROM orders o
    JOIN coupons c ON o.coupon_id = c.id
    WHERE o.payment_status = 'success' AND o.order_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(order_date)
    ORDER BY date ASC
")->fetchAll();

$dates = [];
$counts = [];
$revenues = [];
foreach ($sales_data as $row) {
    $dates[] = $row['date'];
    $counts[] = $row['count'];
    $revenues[] = $row['daily_revenue'];
}

// Data for Platforms distribution
$platform_data = $pdo->query("
    SELECT p.name, COUNT(c.id) as count
    FROM coupons c
    JOIN platforms p ON c.platform_id = p.id
    GROUP BY p.id
")->fetchAll();

$p_names = [];
$p_counts = [];
foreach ($platform_data as $row) {
    $p_names[] = $row['name'];
    $p_counts[] = $row['count'];
}

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <div>
            <h2 class="fw-bold">Admin Dashboard</h2>
            <p class="text-muted">Platform Overview & Analytics</p>
        </div>
        <div>
            <a href="users.php" class="btn btn-outline-primary me-2">Manage Users</a>
            <a href="coupons.php" class="btn btn-primary">Manage Coupons</a>
        </div>
    </div>
</div>

<!-- Stats Cards -->
<div class="row g-4 mb-5 animate-fade-in">
    <div class="col-md-3">
        <div class="card glass-card border-0 p-3 h-100 border-start border-4 border-primary">
            <div class="card-body">
                <p class="text-muted mb-1 text-uppercase fw-bold" style="font-size: 0.8rem;">Total Revenue</p>
                <h3 class="fw-bold mb-0">₹<?= number_format($revenue, 2) ?></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card glass-card border-0 p-3 h-100 border-start border-4 border-success">
            <div class="card-body">
                <p class="text-muted mb-1 text-uppercase fw-bold" style="font-size: 0.8rem;">Total Users</p>
                <h3 class="fw-bold mb-0"><?= $total_users ?></h3>
                <small class="text-success"><?= $total_buyers ?> Buyers | <?= $total_sellers ?> Sellers</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card glass-card border-0 p-3 h-100 border-start border-4 border-warning">
            <div class="card-body">
                <p class="text-muted mb-1 text-uppercase fw-bold" style="font-size: 0.8rem;">Total Coupons</p>
                <h3 class="fw-bold mb-0"><?= $total_coupons ?></h3>
                <small class="text-warning"><?= $sold_coupons ?> Sold</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card glass-card border-0 p-3 h-100 border-start border-4 border-danger">
            <div class="card-body">
                <p class="text-muted mb-1 text-uppercase fw-bold" style="font-size: 0.8rem;">Top Category</p>
                <h3 class="fw-bold mb-0 text-truncate"><?= htmlspecialchars($top_category_name) ?></h3>
            </div>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="row animate-fade-in" style="animation-delay: 0.2s;">
    <div class="col-lg-8 mb-4">
        <div class="card glass-card border-0 h-100">
            <div class="card-header bg-transparent border-0 pt-4 pb-0">
                <h5 class="fw-bold mb-0">Sales Trend (Last 7 Days)</h5>
            </div>
            <div class="card-body">
                <canvas id="salesChart" height="100"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4 mb-4">
        <div class="card glass-card border-0 h-100">
            <div class="card-header bg-transparent border-0 pt-4 pb-0">
                <h5 class="fw-bold mb-0">Coupons by Platform</h5>
            </div>
            <div class="card-body">
                <canvas id="platformChart"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function() {
    // Sales Chart
    const salesCtx = document.getElementById('salesChart').getContext('2d');
    new Chart(salesCtx, {
        type: 'line',
        data: {
            labels: <?= json_encode($dates) ?>,
            datasets: [
                {
                    label: 'Daily Revenue (₹)',
                    data: <?= json_encode($revenues) ?>,
                    borderColor: '#4361ee',
                    backgroundColor: 'rgba(67, 97, 238, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                },
                {
                    label: 'Coupons Sold',
                    data: <?= json_encode($counts) ?>,
                    borderColor: '#f72585',
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    type: 'bar'
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'top' }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    // Platform Chart
    const platformCtx = document.getElementById('platformChart').getContext('2d');
    new Chart(platformCtx, {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($p_names) ?>,
            datasets: [{
                data: <?= json_encode($p_counts) ?>,
                backgroundColor: [
                    '#4361ee', '#f72585', '#3f37c9', '#4cc9f0', '#f8961e', '#43aa8b', '#f94144'
                ],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>
