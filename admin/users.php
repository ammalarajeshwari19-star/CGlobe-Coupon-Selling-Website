<?php
require_once '../includes/db.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_role('admin');

// Handle Actions (Block, Unblock, Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash_message('danger', 'Invalid CSRF token.');
    } else {
        $user_id = $_POST['user_id'] ?? null;
        $action = $_POST['action'] ?? null;
        
        if ($user_id && $action) {
            // Prevent admin from deleting/blocking themselves
            if ($user_id == $_SESSION['user_id']) {
                set_flash_message('warning', 'You cannot perform this action on your own account.');
            } else {
                if ($action === 'block') {
                    $stmt = $pdo->prepare("UPDATE users SET status = 'blocked' WHERE id = ?");
                    $stmt->execute([$user_id]);
                    set_flash_message('success', 'User blocked successfully.');
                } elseif ($action === 'unblock') {
                    $stmt = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?");
                    $stmt->execute([$user_id]);
                    set_flash_message('success', 'User unblocked successfully.');
                } elseif ($action === 'delete') {
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
                    $stmt->execute([$user_id]);
                    set_flash_message('success', 'User deleted successfully.');
                }
            }
        }
        redirect('users.php');
    }
}

// Fetch Users
$stmt = $pdo->query("SELECT * FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll();

$csrf_token = generate_csrf_token();
require_once '../includes/header.php';
?>

<div class="row animate-fade-in mb-4">
    <div class="col-12 d-flex justify-content-between align-items-center">
        <h3 class="fw-bold"><i class="bi bi-people"></i> Manage Users</h3>
        <a href="index.php" class="btn btn-outline-secondary">Back to Dashboard</a>
    </div>
</div>

<div class="card glass-card border-0 animate-fade-in">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td class="ps-4 fw-bold"><?= htmlspecialchars($u['name']) ?>
                                <?php if ($u['id'] == $_SESSION['user_id']) echo '<span class="badge bg-primary ms-1">You</span>'; ?>
                            </td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td>
                                <?php 
                                    $role_badge = 'secondary';
                                    if ($u['role'] == 'admin') $role_badge = 'danger';
                                    if ($u['role'] == 'seller') $role_badge = 'primary';
                                    if ($u['role'] == 'customer') $role_badge = 'success';
                                ?>
                                <span class="badge bg-<?= $role_badge ?> text-uppercase"><?= $u['role'] ?></span>
                            </td>
                            <td>
                                <?php if ($u['status'] === 'active'): ?>
                                    <span class="badge bg-success"><i class="bi bi-check-circle"></i> Active</span>
                                <?php else: ?>
                                    <span class="badge bg-danger"><i class="bi bi-slash-circle"></i> Blocked</span>
                                <?php endif; ?>
                            </td>
                            <td><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                            <td class="text-end pe-4">
                                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                    <form method="POST" action="" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                        <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                                        
                                        <?php if ($u['status'] === 'active'): ?>
                                            <button type="submit" name="action" value="block" class="btn btn-sm btn-outline-warning" title="Block User" onclick="return confirm('Are you sure you want to block this user?');"><i class="bi bi-slash-circle"></i></button>
                                        <?php else: ?>
                                            <button type="submit" name="action" value="unblock" class="btn btn-sm btn-outline-success" title="Unblock User"><i class="bi bi-check-circle"></i></button>
                                        <?php endif; ?>
                                        
                                        <button type="submit" name="action" value="delete" class="btn btn-sm btn-outline-danger" title="Delete User" onclick="return confirm('Are you sure you want to completely delete this user and all associated data? This cannot be undone.');"><i class="bi bi-trash"></i></button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
