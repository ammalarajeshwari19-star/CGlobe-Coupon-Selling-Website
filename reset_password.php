<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if (is_logged_in()) {
    redirect(BASE_URL . '/index.php');
}

$token = $_GET['token'] ?? '';
$error = '';
$success = false;

if (empty($token)) {
    redirect(BASE_URL . '/login.php');
}

// Verify token
$stmt = $pdo->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expiry > NOW()");
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    set_flash_message('danger', 'Invalid or expired password reset link.');
    redirect(BASE_URL . '/forgot_password.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Invalid CSRF token.";
    } else {
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (empty($password) || empty($confirm_password)) {
            $error = "All fields are required.";
        } elseif ($password !== $confirm_password) {
            $error = "Passwords do not match.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expiry = NULL WHERE id = ?");
            if ($stmt->execute([$hashed_password, $user['id']])) {
                $success = true;
                set_flash_message('success', 'Your password has been reset successfully. You can now login.');
                redirect(BASE_URL . '/login.php');
            } else {
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}

$csrf_token = generate_csrf_token();
require_once 'includes/header.php';
?>

<div class="row justify-content-center animate-fade-in mt-5">
    <div class="col-md-5">
        <div class="card glass-card">
            <div class="card-body p-5">
                <h3 class="text-center mb-4 fw-bold">Reset Password</h3>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 mb-3">Reset Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
