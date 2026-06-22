<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_role('customer');

$buyer_id = $_SESSION['user_id'];

// Purchased Coupons
$stmt = $pdo->prepare("
    SELECT c.*, p.name as platform_name, o.order_date 
    FROM orders o
    JOIN coupons c ON o.coupon_id = c.id
    JOIN platforms p ON c.platform_id = p.id
    WHERE o.buyer_id = ? AND o.payment_status = 'success'
    ORDER BY o.order_date DESC
");
$stmt->execute([$buyer_id]);
$purchased_coupons = $stmt->fetchAll();

// Savings calculation
$total_savings = 0;
foreach ($purchased_coupons as $coupon) {
    $total_savings += ($coupon['original_value'] - $coupon['selling_price']);
}

// Expiry alerts for purchased coupons
$stmt = $pdo->prepare("
    SELECT c.id, c.title, c.expiry_date, DATEDIFF(c.expiry_date, CURDATE()) as days_left 
    FROM orders o
    JOIN coupons c ON o.coupon_id = c.id
    WHERE o.buyer_id = ? AND o.payment_status = 'success' 
    AND c.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 5 DAY)
    ORDER BY c.expiry_date ASC
");
$stmt->execute([$buyer_id]);
$expiring_alerts = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-12">
        <h2 class="fw-bold">My Account</h2>
        <p class="text-muted">Welcome back, <?= htmlspecialchars($_SESSION['user_name']) ?>!</p>
    </div>
</div>

<div class="row g-4 mb-5 animate-fade-in">
    <div class="col-md-6">
        <div class="card glass-card border-0 text-center p-3 h-100">
            <div class="card-body">
                <div class="rounded-circle bg-primary bg-opacity-10 d-inline-flex p-3 mb-3">
                    <i class="bi bi-cart-check fs-1 text-primary"></i>
                </div>
                <h3 class="fw-bold"><?= count($purchased_coupons) ?></h3>
                <p class="text-muted mb-0">Coupons Purchased</p>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card glass-card border-0 text-center p-3 h-100">
            <div class="card-body">
                <div class="rounded-circle bg-success bg-opacity-10 d-inline-flex p-3 mb-3">
                    <i class="bi bi-piggy-bank fs-1 text-success"></i>
                </div>
                <h3 class="fw-bold text-success">₹<?= number_format($total_savings, 2) ?></h3>
                <p class="text-muted mb-0">Total Savings</p>
            </div>
        </div>
    </div>
</div>

<div class="row animate-fade-in" style="animation-delay: 0.2s;">
    <div class="col-lg-8 mb-4">
        <div class="card glass-card border-0">
            <div class="card-header bg-transparent border-0 pt-4 pb-0">
                <h5 class="fw-bold mb-0">Recently Purchased</h5>
            </div>
            <div class="card-body p-0 mt-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Coupon</th>
                                <th>Code</th>
                                <th>Purchased On</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($purchased_coupons)): ?>
                                <tr>
                                    <td colspan="4" class="text-center py-4 text-muted">You haven't purchased any coupons yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach (array_slice($purchased_coupons, 0, 5) as $coupon): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-truncate" style="max-width: 200px;" title="<?= htmlspecialchars($coupon['title']) ?>"><?= htmlspecialchars($coupon['title']) ?></div>
                                            <small class="badge bg-primary"><?= htmlspecialchars($coupon['platform_name']) ?></small>
                                        </td>
                                        <td>
                                            <div class="input-group input-group-sm" style="width: 150px;">
                                                <input type="text" class="form-control" value="<?= htmlspecialchars($coupon['code']) ?>" readonly id="code-<?= $coupon['id'] ?>">
                                                <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText('<?= htmlspecialchars($coupon['code']) ?>'); alert('Copied!');"><i class="bi bi-clipboard"></i></button>
                                            </div>
                                        </td>
                                        <td><?= date('M d, Y', strtotime($coupon['order_date'])) ?></td>
                                        <td>
                                            <a href="../coupon_details.php?id=<?= $coupon['id'] ?>" class="btn btn-sm btn-outline-primary">Details</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (count($purchased_coupons) > 5): ?>
                    <div class="text-center p-3">
                        <a href="orders.php" class="text-decoration-none fw-bold">View All Orders</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-lg-4 mb-4">
        <div class="card glass-card border-0 h-100">
            <div class="card-header bg-transparent border-0 pt-4 pb-0">
                <h5 class="fw-bold mb-0"><i class="bi bi-exclamation-triangle text-warning"></i> Expiring Soon</h5>
            </div>
            <div class="card-body">
                <?php if (empty($expiring_alerts)): ?>
                    <p class="text-muted">None of your purchased coupons are expiring soon.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush bg-transparent">
                        <?php foreach ($expiring_alerts as $alert): ?>
                            <li class="list-group-item bg-transparent px-0 border-light d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-0 text-truncate" style="max-width: 180px;"><?= htmlspecialchars($alert['title']) ?></h6>
                                    <small class="text-danger fw-bold">
                                        <?php if ($alert['days_left'] == 0): ?>
                                            Expires Today!
                                        <?php elseif ($alert['days_left'] == 1): ?>
                                            Expires Tomorrow!
                                        <?php else: ?>
                                            Expires in <?= $alert['days_left'] ?> days
                                        <?php endif; ?>
                                    </small>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
