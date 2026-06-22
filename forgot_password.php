<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

if (is_logged_in()) {
    redirect(BASE_URL . '/index.php');
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Invalid CSRF token.";
    } else {
        $email = sanitize_input($_POST['email'] ?? '');

        if (empty($email)) {
            $error = "Please enter your email.";
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user) {
                $token = bin2hex(random_bytes(50));
                // token expiry (1 hour)
                $expiry = date('Y-m-d H:i:s', time() + 3600);
                
                $stmt = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expiry = ? WHERE id = ?");
                $stmt->execute([$token, $expiry, $user['id']]);
                
                // Simulation of email sending
                $reset_link = "http://" . $_SERVER['HTTP_HOST'] . BASE_URL . "/reset_password.php?token=" . $token;
                
                // In a real application, you would use mail() or PHPMailer here.
                // For simulation, we'll just display it as a success message.
                $message = "Email sent successfully! (Simulation) <br> <a href='$reset_link' class='alert-link'>Click here to reset your password</a>";
            } else {
                // To prevent email enumeration, we show the same message even if email doesn't exist
                $message = "If an account with that email exists, a password reset link has been sent.";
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
                <h3 class="text-center mb-4 fw-bold">Forgot Password</h3>
                <p class="text-muted text-center">Enter your email address and we'll send you a link to reset your password.</p>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>
                
                <?php if ($message): ?>
                    <div class="alert alert-success"><?= $message ?></div>
                <?php else: ?>
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                        
                        <div class="mb-4">
                            <label class="form-label">Email Address</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 mb-3">Send Reset Link</button>
                    </form>
                <?php endif; ?>
                
                <p class="text-center mb-0"><a href="login.php" class="text-primary text-decoration-none fw-bold">Back to Login</a></p>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
