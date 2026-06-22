<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_role('seller');

$seller_id = $_SESSION['user_id'];
$errors = [];

// Fetch categories and platforms
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
$platforms = $pdo->query("SELECT * FROM platforms")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $errors[] = "Invalid CSRF token.";
    } else {
        $title = sanitize_input($_POST['title'] ?? '');
        $description = sanitize_input($_POST['description'] ?? '');
        $code = sanitize_input($_POST['code'] ?? '');
        $category_id = $_POST['category_id'] ?? '';
        $platform_id = $_POST['platform_id'] ?? '';
        $original_value = $_POST['original_value'] ?? '';
        $selling_price = $_POST['selling_price'] ?? '';
        $expiry_date = $_POST['expiry_date'] ?? '';
        
        if (empty($title) || empty($code) || empty($category_id) || empty($platform_id) || empty($original_value) || empty($selling_price) || empty($expiry_date)) {
            $errors[] = "All required fields must be filled.";
        }
        
        if ($original_value <= 0 || $selling_price <= 0) {
            $errors[] = "Prices must be greater than 0.";
        }
        
        if ($selling_price >= $original_value) {
            $errors[] = "Selling price must be less than the original value.";
        }
        
        if (strtotime($expiry_date) < time()) {
            $errors[] = "Expiry date cannot be in the past.";
        }

        // Image Upload
        $image_name = null;
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
            $file_type = mime_content_type($_FILES['image']['tmp_name']);
            $file_size = $_FILES['image']['size'];
            
            if (!in_array($file_type, $allowed_types)) {
                $errors[] = "Invalid image format. Only JPG, JPEG, and PNG are allowed.";
            } elseif ($file_size > 2 * 1024 * 1024) { // 2MB
                $errors[] = "Image size must be less than 2MB.";
            } else {
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $image_name = uniqid('coupon_') . '.' . $ext;
                $upload_path = '../uploads/' . $image_name;
                if (!move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $errors[] = "Failed to upload image.";
                }
            }
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare("
                INSERT INTO coupons (seller_id, title, description, code, category_id, platform_id, original_value, selling_price, expiry_date, image, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')
            ");
            if ($stmt->execute([$seller_id, $title, $description, $code, $category_id, $platform_id, $original_value, $selling_price, $expiry_date, $image_name])) {
                set_flash_message('success', 'Coupon submitted successfully! Waiting for admin approval.');
                redirect('manage_coupons.php');
            } else {
                $errors[] = "Failed to submit coupon.";
            }
        }
    }
}

$csrf_token = generate_csrf_token();
require_once '../includes/header.php';
?>

<div class="row justify-content-center animate-fade-in mb-5">
    <div class="col-lg-8">
        <div class="card glass-card border-0">
            <div class="card-header bg-transparent border-0 pt-4 pb-0">
                <h4 class="fw-bold"><i class="bi bi-plus-circle"></i> Sell a New Coupon</h4>
            </div>
            <div class="card-body p-4">
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?= htmlspecialchars($error) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Coupon Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" required placeholder="e.g., Flat ₹500 off on Myntra">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Coupon Code (Hidden until purchased) <span class="text-danger">*</span></label>
                            <input type="text" name="code" class="form-control" required placeholder="e.g., SAVE500">
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Platform <span class="text-danger">*</span></label>
                            <select name="platform_id" class="form-select" required>
                                <option value="">Select Platform</option>
                                <?php foreach ($platforms as $p): ?>
                                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-6">
                            <label class="form-label">Category <span class="text-danger">*</span></label>
                            <select name="category_id" class="form-select" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Original Value (₹) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="original_value" class="form-control" required>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Selling Price (₹) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="selling_price" class="form-control" required>
                        </div>
                        
                        <div class="col-md-4">
                            <label class="form-label">Expiry Date <span class="text-danger">*</span></label>
                            <input type="date" name="expiry_date" class="form-control" required>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label">Description / Terms & Conditions</label>
                            <textarea name="description" class="form-control" rows="4" placeholder="Any specific terms of use..."></textarea>
                        </div>
                        
                        <div class="col-12">
                            <label class="form-label">Coupon Image (Optional)</label>
                            <input type="file" name="image" class="form-control" accept="image/jpeg, image/png, image/jpg">
                            <small class="text-muted">Max size: 2MB. Format: JPG, PNG.</small>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary px-4 py-2 fw-bold">Submit for Approval</button>
                        <a href="index.php" class="btn btn-outline-secondary ms-2">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
