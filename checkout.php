<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';
require_role('customer');

$coupon_id = $_GET['id'] ?? null;
if (!$coupon_id) {
    redirect(BASE_URL . '/coupons.php');
}

$stmt = $pdo->prepare("
    SELECT c.*, p.name as platform_name, cat.name as category_name 
    FROM coupons c
    JOIN platforms p ON c.platform_id = p.id
    JOIN categories cat ON c.category_id = cat.id
    WHERE c.id = ? AND c.status = 'approved'
");
$stmt->execute([$coupon_id]);
$coupon = $stmt->fetch();

if (!$coupon) {
    set_flash_message('danger', 'Coupon not found or unavailable.');
    redirect(BASE_URL . '/coupons.php');
}

$csrf_token = generate_csrf_token();
require_once 'includes/header.php';
?>

<div class="row justify-content-center animate-fade-in mt-4">
    <div class="col-lg-8">
        <h3 class="fw-bold mb-4">Checkout</h3>
        
        <div class="row g-4">
            <!-- Order Summary -->
            <div class="col-md-5 order-md-2">
                <div class="card glass-card border-0 mb-4">
                    <div class="card-header bg-transparent border-0 pt-4 pb-0">
                        <h5 class="fw-bold mb-0">Order Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">Item:</span>
                            <span class="fw-bold text-end" style="max-width: 200px;"><?= htmlspecialchars($coupon['title']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">Platform:</span>
                            <span class="badge bg-primary"><?= htmlspecialchars($coupon['platform_name']) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-3">
                            <span class="text-muted">Original Value:</span>
                            <span class="text-decoration-line-through text-muted">₹<?= number_format($coupon['original_value'], 2) ?></span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="fw-bold fs-5">Total to Pay:</span>
                            <span class="fw-bold fs-3 text-success">₹<?= number_format($coupon['selling_price'], 2) ?></span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Payment Gateway Simulator -->
            <div class="col-md-7 order-md-1">
                <div class="card glass-card border-0">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-4"><i class="bi bi-shield-lock text-success"></i> Secure Payment (Simulation)</h5>
                        
                        <form method="POST" action="process_payment.php">
                            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                            <input type="hidden" name="coupon_id" value="<?= $coupon['id'] ?>">
                            <input type="hidden" name="amount" value="<?= $coupon['selling_price'] ?>">
                            
                            <!-- Payment Methods -->
                            <div class="mb-4">
                                <label class="form-label fw-semibold">Select Payment Method</label>
                                
                                <div class="form-check custom-radio mb-3 border p-3 rounded">
                                    <input class="form-check-input mt-1" type="radio" name="payment_method" id="methodUPI" value="UPI" checked data-bs-toggle="collapse" data-bs-target="#upiDetails">
                                    <label class="form-check-label d-flex justify-content-between" for="methodUPI">
                                        <span><i class="bi bi-phone"></i> UPI (GPay, PhonePe, Paytm)</span>
                                    </label>
                                </div>
                                <div class="collapse show mb-3 ps-4 pe-2" id="upiDetails">
                                    <input type="text" class="form-control" placeholder="Enter UPI ID (e.g., name@okicici)" required>
                                </div>
                                
                                <div class="form-check custom-radio mb-3 border p-3 rounded">
                                    <input class="form-check-input mt-1" type="radio" name="payment_method" id="methodCard" value="Card" data-bs-toggle="collapse" data-bs-target="#cardDetails">
                                    <label class="form-check-label d-flex justify-content-between" for="methodCard">
                                        <span><i class="bi bi-credit-card"></i> Credit / Debit Card</span>
                                    </label>
                                </div>
                                <div class="collapse mb-3 ps-4 pe-2" id="cardDetails">
                                    <div class="row g-2">
                                        <div class="col-12">
                                            <input type="text" class="form-control" placeholder="Card Number (e.g., 4111 1111 1111 1111)">
                                        </div>
                                        <div class="col-6">
                                            <input type="text" class="form-control" placeholder="MM/YY">
                                        </div>
                                        <div class="col-6">
                                            <input type="text" class="form-control" placeholder="CVV">
                                        </div>
                                        <div class="col-12">
                                            <input type="text" class="form-control" placeholder="Name on Card">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-check custom-radio border p-3 rounded">
                                    <input class="form-check-input mt-1" type="radio" name="payment_method" id="methodNetBanking" value="NetBanking">
                                    <label class="form-check-label d-flex justify-content-between" for="methodNetBanking">
                                        <span><i class="bi bi-bank"></i> Net Banking</span>
                                    </label>
                                </div>
                            </div>
                            
                            <div class="alert alert-info py-2">
                                <i class="bi bi-info-circle"></i> This is a mock payment gateway. Clicking "Pay Now" will simulate a successful transaction.
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100 py-3 fw-bold fs-5">Pay ₹<?= number_format($coupon['selling_price'], 2) ?></button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Simple toggle logic for accordions
    document.querySelectorAll('input[name="payment_method"]').forEach((elem) => {
        elem.addEventListener("change", function(event) {
            document.getElementById("upiDetails").classList.remove("show");
            document.getElementById("cardDetails").classList.remove("show");
            if (event.target.value === "UPI") {
                document.getElementById("upiDetails").classList.add("show");
            } else if (event.target.value === "Card") {
                document.getElementById("cardDetails").classList.add("show");
            }
        });
    });
</script>

<?php require_once 'includes/footer.php'; ?>
