<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_role('admin');

// Handle Add Platform
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_platform'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash_message('danger', 'Invalid CSRF token.');
    } else {
        $name = sanitize_input($_POST['platform_name'] ?? '');
        if (!empty($name)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO platforms (name) VALUES (?)");
                $stmt->execute([$name]);
                set_flash_message('success', 'Platform added successfully.');
            } catch (PDOException $e) {
                set_flash_message('danger', 'Platform name already exists or invalid.');
            }
        }
        redirect('settings.php');
    }
}

// Handle Add Category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash_message('danger', 'Invalid CSRF token.');
    } else {
        $name = sanitize_input($_POST['category_name'] ?? '');
        if (!empty($name)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
                $stmt->execute([$name]);
                set_flash_message('success', 'Category added successfully.');
            } catch (PDOException $e) {
                set_flash_message('danger', 'Category name already exists or invalid.');
            }
        }
        redirect('settings.php');
    }
}

$platforms = $pdo->query("SELECT * FROM platforms ORDER BY name")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$csrf_token = generate_csrf_token();
require_once '../includes/header.php';
?>

<div class="row animate-fade-in mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <h3 class="fw-bold"><i class="bi bi-gear"></i> System Settings</h3>
        <a href="index.php" class="btn btn-outline-secondary">Back to Dashboard</a>
    </div>
</div>

<div class="row g-4 animate-fade-in">
    <div class="col-md-6">
        <div class="card glass-card border-0">
            <div class="card-header bg-transparent border-0 pt-4 pb-0">
                <h5 class="fw-bold mb-0">Manage Platforms</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" class="mb-4">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <div class="input-group">
                        <input type="text" name="platform_name" class="form-control" placeholder="New Platform Name" required>
                        <button class="btn btn-primary" type="submit" name="add_platform">Add</button>
                    </div>
                </form>
                
                <ul class="list-group list-group-flush bg-transparent">
                    <?php foreach ($platforms as $p): ?>
                        <li class="list-group-item bg-transparent px-0 border-light d-flex justify-content-between align-items-center">
                            <?= htmlspecialchars($p['name']) ?>
                            <!-- Delete functionality omitted for brevity, but could be added here -->
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
    
    <div class="col-md-6">
        <div class="card glass-card border-0">
            <div class="card-header bg-transparent border-0 pt-4 pb-0">
                <h5 class="fw-bold mb-0">Manage Categories</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="" class="mb-4">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    <div class="input-group">
                        <input type="text" name="category_name" class="form-control" placeholder="New Category Name" required>
                        <button class="btn btn-success" type="submit" name="add_category">Add</button>
                    </div>
                </form>
                
                <ul class="list-group list-group-flush bg-transparent">
                    <?php foreach ($categories as $c): ?>
                        <li class="list-group-item bg-transparent px-0 border-light d-flex justify-content-between align-items-center">
                            <?= htmlspecialchars($c['name']) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
