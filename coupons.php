<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_once 'includes/header.php';

// Fetch filters
$stmt = $pdo->query("SELECT * FROM categories");
$categories = $stmt->fetchAll();

$stmt = $pdo->query("SELECT * FROM platforms");
$platforms = $stmt->fetchAll();

// Build Query based on filters
$where = ["c.status = 'approved'", "c.expiry_date >= CURDATE()"];
$params = [];

if (!empty($_GET['search'])) {
    $where[] = "(c.title LIKE ? OR c.description LIKE ?)";
    $search = '%' . $_GET['search'] . '%';
    $params[] = $search;
    $params[] = $search;
}

if (!empty($_GET['category'])) {
    $where[] = "c.category_id = ?";
    $params[] = $_GET['category'];
}

if (!empty($_GET['platform'])) {
    $where[] = "c.platform_id = ?";
    $params[] = $_GET['platform'];
}

if (!empty($_GET['min_price'])) {
    $where[] = "c.selling_price >= ?";
    $params[] = $_GET['min_price'];
}

if (!empty($_GET['max_price'])) {
    $where[] = "c.selling_price <= ?";
    $params[] = $_GET['max_price'];
}

$order_by = "c.created_at DESC";
if (!empty($_GET['sort'])) {
    if ($_GET['sort'] == 'price_asc') $order_by = "c.selling_price ASC";
    if ($_GET['sort'] == 'price_desc') $order_by = "c.selling_price DESC";
    if ($_GET['sort'] == 'discount_desc') $order_by = "((c.original_value - c.selling_price) / c.original_value) DESC";
}

$where_clause = implode(" AND ", $where);
$sql = "SELECT c.*, p.name as platform_name, cat.name as category_name 
        FROM coupons c
        JOIN platforms p ON c.platform_id = p.id
        JOIN categories cat ON c.category_id = cat.id
        WHERE $where_clause
        ORDER BY $order_by";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$coupons = $stmt->fetchAll();
?>

<div class="row animate-fade-in">
    <!-- Filters Sidebar -->
    <div class="col-lg-3 mb-4">
        <div class="card glass-card border-0">
            <div class="card-body">
                <h5 class="fw-bold mb-4"><i class="bi bi-funnel"></i> Filters</h5>
                <form method="GET" action="">
                    <!-- Search -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Search</label>
                        <input type="text" name="search" class="form-control" placeholder="Search coupons..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
                    </div>
                    
                    <!-- Category -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Category</label>
                        <select name="category" class="form-select">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= (isset($_GET['category']) && $_GET['category'] == $cat['id']) ? 'selected' : '' ?>><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Platform -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Platform</label>
                        <select name="platform" class="form-select">
                            <option value="">All Platforms</option>
                            <?php foreach ($platforms as $plat): ?>
                                <option value="<?= $plat['id'] ?>" <?= (isset($_GET['platform']) && $_GET['platform'] == $plat['id']) ? 'selected' : '' ?>><?= htmlspecialchars($plat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Price Range -->
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Price Range</label>
                        <div class="d-flex gap-2">
                            <input type="number" name="min_price" class="form-control" placeholder="Min" value="<?= htmlspecialchars($_GET['min_price'] ?? '') ?>">
                            <input type="number" name="max_price" class="form-control" placeholder="Max" value="<?= htmlspecialchars($_GET['max_price'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <!-- Sort -->
                    <div class="mb-4">
                        <label class="form-label fw-semibold">Sort By</label>
                        <select name="sort" class="form-select">
                            <option value="newest" <?= (isset($_GET['sort']) && $_GET['sort'] == 'newest') ? 'selected' : '' ?>>Newest First</option>
                            <option value="price_asc" <?= (isset($_GET['sort']) && $_GET['sort'] == 'price_asc') ? 'selected' : '' ?>>Price: Low to High</option>
                            <option value="price_desc" <?= (isset($_GET['sort']) && $_GET['sort'] == 'price_desc') ? 'selected' : '' ?>>Price: High to Low</option>
                            <option value="discount_desc" <?= (isset($_GET['sort']) && $_GET['sort'] == 'discount_desc') ? 'selected' : '' ?>>Highest Discount</option>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 mb-2">Apply Filters</button>
                    <a href="coupons.php" class="btn btn-outline-secondary w-100">Clear</a>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Results -->
    <div class="col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold mb-0">Browse Coupons (<?= count($coupons) ?>)</h4>
        </div>
        
        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-4">
            <?php if (empty($coupons)): ?>
                <div class="col-12">
                    <div class="alert alert-info border-0 glass-card">No coupons found matching your criteria.</div>
                </div>
            <?php else: ?>
                <?php foreach ($coupons as $coupon): 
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
                                <p class="text-muted small mb-3"><i class="bi bi-tag"></i> <?= htmlspecialchars($coupon['category_name']) ?></p>
                                
                                <div class="mt-auto d-flex justify-content-between align-items-end">
                                    <div>
                                        <small class="text-muted text-decoration-line-through">₹<?= number_format($coupon['original_value'], 2) ?></small>
                                        <h5 class="mb-0 fw-bold text-success">₹<?= number_format($coupon['selling_price'], 2) ?></h5>
                                    </div>
                                    <a href="coupon_details.php?id=<?= $coupon['id'] ?>" class="btn btn-sm btn-primary">View</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
