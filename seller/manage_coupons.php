<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_role('seller');

$seller_id = $_SESSION['user_id'];

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash_message('danger', 'Invalid CSRF token.');
    } else {
        $delete_id = $_POST['delete_id'];
        $stmt = $pdo->prepare("DELETE FROM coupons WHERE id = ? AND seller_id = ?");
        if ($stmt->execute([$delete_id, $seller_id])) {
            set_flash_message('success', 'Coupon deleted successfully.');
        } else {
            set_flash_message('danger', 'Failed to delete coupon.');
        }
        redirect('manage_coupons.php');
    }
}

// Fetch coupons
$stmt = $pdo->prepare("
    SELECT c.*, p.name as platform_name, cat.name as category_name 
    FROM coupons c
    JOIN platforms p ON c.platform_id = p.id
    JOIN categories cat ON c.category_id = cat.id
    WHERE c.seller_id = ?
    ORDER BY c.created_at DESC
");
$stmt->execute([$seller_id]);
$coupons = $stmt->fetchAll();

$csrf_token = generate_csrf_token();
require_once '../includes/header.php';
?>

<div class="row animate-fade-in mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <h3 class="fw-bold"><i class="bi bi-list-task"></i> Manage Coupons</h3>
        <a href="add_coupon.php" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Add New</a>
    </div>
</div>

<div class="card glass-card border-0 animate-fade-in">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Coupon</th>
                        <th>Platform</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Expiry</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($coupons)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">You haven't added any coupons yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($coupons as $coupon): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="d-flex align-items-center">
                                        <div class="me-3 bg-light rounded d-flex justify-content-center align-items-center" style="width: 40px; height: 40px;">
                                            <i class="bi bi-tag text-primary"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-0 fw-bold text-truncate" style="max-width: 200px;" title="<?= htmlspecialchars($coupon['title']) ?>"><?= htmlspecialchars($coupon['title']) ?></h6>
                                            <small class="text-muted"><?= htmlspecialchars($coupon['code']) ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td><?= htmlspecialchars($coupon['platform_name']) ?></td>
                                <td>
                                    <div class="fw-bold text-success">₹<?= number_format($coupon['selling_price'], 2) ?></div>
                                    <small class="text-decoration-line-through text-muted">₹<?= number_format($coupon['original_value'], 2) ?></small>
                                </td>
                                <td>
                                    <?php 
                                        $badge = 'secondary';
                                        if ($coupon['status'] == 'approved') $badge = 'success';
                                        if ($coupon['status'] == 'rejected') $badge = 'danger';
                                        if ($coupon['status'] == 'pending') $badge = 'warning';
                                        if ($coupon['status'] == 'sold') $badge = 'info';
                                    ?>
                                    <span class="badge bg-<?= $badge ?> text-uppercase"><?= $coupon['status'] ?></span>
                                </td>
                                <td>
                                    <?php 
                                        $is_expired = strtotime($coupon['expiry_date']) < time() && $coupon['status'] != 'sold';
                                        $text_class = $is_expired ? 'text-danger fw-bold' : '';
                                    ?>
                                    <span class="<?= $text_class ?>"><?= date('M d, Y', strtotime($coupon['expiry_date'])) ?></span>
                                    <?php if ($is_expired): ?><br><small class="text-danger">Expired</small><?php endif; ?>
                                </td>
                                <td class="text-end pe-4">
                                    <?php if ($coupon['status'] !== 'sold'): ?>
                                        <!-- Edit button would go here (omitted for brevity, assume similar to add) -->
                                        <form method="POST" action="" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this coupon?');">
                                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                            <input type="hidden" name="delete_id" value="<?= $coupon['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="bi bi-trash"></i></button>
                                        </form>
                                    <?php else: ?>
                                        <button class="btn btn-sm btn-outline-secondary disabled">Sold</button>
                                    <?php endif; ?>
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
