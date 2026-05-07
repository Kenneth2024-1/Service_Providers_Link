<?php
$isAdminPage = strpos($_SERVER['REQUEST_URI'], 'admin_panel') !== false;
$isClientPage = strpos($_SERVER['REQUEST_URI'], '/client/') !== false;
$isProviderPage = strpos($_SERVER['REQUEST_URI'], '/provider/') !== false;
$isDashboardArea = $isAdminPage || $isClientPage || $isProviderPage;
$footerClass = $isDashboardArea ? 'compact-footer dashboard-footer w-100' : 'compact-footer w-100';
?>

<?php if ($isClientPage || $isProviderPage): ?>
    </div><!-- End of role sidebar main-content -->
<?php elseif ($isAdminPage): ?>
    </div><!-- End of admin sidebar main-content -->
<?php endif; ?>
</main>

<footer class="<?= $footerClass ?>" role="contentinfo" style="background: linear-gradient(135deg, #2e1b4e, #5a3d8c); color: white; margin-top: auto; box-sizing: border-box;">
    <div class="container-fluid g-0 footer-shell" style="color: white;">
        <div class="row g-4 py-5 px-3">
            <!-- Column 1: About -->
            <div class="col-lg-3 col-md-6 footer-col">
                <div class="footer-info">
                    <h5 class="footer-title text-white fw-bold">SERVICE PROVIDERS LINK</h5>
                    <p class="footer-text text-white small" style="color: white;">
                        Connecting you with trusted professionals for all your service needs. 
                        We simplify finding the right expert for your project.
                    </p>
                    <div class="social-links mt-3">
                        <a href="#" aria-label="Facebook" class="text-white me-3 text-decoration-none" style="color: white;"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" aria-label="Twitter" class="text-white me-3 text-decoration-none" style="color: white;"><i class="fab fa-twitter"></i></a>
                        <a href="#" aria-label="Instagram" class="text-white me-3 text-decoration-none" style="color: white;"><i class="fab fa-instagram"></i></a>
                        <a href="#" aria-label="LinkedIn" class="text-white text-decoration-none" style="color: white;"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
            </div>

            <!-- Column 2: Quick Links -->
            <div class="col-lg-3 col-md-6 footer-col">
                <h5 class="footer-title text-white fw-bold mb-3">Quick Links</h5>
                <ul class="footer-links list-unstyled">
                    <li class="mb-2"><a href="<?= BASE_URL ?>index.php" class="text-white small text-decoration-none" style="color: white;">Home</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>about.php" class="text-white small text-decoration-none" style="color: white;">About Us</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>services.php" class="text-white small text-decoration-none" style="color: white;">Services</a></li>
                    <li class="mb-2"><a href="<?= BASE_URL ?>contact.php" class="text-white small text-decoration-none" style="color: white;">Contact</a></li>
                    <li><a href="#" class="text-white small text-decoration-none" style="color: white;">Privacy Policy</a></li>
                </ul>
            </div>

            <!-- Column 3: Popular Services -->
            <div class="col-lg-3 col-md-6 footer-col">
                <h5 class="footer-title text-white fw-bold mb-3">Popular Services</h5>
                <ul class="footer-links list-unstyled">
                    <li class="mb-2"><a href="#" class="text-white small text-decoration-none" style="color: white;">Home & Property Services</a></li>
                    <li class="mb-2"><a href="#" class="text-white small text-decoration-none" style="color: white;">Event & Personal Services</a></li>
                    <li class="mb-2"><a href="#" class="text-white small text-decoration-none" style="color: white;">Moving & Logistics</a></li>
                    <li class="mb-2"><a href="#" class="text-white small text-decoration-none" style="color: white;">Technical & IT Services</a></li>
                    <li><a href="#" class="text-white small text-decoration-none" style="color: white;">Automotive</a></li>
                </ul>
            </div>

            <!-- Column 4: Contact & Newsletter -->
            <div class="col-lg-3 col-md-6 footer-col">
                <h5 class="footer-title text-white fw-bold mb-3">Get in Touch</h5>
                <div class="contact-details">
                    <p class="small text-white mb-2" style="color: white;"><i class="fas fa-envelope me-2"></i>info@serviceproviderslink.com</p>
                    <p class="small text-white mb-2" style="color: white;"><i class="fas fa-phone-alt me-2"></i>+254 115 441928</p>
                    <p class="small text-white mb-3" style="color: white;"><i class="fas fa-map-marker-alt me-2"></i>Nairobi, Kenya</p>
                </div>
                <div class="newsletter">
                    <h6 class="newsletter-title text-white mb-2 small fw-bold" style="color: white;">Subscribe for Updates</h6>
                    <form action="#" method="post" class="newsletter-form d-flex gap-2">
                        <input type="email" class="form-control form-control-sm" placeholder="Your email" required aria-label="Newsletter email">
                        <button class="btn btn-success btn-sm" type="submit"><i class="fas fa-check"></i></button>
                    </form>
                </div>
            </div>
        </div>

        <div class="copyright py-3 text-center border-top" style="border-color: rgba(255,255,255,0.2) !important; color: white;">
            <p class="mb-0 small" style="color: white;">&copy; 2026 Service Providers Link. All rights reserved. 
                <a href="#" class="text-decoration-none ms-2" style="color: #ffffff;">Accessibility</a>
            </p>
        </div>
    </div>
</footer>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<style>
    .dashboard-footer {
        width: calc(100% - 280px) !important;
        margin-left: 280px !important;
        max-width: calc(100vw - 280px);
        flex-shrink: 0;
    }

    .dashboard-footer .footer-shell {
        max-width: 100%;
        overflow-x: hidden;
    }

    @media (max-width: 991.98px) {
        .dashboard-footer {
            width: 100% !important;
            max-width: 100% !important;
            margin-left: 0 !important;
        }
    }

    @media (max-width: 576px) {
        .dashboard-footer .row {
            margin-left: 0;
            margin-right: 0;
        }
    }
</style>

<script>
    // Ensure mobile menu closes and maintains responsiveness
    document.querySelectorAll('[data-bs-toggle="collapse"]').forEach(button => {
        button.addEventListener('click', function() {
            const target = this.getAttribute('data-bs-target');
            if (target) {
                const collapse = document.querySelector(target);
                if (collapse && !collapse.classList.contains('show')) {
                    collapse.classList.add('show');
                } else if (collapse) {
                    collapse.classList.remove('show');
                }
            }
        });
    });
    
    // Handle mobile responsive nav transition
    window.addEventListener('resize', function() {
        if (window.innerWidth >= 992) {
            const mobileNavs = document.querySelectorAll('[id*="mobile"]');
            mobileNavs.forEach(nav => {
                nav.classList.remove('show');
            });
        }
    });
</script>
</body>
</html>
