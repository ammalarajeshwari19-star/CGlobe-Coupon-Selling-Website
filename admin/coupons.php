<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash_message('danger', 'Invalid CSRF token.');
    } else {
        $coupon_id = $_POST['coupon_id'] ?? null;
        $action = $_POST['action'] ?? null;
        
        if ($coupon_id && $action) {
            if ($action === 'approve') {
                $stmt = $pdo->prepare("UPDATE coupons SET status = 'approved' WHERE id = ?");
                $stmt->execute([$coupon_id]);
                set_flash_message('success', 'Coupon approved successfully.');
            } elseif ($action === 'reject') {
                $stmt = $pdo->prepare("UPDATE coupons SET status = 'rejected' WHERE id = ?");
                $stmt->execute([$coupon_id]);
                set_flash_message('warning', 'Coupon rejected.');
            } elseif ($action === 'delete') {
                $stmt = $pdo->prepare("DELETE FROM coupons WHERE id = ?");
                $stmt->execute([$coupon_id]);
                set_flash_message('success', 'Coupon deleted successfully.');
            }
        }
        redirect('coupons.php');
    }
}

// Fetch all coupons
$stmt = $pdo->query("
    SELECT c.*, p.name as platform_name, cat.name as category_name, u.name as seller_name
    FROM coupons c
    JOIN platforms p ON c.platform_id = p.id
    JOIN categories cat ON c.category_id = cat.id
    JOIN users u ON c.seller_id = u.id
    ORDER BY c.status = 'pending' DESC, c.created_at DESC
");
$coupons = $stmt->fetchAll();

$csrf_token = generate_csrf_token();
require_once '../includes/header.php';
?>

<div class="row animate-fade-in mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <h3 class="fw-bold"><i class="bi bi-tags"></i> Manage Coupons</h3>
        <a href="index.php" class="btn btn-outline-secondary">Back to Dashboard</a>
    </div>
</div>

<div class="card glass-card border-0 animate-fade-in">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Coupon</th>
                        <th>Seller</th>
                        <th>Platform</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($coupons)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">No coupons found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($coupons as $coupon): ?>
                            <tr class="<?= $coupon['status'] == 'pending' ? 'table-warning bg-opacity-10' : '' ?>">
                                <td class="ps-4">
                                    <div class="fw-bold text-truncate" style="max-width: 200px;" title="<?= htmlspecialchars($coupon['title']) ?>"><?= htmlspecialchars($coupon['title']) ?></div>
                                    <small class="text-muted"><?= htmlspecialchars($coupon['code']) ?> | Exp: <?= date('M d, y', strtotime($coupon['expiry_date'])) ?></small>
                                </td>
                                <td><?= htmlspecialchars($coupon['seller_name']) ?></td>
                                <td><?= htmlspecialchars($coupon['platform_name']) ?></td>
                                <td>
                                    <span class="fw-bold text-success">₹<?= number_format($coupon['selling_price'], 2) ?></span><br>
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
                                <td class="text-end pe-4">
                                    <form method="POST" action="" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                        <input type="hidden" name="coupon_id" value="<?= $coupon['id'] ?>">
                                        
                                        <?php if ($coupon['status'] == 'pending'): ?>
                                            <button type="submit" name="action" value="approve" class="btn btn-sm btn-success" title="Approve"><i class="bi bi-check-lg"></i></button>
                                            <button type="submit" name="action" value="reject" class="btn btn-sm btn-warning" title="Reject"><i class="bi bi-x-lg"></i></button>
                                        <?php endif; ?>
                                        
                                        <a href="../coupon_details.php?id=<?= $coupon['id'] ?>" class="btn btn-sm btn-outline-primary" title="View"><i class="bi bi-eye"></i></a>
                                        <button type="submit" name="action" value="delete" class="btn btn-sm btn-outline-danger" title="Delete" onclick="return confirm('Are you sure you want to completely delete this coupon?');"><i class="bi bi-trash"></i></button>
                                    </form>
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
