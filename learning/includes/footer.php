    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h3><?= htmlspecialchars($site_name) ?></h3>
                <p><?= htmlspecialchars($footer_about) ?></p>
                <div style="margin-top: 1rem; display: flex; gap: 1rem; font-size: 1.2rem;">
                    <a href="<?= htmlspecialchars($facebook_url) ?>" target="_blank" rel="noopener"><i class="fab fa-facebook"></i></a>
                    <a href="<?= htmlspecialchars($twitter_url) ?>" target="_blank" rel="noopener"><i class="fab fa-twitter"></i></a>
                    <a href="<?= htmlspecialchars($linkedin_url) ?>" target="_blank" rel="noopener"><i class="fab fa-linkedin"></i></a>
                    <a href="<?= htmlspecialchars($instagram_url) ?>" target="_blank" rel="noopener"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
            
            <div class="footer-section">
                <h3>Quick Links</h3>
                <a href="#courses">Courses</a>
                <a href="#categories">Categories</a>
                <a href="#testimonials">Testimonials</a>
                <a href="login.php">Login</a>
            </div>
            
            <div class="footer-section">
                <h3>Support</h3>
                <a href="#">Help Center</a>
                <a href="#">Terms of Service</a>
                <a href="#">Privacy Policy</a>
                <a href="#">Refund Policy</a>
            </div>
            
            <div class="footer-section">
                <h3>Contact</h3>
                <a href="#">Contact Us</a>
                <p><i class="fas fa-envelope"></i> <?= htmlspecialchars($contact_email) ?></p>
                <p><i class="fas fa-phone"></i> <?= htmlspecialchars($contact_phone) ?></p>
                <p><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($contact_address) ?></p>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($site_name) ?>. All rights reserved.</p>
        </div>
    </footer>

    <!-- Custom JS -->
    <script src="assets/js/main.js?v=<?= time() ?>"></script>
</body>
</html>
