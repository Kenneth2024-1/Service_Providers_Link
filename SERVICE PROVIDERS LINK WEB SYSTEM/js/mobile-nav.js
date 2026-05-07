// Enhanced Mobile Navigation & Touch Handler for Admin Panel
document.addEventListener('DOMContentLoaded', function() {
    // Apply touch enhancements on load AND resize
    function applyTouchEnhancements() {
        // Universal touch targets
        document.querySelectorAll('.btn, button, .nav-link, label, .form-check-label, input[type="checkbox"], input[type="radio"]').forEach(el => {
            el.style.minHeight = '48px';
            el.style.minWidth = '48px';
            el.style.lineHeight = '1.4';
            el.style.display = 'inline-flex';
            el.style.alignItems = 'center';
            el.style.justifyContent = 'center';
        });
        
        // Prevent iOS zoom on inputs
        document.querySelectorAll('input[type="text"], input[type="email"], input[type="tel"], input[type="number"], input[type="password"]').forEach(input => {
            input.setAttribute('inputmode', 'text');
            input.setAttribute('maxLength', '255');
            input.style.fontSize = '16px';
        });
    }
    
    applyTouchEnhancements();
    
    // Re-apply on resize/orientation change
    let resizeTimer;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(applyTouchEnhancements, 250);
    });
    window.addEventListener('orientationchange', applyTouchEnhancements);

    // Enhanced Admin Sidebar Toggle
    const adminToggle = document.getElementById('adminSidebarToggle');
    if (adminToggle) {
        adminToggle.addEventListener('click', function() {
            const sidebar = document.querySelector('.vertical-navbar');
            const overlay = document.querySelector('.admin-overlay') || document.createElement('div');
            
            if (!overlay.classList.contains('admin-overlay')) {
                overlay.className = 'admin-overlay';
                document.body.appendChild(overlay);
            }
            
            sidebar?.classList.toggle('active');
            overlay.classList.toggle('active');
        });
    }

    // Close sidebar when clicking overlay
    document.addEventListener('click', function(e) {
        const overlay = document.querySelector('.admin-overlay');
        const sidebar = document.querySelector('.vertical-navbar');
        
        if (e.target.matches('.admin-overlay, .admin-overlay *')) {
            sidebar?.classList.remove('active');
            overlay?.classList.remove('active');
        }
    });

    // Escape key closes sidebar
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelector('.vertical-navbar')?.classList.remove('active');
            document.querySelector('.admin-overlay')?.classList.remove('active');
        }
    });

    // Swipe to close sidebar on mobile
    let startX = 0;
    document.addEventListener('touchstart', function(e) {
        startX = e.touches[0].clientX;
    }, { passive: true });
    
    document.addEventListener('touchend', function(e) {
        if (!startX) return;
        const endX = e.changedTouches[0].clientX;
        const diffX = startX - endX;
        
        if (diffX > 50) { // Swipe left
            document.querySelector('.vertical-navbar')?.classList.remove('active');
            document.querySelector('.admin-overlay')?.classList.remove('active');
        }
        startX = 0;
    }, { passive: true });

    // Existing collapse toggles
    const togglers = document.querySelectorAll('[data-bs-toggle="collapse"]:not([data-bs-target="#mobileAdminNav"])');
    togglers.forEach(toggler => {
        toggler.addEventListener('click', function(e) {
            const target = document.querySelector(this.getAttribute('data-bs-target'));
            if (target) {
                // Bootstrap collapse handling
                const bsCollapse = new bootstrap.Collapse(target, {
                    toggle: true
                });
            }
        });
    });
});

