<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/header.php';

// Fetch categories
$stmt = $pdo->query("SELECT * FROM categories LIMIT 6");
$categories = $stmt->fetchAll();

// Fetch featured coupons (latest approved ones)
$stmt = $pdo->query("
    SELECT c.*, p.name as platform_name, cat.name as category_name 
    FROM coupons c
    JOIN platforms p ON c.platform_id = p.id
    JOIN categories cat ON c.category_id = cat.id
    WHERE c.status = 'approved' AND c.expiry_date >= CURDATE()
    ORDER BY c.created_at DESC LIMIT 4
");
$featured_coupons = $stmt->fetchAll();
?>

<!-- Hero Section -->
<section class="hero-section animate-fade-in">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <h1 class="hero-title">Buy and Sell Discount Coupons Easily</h1>
                <p class="lead mb-4 text-muted">Join the ultimate marketplace for unused coupons. Get the best deals or turn your useless vouchers into cash!</p>
                <div class="d-flex justify-content-center gap-3">
                    <?php if (!is_logged_in() || $_SESSION['role'] === 'customer'): ?>
                        <a href="coupons.php" class="btn btn-primary btn-lg px-4">Browse Coupons</a>
                    <?php endif; ?>
                    <?php if (!is_logged_in()): ?>
                        <a href="register.php" class="btn btn-accent btn-lg px-4">Sell Coupon</a>
                    <?php elseif ($_SESSION['role'] === 'seller'): ?>
                        <a href="seller/add_coupon.php" class="btn btn-accent btn-lg px-4">Sell Coupon</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Categories Section -->
<section class="mb-5 animate-fade-in" style="animation-delay: 0.2s;">
    <h2 class="text-center mb-4 fw-bold">Explore Categories</h2>
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-6 g-4">
        <?php foreach ($categories as $cat): 
            $icon = 'tag';
            if($cat['name'] == 'Food') $icon = 'shop';
            if($cat['name'] == 'Travel') $icon = 'airplane';
            if($cat['name'] == 'Shopping') $icon = 'cart';
            if($cat['name'] == 'Fashion') $icon = 'bag';
            if($cat['name'] == 'Electronics') $icon = 'laptop';
            if($cat['name'] == 'Entertainment') $icon = 'film';
        ?>
            <div class="col">
                <a href="coupons.php?category=<?= $cat['id'] ?>" class="text-decoration-none">
                    <div class="card glass-card h-100 text-center p-3 border-0">
                        <div class="card-body p-0">
                            <i class="bi bi-<?= $icon ?> fs-1 text-primary mb-2"></i>
                            <h6 class="card-title text-dark mb-0 fw-bold"><?= htmlspecialchars($cat['name']) ?></h6>
                        </div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Featured Coupons Section -->
<section class="mb-5 animate-fade-in" style="animation-delay: 0.4s;">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">Featured Coupons</h2>
        <a href="coupons.php" class="text-decoration-none text-primary fw-bold">View All <i class="bi bi-arrow-right"></i></a>
    </div>
    
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
        <?php if (empty($featured_coupons)): ?>
            <div class="col-12">
                <p class="text-center text-muted">No featured coupons available at the moment.</p>
            </div>
        <?php else: ?>
            <?php foreach ($featured_coupons as $coupon): 
                $discount_percent = round((($coupon['original_value'] - $coupon['selling_price']) / $coupon['original_value']) * 100);
            ?>
                <div class="col">
                    <div class="card glass-card h-100 border-0 position-relative">
                        <span class="badge bg-danger expiry-badge">Ends <?= date('M d', strtotime($coupon['expiry_date'])) ?></span>
                        <div class="coupon-img-wrapper">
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
                                <a href="coupon_details.php?id=<?= $coupon['id'] ?>" class="btn btn-sm btn-outline-primary">View</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
