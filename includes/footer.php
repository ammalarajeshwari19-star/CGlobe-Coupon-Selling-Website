</div> <!-- End container -->

<footer class="bg-dark text-white pt-5 pb-3 mt-auto">
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-3">
                <h5><i class="bi bi-globe"></i> CGlobe</h5>
                <p class="text-muted">Buy and sell discount coupons easily and securely. Your one-stop marketplace for the best deals.</p>
            </div>
            <div class="col-md-4 mb-3">
                <h5>Quick Links</h5>
                <ul class="list-unstyled">
                    <li><a href="<?= BASE_URL ?>/index.php" class="text-decoration-none text-muted">Home</a></li>
                    <li><a href="<?= BASE_URL ?>/coupons.php" class="text-decoration-none text-muted">Browse Coupons</a></li>
                    <li><a href="<?= BASE_URL ?>/login.php" class="text-decoration-none text-muted">Login</a></li>
                    <li><a href="<?= BASE_URL ?>/register.php" class="text-decoration-none text-muted">Register</a></li>
                </ul>
            </div>
            <div class="col-md-4 mb-3">
                <h5>Contact Us</h5>
                <ul class="list-unstyled text-muted">
                    <li><i class="bi bi-envelope"></i> support@cglobe.com</li>
                    <li><i class="bi bi-telephone"></i> +1 234 567 890</li>
                </ul>
                <div class="mt-3">
                    <a href="#" class="text-white me-2"><i class="bi bi-facebook fs-4"></i></a>
                    <a href="#" class="text-white me-2"><i class="bi bi-twitter fs-4"></i></a>
                    <a href="#" class="text-white"><i class="bi bi-instagram fs-4"></i></a>
                </div>
            </div>
        </div>
        <hr class="mt-2 mb-3">
        <div class="text-center text-muted">
            <small>&copy; <?= date('Y') ?> CGlobe. All rights reserved.</small>
        </div>
    </div>
</footer>

<!-- Bootstrap JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS -->
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
