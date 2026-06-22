<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_role('customer');

$order_id = $_GET['order_id'] ?? null;
if (!$order_id) {
    redirect(BASE_URL . '/buyer/index.php');
}

$buyer_id = $_SESSION['user_id'];

// Fetch order and coupon details
$stmt = $pdo->prepare("
    SELECT o.id as order_id, o.order_date, c.title, c.code, c.description, c.expiry_date, p.name as platform_name, u.id as seller_id, u.name as seller_name
    FROM orders o
    JOIN coupons c ON o.coupon_id = c.id
    JOIN platforms p ON c.platform_id = p.id
    JOIN users u ON c.seller_id = u.id
    WHERE o.id = ? AND o.buyer_id = ? AND o.payment_status = 'success'
");
$stmt->execute([$order_id, $buyer_id]);
$order = $stmt->fetch();

if (!$order) {
    set_flash_message('danger', 'Order not found.');
    redirect(BASE_URL . '/buyer/index.php');
}

$csrf_token = generate_csrf_token();
require_once 'includes/header.php';
?>

<div class="row justify-content-center animate-fade-in mt-5">
    <div class="col-md-8 text-center">
        <div class="mb-4">
            <div class="bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center shadow" style="width: 100px; height: 100px; font-size: 3rem;">
                <i class="bi bi-check-lg"></i>
            </div>
        </div>
        
        <h2 class="fw-bold mb-3">Payment Successful!</h2>
        <p class="text-muted lead mb-4">Your order #CG<?= str_pad($order['order_id'], 6, '0', STR_PAD_LEFT) ?> has been placed successfully.</p>
        
        <div class="card glass-card border-0 mb-5 text-start">
            <div class="card-body p-5">
                <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-4">
                    <h5 class="fw-bold mb-0"><?= htmlspecialchars($order['title']) ?></h5>
                    <span class="badge bg-primary fs-6"><?= htmlspecialchars($order['platform_name']) ?></span>
                </div>
                
                <div class="text-center mb-5">
                    <p class="text-muted mb-2">Here is your coupon code:</p>
                    <div class="bg-light border border-2 border-primary border-dashed rounded-3 py-3 px-4 d-inline-block position-relative" style="border-style: dashed !important;">
                        <h2 class="fw-bold text-primary mb-0 font-monospace tracking-wide" id="couponCode"><?= htmlspecialchars($order['code']) ?></h2>
                    </div>
                    <div class="mt-3">
                        <button class="btn btn-outline-primary btn-sm" onclick="navigator.clipboard.writeText('<?= htmlspecialchars($order['code']) ?>'); alert('Copied to clipboard!');"><i class="bi bi-clipboard"></i> Copy Code</button>
                    </div>
                </div>
                
                <div class="row g-4 border-top pt-4">
                    <div class="col-md-6">
                        <p class="text-muted mb-1 small">Expires On</p>
                        <h6 class="fw-bold"><?= date('M d, Y', strtotime($order['expiry_date'])) ?></h6>
                    </div>
                    <div class="col-md-6">
                        <p class="text-muted mb-1 small">Seller</p>
                        <h6 class="fw-bold"><?= htmlspecialchars($order['seller_name']) ?></h6>
                    </div>
                    <?php if ($order['description']): ?>
                        <div class="col-12">
                            <p class="text-muted mb-1 small">Terms & Conditions</p>
                            <p class="small text-muted fst-italic"><?= nl2br(htmlspecialchars($order['description'])) ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="d-flex gap-3 justify-content-center">
            <a href="buyer/index.php" class="btn btn-primary px-4"><i class="bi bi-house"></i> Go to Dashboard</a>
            <a href="buyer/rate_seller.php?seller_id=<?= $order['seller_id'] ?>&order_id=<?= $order['order_id'] ?>" class="btn btn-outline-warning px-4"><i class="bi bi-star"></i> Rate Seller</a>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
