<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_role('seller');

$seller_id = $_SESSION['user_id'];

// Fetch user details
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$seller_id]);
$user = $stmt->fetch();

// Fetch ratings
$stmt = $pdo->prepare("SELECT AVG(rating) as avg_rating, COUNT(id) as review_count FROM reviews WHERE seller_id = ?");
$stmt->execute([$seller_id]);
$rating_data = $stmt->fetch();
$avg_rating = round($rating_data['avg_rating'] ?? 0, 1);
$review_count = $rating_data['review_count'];

// Handle Profile Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash_message('danger', 'Invalid CSRF token.');
    } else {
        $name = sanitize_input($_POST['name'] ?? '');
        $phone = sanitize_input($_POST['phone'] ?? '');

        if (empty($name) || empty($phone)) {
            set_flash_message('danger', 'Name and Phone are required.');
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name = ?, phone = ? WHERE id = ?");
            if ($stmt->execute([$name, $phone, $seller_id])) {
                $_SESSION['user_name'] = $name;
                set_flash_message('success', 'Profile updated successfully.');
                redirect('profile.php');
            } else {
                set_flash_message('danger', 'Failed to update profile.');
            }
        }
    }
}

// Fetch Reviews
$stmt = $pdo->prepare("
    SELECT r.*, u.name as buyer_name 
    FROM reviews r
    JOIN users u ON r.buyer_id = u.id
    WHERE r.seller_id = ?
    ORDER BY r.created_at DESC
");
$stmt->execute([$seller_id]);
$reviews = $stmt->fetchAll();

$csrf_token = generate_csrf_token();
require_once '../includes/header.php';
?>

<div class="row animate-fade-in mb-4">
    <div class="col-12">
        <h3 class="fw-bold"><i class="bi bi-person"></i> Seller Profile</h3>
    </div>
</div>

<div class="row g-4 animate-fade-in">
    <div class="col-lg-4">
        <!-- Rating Summary -->
        <div class="card glass-card border-0 mb-4 text-center">
            <div class="card-body p-4">
                <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px; font-size: 2.5rem;">
                    <?= strtoupper(substr($user['name'], 0, 1)) ?>
                </div>
                <h4 class="fw-bold mb-1"><?= htmlspecialchars($user['name']) ?></h4>
                <p class="text-muted">Seller since <?= date('M Y', strtotime($user['created_at'])) ?></p>
                
                <div class="mt-4">
                    <h1 class="display-4 fw-bold text-warning mb-0"><?= $avg_rating ?></h1>
                    <div class="fs-4">
                        <?= generate_star_rating($avg_rating) ?>
                    </div>
                    <p class="text-muted mt-2">Based on <?= $review_count ?> reviews</p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-lg-8">
        <!-- Profile Form -->
        <div class="card glass-card border-0 mb-4">
            <div class="card-header bg-transparent border-0 pt-4 pb-0">
                <h5 class="fw-bold mb-0">Update Information</h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email (Cannot be changed)</label>
                            <input type="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" disabled>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone Number</label>
                            <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone']) ?>" required>
                        </div>
                        <div class="col-12 mt-4">
                            <button type="submit" class="btn btn-primary px-4 fw-bold">Save Changes</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Reviews List -->
        <div class="card glass-card border-0">
            <div class="card-header bg-transparent border-0 pt-4 pb-0">
                <h5 class="fw-bold mb-0">Recent Reviews</h5>
            </div>
            <div class="card-body p-4">
                <?php if (empty($reviews)): ?>
                    <p class="text-muted">You haven't received any reviews yet.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush bg-transparent">
                        <?php foreach ($reviews as $review): ?>
                            <div class="list-group-item bg-transparent px-0 py-3 border-light">
                                <div class="d-flex w-100 justify-content-between mb-1">
                                    <h6 class="mb-0 fw-bold"><?= htmlspecialchars($review['buyer_name']) ?></h6>
                                    <small class="text-muted"><?= date('M d, Y', strtotime($review['created_at'])) ?></small>
                                </div>
                                <div class="mb-2">
                                    <?= generate_star_rating($review['rating']) ?>
                                </div>
                                <?php if (!empty($review['comment'])): ?>
                                    <p class="mb-0 text-muted fst-italic">"<?= htmlspecialchars($review['comment']) ?>"</p>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
