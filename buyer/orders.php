<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_role('customer');

$buyer_id = $_SESSION['user_id'];

// Fetch all orders
$stmt = $pdo->prepare("
    SELECT o.id as order_id, o.order_date, c.title, c.code, c.selling_price, p.name as platform_name, u.id as seller_id, u.name as seller_name
    FROM orders o
    JOIN coupons c ON o.coupon_id = c.id
    JOIN platforms p ON c.platform_id = p.id
    JOIN users u ON c.seller_id = u.id
    WHERE o.buyer_id = ? AND o.payment_status = 'success'
    ORDER BY o.order_date DESC
");
$stmt->execute([$buyer_id]);
$orders = $stmt->fetchAll();

require_once '../includes/header.php';
?>

<div class="row animate-fade-in mb-4">
    <div class="col-12">
        <h3 class="fw-bold"><i class="bi bi-clock-history"></i> Order History</h3>
    </div>
</div>

<div class="card glass-card border-0 animate-fade-in">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Order ID</th>
                        <th>Coupon</th>
                        <th>Code</th>
                        <th>Price</th>
                        <th>Date</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">You haven't purchased any coupons yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td class="ps-4 fw-bold">#CG<?= str_pad($order['order_id'], 6, '0', STR_PAD_LEFT) ?></td>
                                <td>
                                    <div class="fw-bold text-truncate" style="max-width: 250px;" title="<?= htmlspecialchars($order['title']) ?>"><?= htmlspecialchars($order['title']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($order['platform_name']) ?> | Sold by: <?= htmlspecialchars($order['seller_name']) ?></small>
                                </td>
                                <td>
                                    <div class="input-group input-group-sm" style="width: 150px;">
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($order['code']) ?>" readonly>
                                        <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText('<?= htmlspecialchars($order['code']) ?>'); alert('Copied!');"><i class="bi bi-clipboard"></i></button>
                                    </div>
                                </td>
                                <td class="fw-bold text-success">₹<?= number_format($order['selling_price'], 2) ?></td>
                                <td><?= date('M d, Y', strtotime($order['order_date'])) ?></td>
                                <td class="text-end pe-4">
                                    <a href="rate_seller.php?seller_id=<?= $order['seller_id'] ?>&order_id=<?= $order['order_id'] ?>" class="btn btn-sm btn-outline-warning" title="Rate Seller"><i class="bi bi-star"></i> Rate</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
