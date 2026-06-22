<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

$coupon_id = $_GET['id'] ?? null;
if (!$coupon_id) {
    redirect(BASE_URL . '/coupons.php');
}

// Fetch coupon details
$stmt = $pdo->prepare("
    SELECT c.*, p.name as platform_name, cat.name as category_name, u.name as seller_name, u.id as seller_id
    FROM coupons c
    JOIN platforms p ON c.platform_id = p.id
    JOIN categories cat ON c.category_id = cat.id
    JOIN users u ON c.seller_id = u.id
    WHERE c.id = ? AND c.status = 'approved'
");
$stmt->execute([$coupon_id]);
$coupon = $stmt->fetch();

if (!$coupon) {
    set_flash_message('danger', 'Coupon not found or no longer available.');
    redirect(BASE_URL . '/coupons.php');
}

// Fetch seller average rating
$stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(id) as review_count FROM reviews WHERE seller_id = ?");
$stmt->execute([$coupon['seller_id']]);
$rating_data = $stmt->fetch();
$avg_rating = round($rating_data['avg_rating'] ?? 0, 1);
$review_count = $rating_data['review_count'];

// Handle Wishlist Add
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_wishlist'])) {
    require_login();
    if ($_SESSION['role'] !== 'customer') {
        set_flash_message('warning', 'Only customers can add to wishlist.');
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO wishlist (user_id, coupon_id) VALUES (?, ?)");
            $stmt->execute([$_SESSION['user_id'], $coupon_id]);
            set_flash_message('success', 'Added to wishlist!');
        } catch (PDOException $e) {
            // Might be duplicate entry
            set_flash_message('info', 'Already in your wishlist.');
        }
    }
    redirect(BASE_URL . "/coupon_details.php?id=$coupon_id");
}

require_once 'includes/header.php';
$discount_percent = round((($coupon['original_value'] - $coupon['selling_price']) / $coupon['original_value']) * 100);
?>

<div class="row animate-fade-in mt-4">
    <div class="col-lg-5 mb-4">
        <div class="card glass-card border-0">
            <div class="card-body text-center p-4">
                <?php if ($coupon['image']): ?>
                    <img src="<?= BASE_URL ?>/uploads/<?= htmlspecialchars($coupon['image']) ?>" alt="Coupon" class="img-fluid rounded" style="max-height: 300px; object-fit: contain;">
                <?php else: ?>
                    <i class="bi bi-ticket-detailed text-muted" style="font-size: 8rem;"></i>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="card glass-card border-0 mt-4">
            <div class="card-body">
                <h5 class="fw-bold mb-3">Seller Information</h5>
                <div class="d-flex align-items-center">
                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px; font-size: 1.5rem;">
                        <?= strtoupper(substr($coupon['seller_name'], 0, 1)) ?>
                    </div>
                    <div>
                        <h6 class="mb-1 fw-bold"><?= htmlspecialchars($coupon['seller_name']) ?></h6>
                        <div class="text-warning small">
                            <?= generate_star_rating($avg_rating) ?>
                            <span class="text-muted ms-1">(<?= $review_count ?> reviews)</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-7">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <span class="badge bg-primary px-3 py-2 fs-6"><?= htmlspecialchars($coupon['platform_name']) ?></span>
            <span class="badge bg-danger px-3 py-2 fs-6"><i class="bi bi-clock"></i> Ends <?= date('M d, Y', strtotime($coupon['expiry_date'])) ?></span>
        </div>
        
        <h2 class="fw-bold mb-3"><?= htmlspecialchars($coupon['title']) ?></h2>
        
        <div class="d-flex align-items-center mb-4">
            <span class="badge bg-success me-2 fs-6"><?= $discount_percent ?>% OFF</span>
            <span class="text-muted"><i class="bi bi-tag"></i> <?= htmlspecialchars($coupon['category_name']) ?></span>
        </div>
        
        <div class="bg-white bg-opacity-50 p-4 rounded-3 mb-4 shadow-sm">
            <div class="row align-items-center">
                <div class="col-6 border-end">
                    <p class="text-muted mb-1">Original Value</p>
                    <h4 class="text-decoration-line-through text-muted mb-0">₹<?= number_format($coupon['original_value'], 2) ?></h4>
                </div>
                <div class="col-6 ps-4">
                    <p class="text-muted mb-1">Selling Price</p>
                    <h3 class="text-success fw-bold mb-0">₹<?= number_format($coupon['selling_price'], 2) ?></h3>
                </div>
            </div>
        </div>
        
        <div class="mb-4">
            <h5 class="fw-bold">Description</h5>
            <p class="text-muted" style="white-space: pre-line;"><?= htmlspecialchars($coupon['description']) ?></p>
        </div>
        
        <div class="d-flex gap-3 mt-5">
            <?php if (!is_logged_in() || $_SESSION['role'] === 'customer'): ?>
                <a href="checkout.php?id=<?= $coupon['id'] ?>" class="btn btn-primary btn-lg flex-grow-1 fw-bold"><i class="bi bi-cart-check"></i> Buy Now</a>
                <form method="POST" action="" class="d-inline">
                    <button type="submit" name="add_to_wishlist" class="btn btn-outline-danger btn-lg" title="Add to Wishlist"><i class="bi bi-heart"></i></button>
                </form>
            <?php elseif ($_SESSION['user_id'] == $coupon['seller_id']): ?>
                <a href="seller/manage_coupons.php" class="btn btn-secondary btn-lg flex-grow-1">Manage Your Coupon</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
