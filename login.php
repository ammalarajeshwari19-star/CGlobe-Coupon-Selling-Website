<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if (is_logged_in()) {
    redirect(BASE_URL . '/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Invalid CSRF token.";
    } else {
        $email = sanitize_input($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = "Please enter email and password.";
        } else {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                if ($user['status'] === 'blocked') {
                    $error = "Your account has been blocked by the administrator.";
                } else {
                    login_user($user);
                    
                    // Redirect based on role
                    if ($user['role'] === 'admin') {
                        redirect(BASE_URL . '/admin/index.php');
                    } elseif ($user['role'] === 'seller') {
                        redirect(BASE_URL . '/seller/index.php');
                    } else {
                        redirect(BASE_URL . '/buyer/index.php');
                    }
                }
            } else {
                $error = "Invalid email or password.";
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
                <h3 class="text-center mb-4 fw-bold">Login to CGlobe</h3>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                    </div>
                    
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <label class="form-label mb-0">Password</label>
                            <a href="<?= BASE_URL ?>/forgot_password.php" class="text-decoration-none small">Forgot Password?</a>
                        </div>
                        <input type="password" name="password" class="form-control mt-2" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100 mb-3">Login</button>
                    
                    <p class="text-center mb-0">Don't have an account? <a href="register.php" class="text-primary text-decoration-none fw-bold">Register here</a></p>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
