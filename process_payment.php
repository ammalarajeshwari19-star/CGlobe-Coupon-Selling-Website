<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_role('customer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/index.php');
}

if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    set_flash_message('danger', 'Invalid CSRF token.');
    redirect(BASE_URL . '/checkout.php?id=' . ($_POST['coupon_id'] ?? ''));
}

$buyer_id = $_SESSION['user_id'];
$coupon_id = $_POST['coupon_id'] ?? null;
$amount = $_POST['amount'] ?? null;

if (!$coupon_id || !$amount) {
    set_flash_message('danger', 'Invalid payment details.');
    redirect(BASE_URL . '/coupons.php');
}

// Ensure coupon is still valid and not already sold
$stmt = $pdo->prepare("SELECT id, status, selling_price FROM coupons WHERE id = ? FOR UPDATE");
$stmt->execute([$coupon_id]);
$coupon = $stmt->fetch();

if (!$coupon || $coupon['status'] !== 'approved' || $coupon['selling_price'] != $amount) {
    set_flash_message('danger', 'This coupon is no longer available or price has changed.');
    redirect(BASE_URL . '/coupons.php');
}

// Simulate processing time
sleep(1);

try {
    $pdo->beginTransaction();

    // Create Order
    $stmt = $pdo->prepare("INSERT INTO orders (buyer_id, coupon_id, payment_status) VALUES (?, ?, 'success')");
    $stmt->execute([$buyer_id, $coupon_id]);
    $order_id = $pdo->lastInsertId();

    // Update Coupon Status
    $stmt = $pdo->prepare("UPDATE coupons SET status = 'sold' WHERE id = ?");
    $stmt->execute([$coupon_id]);

    $pdo->commit();

    set_flash_message('success', 'Payment successful! Order confirmed.');
    redirect(BASE_URL . "/payment_success.php?order_id=$order_id");

} catch (Exception $e) {
    $pdo->rollBack();
    set_flash_message('danger', 'Payment failed due to an internal error.');
    redirect(BASE_URL . '/checkout.php?id=' . $coupon_id);
}
?>
