<!-- Footer -->
<footer class="mt-5 pt-5 pb-4">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 col-md-6 mb-4 mb-lg-0">
                <h5>Event Management</h5>
                <p>We provide premium event management services for all types of occasions. Make your special moments memorable with our professional services.</p>
                <div class="social-links">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-linkedin-in"></i></a>
                </div>
            </div>
            <div class="col-lg-4 col-md-6 mb-4 mb-lg-0">
                <h5>Quick Links</h5>
                <ul class="list-unstyled">
                    <li><a href="<?php echo isset($is_admin_page) && $is_admin_page ? '../index.php' : 'index.php'; ?>" class="text-decoration-none text-white-50">Home</a></li>
                    <li><a href="<?php echo isset($is_admin_page) && $is_admin_page ? '../events.php' : 'events.php'; ?>" class="text-decoration-none text-white-50">Events</a></li>
                    <li><a href="<?php echo isset($is_admin_page) && $is_admin_page ? '../about.php' : 'about.php'; ?>" class="text-decoration-none text-white-50">About Us</a></li>
                    <li><a href="<?php echo isset($is_admin_page) && $is_admin_page ? '../contact.php' : 'contact.php'; ?>" class="text-decoration-none text-white-50">Contact Us</a></li>
                </ul>
            </div>
            <div class="col-lg-4 col-md-6">
                <h5>Contact Us</h5>
                <ul class="list-unstyled">
                    <li class="text-white-50"><i class="fas fa-map-marker-alt mr-2"></i> 123 Event Street, City Name</li>
                    <li class="text-white-50"><i class="fas fa-phone mr-2"></i> +1 234 567 8900</li>
                    <li class="text-white-50"><i class="fas fa-envelope mr-2"></i> info@eventmanagement.com</li>
                </ul>
            </div>
        </div>
        <div class="row mt-3">
            <div class="col-12 text-center text-white-50">
                <p>© <?php echo date('Y'); ?> Event Management System. All rights reserved.</p>
            </div>
        </div>
    </div>
</footer>

<!-- Bootstrap JS Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

<!-- Custom JS -->
<script src="<?php echo isset($is_admin_page) && $is_admin_page ? '../js/script.js' : 'js/script.js'; ?>"></script>

<!-- Auto hide toast notification after 5 seconds -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    var toastElList = [].slice.call(document.querySelectorAll('.toast'));
    var toastList = toastElList.map(function(toastEl) {
        var toast = new bootstrap.Toast(toastEl, {
            autohide: true,
            delay: 5000
        });
        toast.show();
        return toast;
    });
});
</script>
</body>
</html>