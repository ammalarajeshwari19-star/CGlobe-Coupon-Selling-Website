<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_role('customer');

$buyer_id = $_SESSION['user_id'];

// Handle Remove from Wishlist
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_id'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash_message('danger', 'Invalid CSRF token.');
    } else {
        $remove_id = $_POST['remove_id'];
        $stmt = $pdo->prepare("DELETE FROM wishlist WHERE user_id = ? AND coupon_id = ?");
        if ($stmt->execute([$buyer_id, $remove_id])) {
            set_flash_message('success', 'Removed from wishlist.');
        }
        redirect('wishlist.php');
    }
}

// Fetch Wishlist
$stmt = $pdo->prepare("
    SELECT c.*, p.name as platform_name, cat.name as category_name 
    FROM wishlist w
    JOIN coupons c ON w.coupon_id = c.id
    JOIN platforms p ON c.platform_id = p.id
    JOIN categories cat ON c.category_id = cat.id
    WHERE w.user_id = ?
    ORDER BY w.created_at DESC
");
$stmt->execute([$buyer_id]);
$wishlist = $stmt->fetchAll();

$csrf_token = generate_csrf_token();
require_once '../includes/header.php';
?>

<div class="row animate-fade-in mb-4">
    <div class="col-12">
        <h3 class="fw-bold"><i class="bi bi-heart text-danger"></i> My Wishlist</h3>
    </div>
</div>

<div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4 animate-fade-in">
    <?php if (empty($wishlist)): ?>
        <div class="col-12">
            <div class="alert alert-info border-0 glass-card">Your wishlist is empty. <a href="../coupons.php" class="alert-link">Browse coupons</a> to add some!</div>
        </div>
    <?php else: ?>
        <?php foreach ($wishlist as $coupon): 
            $discount_percent = round((($coupon['original_value'] - $coupon['selling_price']) / $coupon['original_value']) * 100);
        ?>
            <div class="col">
                <div class="card glass-card h-100 border-0 position-relative">
                    <form method="POST" action="" class="position-absolute" style="top: 10px; right: 10px; z-index: 2;">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        <input type="hidden" name="remove_id" value="<?= $coupon['id'] ?>">
                        <button type="submit" class="btn btn-sm btn-danger rounded-circle" title="Remove"><i class="bi bi-x-lg"></i></button>
                    </form>
                    <div class="coupon-img-wrapper mt-3">
                        <?php if ($coupon['image']): ?>
                            <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($coupon['image']) ?>" alt="Coupon Image">
                        <?php else: ?>
                            <i class="bi bi-ticket-perforated text-muted" style="font-size: 4rem;"></i>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-2">
                            <span class="badge bg-primary"><?= htmlspecialchars($coupon['platform_name']) ?></span>
                            <span class="badge bg-success"><?= $discount_percent ?>% OFF</span>
                        </div>
                        <h5 class="card-title fw-bold text-truncate" title="<?= htmlspecialchars($coupon['title']) ?>"><?= htmlspecialchars($coupon['title']) ?></h5>
                        
                        <div class="mt-3 d-flex justify-content-between align-items-end">
                            <div>
                                <small class="text-muted text-decoration-line-through">₹<?= number_format($coupon['original_value'], 2) ?></small>
                                <h5 class="mb-0 fw-bold text-success">₹<?= number_format($coupon['selling_price'], 2) ?></h5>
                            </div>
                            <?php if ($coupon['status'] === 'approved'): ?>
                                <a href="../coupon_details.php?id=<?= $coupon['id'] ?>" class="btn btn-sm btn-outline-primary">Buy Now</a>
                            <?php else: ?>
                                <span class="badge bg-secondary">Unavailable</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once '../includes/footer.php'; ?>
