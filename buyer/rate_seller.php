<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_role('customer');

$buyer_id = $_SESSION['user_id'];
$seller_id = $_GET['seller_id'] ?? null;
$order_id = $_GET['order_id'] ?? null;

if (!$seller_id || !$order_id) {
    redirect('orders.php');
}

// Verify this buyer actually bought from this seller in this order
$stmt = $pdo->prepare("
    SELECT o.id, c.title, u.name as seller_name 
    FROM orders o
    JOIN coupons c ON o.coupon_id = c.id
    JOIN users u ON c.seller_id = u.id
    WHERE o.id = ? AND o.buyer_id = ? AND c.seller_id = ? AND o.payment_status = 'success'
");
$stmt->execute([$order_id, $buyer_id, $seller_id]);
$order = $stmt->fetch();

if (!$order) {
    set_flash_message('danger', 'Invalid rating request.');
    redirect('orders.php');
}

// Check if already rated
$stmt = $pdo->prepare("SELECT id FROM reviews WHERE seller_id = ? AND buyer_id = ?");
$stmt->execute([$seller_id, $buyer_id]);
if ($stmt->fetch()) {
    set_flash_message('info', 'You have already rated this seller.');
    redirect('orders.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash_message('danger', 'Invalid CSRF token.');
    } else {
        $rating = $_POST['rating'] ?? '';
        $comment = sanitize_input($_POST['comment'] ?? '');

        if (empty($rating) || $rating < 1 || $rating > 5) {
            set_flash_message('danger', 'Please provide a valid rating between 1 and 5.');
        } else {
            $stmt = $pdo->prepare("INSERT INTO reviews (seller_id, buyer_id, rating, comment) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$seller_id, $buyer_id, $rating, $comment])) {
                set_flash_message('success', 'Thank you! Your rating has been submitted.');
                redirect('orders.php');
            } else {
                set_flash_message('danger', 'Failed to submit rating.');
            }
        }
    }
}

$csrf_token = generate_csrf_token();
require_once '../includes/header.php';
?>

<div class="row justify-content-center animate-fade-in mt-4">
    <div class="col-md-6">
        <div class="card glass-card border-0">
            <div class="card-body p-5">
                <h3 class="fw-bold text-center mb-2">Rate Seller</h3>
                <p class="text-center text-muted mb-4">How was your experience buying <strong class="text-dark"><?= htmlspecialchars($order['title']) ?></strong> from <strong class="text-dark"><?= htmlspecialchars($order['seller_name']) ?></strong>?</p>
                
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    
                    <div class="mb-4 text-center">
                        <label class="form-label fw-bold d-block mb-3">Rating</label>
                        <div class="d-flex justify-content-center gap-3 flex-row-reverse">
                            <!-- Using flex-row-reverse for simple CSS star rating hover effect -->
                            <input type="radio" name="rating" id="star5" value="5" class="d-none">
                            <label for="star5" class="fs-1 text-warning" style="cursor: pointer;"><i class="bi bi-star-fill"></i></label>
                            
                            <input type="radio" name="rating" id="star4" value="4" class="d-none">
                            <label for="star4" class="fs-1 text-warning" style="cursor: pointer;"><i class="bi bi-star-fill"></i></label>
                            
                            <input type="radio" name="rating" id="star3" value="3" class="d-none">
                            <label for="star3" class="fs-1 text-warning" style="cursor: pointer;"><i class="bi bi-star-fill"></i></label>
                            
                            <input type="radio" name="rating" id="star2" value="2" class="d-none">
                            <label for="star2" class="fs-1 text-warning" style="cursor: pointer;"><i class="bi bi-star-fill"></i></label>
                            
                            <input type="radio" name="rating" id="star1" value="1" class="d-none" required>
                            <label for="star1" class="fs-1 text-warning" style="cursor: pointer;"><i class="bi bi-star-fill"></i></label>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Review Comment (Optional)</label>
                        <textarea name="comment" class="form-control" rows="4" placeholder="Write your feedback here..."></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">Submit Review</button>
                    <div class="text-center mt-3">
                        <a href="orders.php" class="text-muted text-decoration-none">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Basic CSS to handle star selection visually -->
<style>
    .flex-row-reverse label:hover,
    .flex-row-reverse label:hover ~ label,
    .flex-row-reverse input:checked ~ label {
        color: #ffc107 !important; /* Warning color */
    }
    .flex-row-reverse label {
        color: #e4e5e9 !important; /* Light gray */
    }
</style>

<?php require_once '../includes/footer.php'; ?>
