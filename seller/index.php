<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_role('seller');

$seller_id = $_SESSION['user_id'];

// Analytics
$stmt = $pdo->prepare("SELECT COUNT(*) as active_coupons FROM coupons WHERE seller_id = ? AND status = 'approved'");
$stmt->execute([$seller_id]);
$active_coupons = $stmt->fetch()['active_coupons'];

$stmt = $pdo->prepare("
    SELECT COUNT(o.id) as total_sold, SUM(c.selling_price) as revenue 
    FROM orders o 
    JOIN coupons c ON o.coupon_id = c.id 
    WHERE c.seller_id = ? AND o.payment_status = 'success'
");
$stmt->execute([$seller_id]);
$sales_data = $stmt->fetch();
$total_sold = $sales_data['total_sold'];
$revenue = $sales_data['revenue'] ?? 0;

// Expiry alerts (expires in next 3 days)
$stmt = $pdo->prepare("
    SELECT id, title, expiry_date, DATEDIFF(expiry_date, CURDATE()) as days_left 
    FROM coupons 
    WHERE seller_id = ? AND status = 'approved' AND expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 3 DAY)
    ORDER BY expiry_date ASC
");
$stmt->execute([$seller_id]);
$expiring_coupons = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold">Seller Dashboard</h2>
        <p class="text-muted">Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?>!</p>
    </div>
</div>

<div class="row g-4 mb-5 animate-fade-in">
    <div class="col-md-4">
        <div class="card glass-card border-0 text-center p-3 h-100">
            <div class="card-body">
                <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex p-3 mb-3">
                    <i class="bi bi-tags fs-1 text-primary"></i>
                </div>
                <h3 class="fw-bold"><?= $active_coupons ?></h3>
                <p class="text-muted mb-0">Active Listings</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card glass-card border-0 text-center p-3 h-100">
            <div class="card-body">
                <div class="rounded-circle bg-success bg-opacity-10 d-inline-flex p-3 mb-3">
                    <i class="bi bi-cart-check fs-1 text-success"></i>
                </div>
                <h3 class="fw-bold"><?= $total_sold ?></h3>
                <p class="text-muted mb-0">Coupons Sold</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card glass-card border-0 text-center p-3 h-100">
            <div class="card-body">
                <div class="rounded-circle bg-warning bg-opacity-10 d-inline-flex p-3 mb-3">
                    <i class="bi bi-currency-rupee fs-1 text-warning"></i>
                </div>
                <h3 class="fw-bold">₹<?= number_format($revenue, 2) ?></h3>
                <p class="text-muted mb-0">Total Revenue</p>
            </div>
        </div>
    </div>
</div>

<div class="row animate-fade-in" style="animation-delay: 0.2s;">
    <div class="col-lg-8 mb-4">
        <div class="card glass-card border-0">
            <div class="card-header bg-transparent border-0 pt-4 pb-0">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0">Quick Actions</h5>
                </div>
            </div>
            <div class="card-body">
                <div class="d-grid gap-3 d-md-flex justify-content-md-start">
                    <a href="add_coupon.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Sell New Coupon</a>
                    <a href="manage_coupons.php" class="btn btn-outline-primary"><i class="bi bi-list-task"></i> Manage Coupons</a>
                    <a href="profile.php" class="btn btn-outline-secondary"><i class="bi bi-person"></i> My Profile</a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4 mb-4">
        <div class="card glass-card border-0 h-100">
            <div class="card-header bg-transparent border-0 pt-4 pb-0">
                <h5 class="fw-bold mb-0"><i class="bi bi-bell text-warning"></i> Expiry Alerts</h5>
            </div>
            <div class="card-body">
                <?php if (empty($expiring_coupons)): ?>
                    <p class="text-muted">No coupons expiring soon.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush bg-transparent">
                        <?php foreach ($expiring_coupons as $coupon): ?>
                            <li class="list-group-item bg-transparent px-0 border-light d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0 text-truncate" style="max-width: 150px;"><?= htmlspecialchars($coupon['title']) ?></h6>
                                    <small class="text-danger">
                                        <?php if ($coupon['days_left'] == 0): ?>
                                            Expires Today!
                                        <?php elseif ($coupon['days_left'] == 1): ?>
                                            Expires Tomorrow
                                        <?php else: ?>
                                            Expires in <?= $coupon['days_left'] ?> days
                                        <?php endif; ?>
                                    </small>
                                </div>
                                <a href="manage_coupons.php" class="btn btn-sm btn-outline-secondary">View</a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
