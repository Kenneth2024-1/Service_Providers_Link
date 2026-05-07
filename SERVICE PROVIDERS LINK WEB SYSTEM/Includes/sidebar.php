<?php
// Admin sidebar navigation
$current_page = basename($_SERVER['PHP_SELF']);
?>

<!-- Vertical Navigation Sidebar -->
<nav class="vertical-navbar d-none d-lg-block" id="adminSidebar">
    <div class="navbar-brand mb-4 px-3">
        <i class="fas fa-cog me-2"></i>
        Admin Panel
    </div>

    <!-- Admin Info Section -->
    <div class="admin-info px-3 pb-3 mb-3 border-bottom" style="border-color: rgba(255,255,255,0.2) !important;">
        <p class="small text-white-50 mb-2">Logged in as</p>
        <p class="text-white fw-bold mb-2"><?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?></p>
        <?php if (!empty($_SESSION['email'])): ?>
            <p class="small text-white-50 mb-0">
                <i class="fas fa-envelope me-1" style="color: rgba(255,255,255,0.6);"></i>
                <?= htmlspecialchars($_SESSION['email']) ?>
            </p>
        <?php endif; ?>
    </div>

    <ul class="nav flex-column px-2">
        <li class="nav-item">
            <a href="<?= BASE_URL ?>index.php" class="nav-link">
                <i class="fas fa-home me-2"></i>
                <span>Home</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="<?= BASE_URL ?>admin_panel/dashboard.php" class="nav-link <?php echo ($current_page === 'dashboard.php') ? 'active' : ''; ?>">
                <i class="fas fa-tachometer-alt me-2"></i>
                <span>Dashboard</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="<?= BASE_URL ?>admin_panel/users.php" class="nav-link <?php echo ($current_page === 'users.php') ? 'active' : ''; ?>">
                <i class="fas fa-users me-2"></i>
                <span>Manage Users</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="<?= BASE_URL ?>admin_panel/providers.php" class="nav-link <?php echo ($current_page === 'providers.php') ? 'active' : ''; ?>">
                <i class="fas fa-user-tie me-2"></i>
                <span>Manage Providers</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="<?= BASE_URL ?>admin_panel/bookings.php" class="nav-link <?php echo ($current_page === 'bookings.php') ? 'active' : ''; ?>">
                <i class="fas fa-calendar-check me-2"></i>
                <span>Bookings</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="<?= BASE_URL ?>admin_panel/reports.php" class="nav-link <?php echo ($current_page === 'reports.php') ? 'active' : ''; ?>">
                <i class="fas fa-chart-bar me-2"></i>
                <span>Reports</span>
            </a>
        </li>

        <li class="nav-item mt-3">
            <a href="<?= BASE_URL ?>services.php" class="nav-link">
                <i class="fas fa-concierge-bell me-2"></i>
                <span>Services</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="<?= BASE_URL ?>contact.php" class="nav-link">
                <i class="fas fa-envelope me-2"></i>
                <span>Contact</span>
            </a>
        </li>

        <li class="nav-item">
            <a href="<?= BASE_URL ?>about.php" class="nav-link">
                <i class="fas fa-info-circle me-2"></i>
                <span>About</span>
            </a>
        </li>

        <li class="nav-item mt-3">
            <a href="<?= BASE_URL ?>logout.php" class="nav-link text-danger">
                <i class="fas fa-sign-out-alt me-2"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>
</nav>

<!-- Mobile Navigation Toggle -->
<div class="d-lg-none admin-toggle-wrapper" style="top: 0; z-index: 1045;">
    <button class="admin-toggle btn btn-primary w-100" type="button" id="adminSidebarToggle" aria-label="Toggle Admin Menu">
        <i class="fas fa-bars"></i> Admin Menu
    </button>
</div>


<!-- Mobile Navigation Collapse -->
<div class="collapse d-lg-none" id="mobileAdminNav">
    <nav class="bg-primary" style="background: linear-gradient(135deg, #2e1b4e, #5a3d8c) !important;">
        <div class="p-3 text-white">
            <p class="small text-white-50 mb-1">Logged in as</p>
            <p class="fw-bold mb-2"><?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?></p>
            <?php if (!empty($_SESSION['email'])): ?>
                <p class="small text-white-50 mb-0">
                    <i class="fas fa-envelope me-1"></i><?= htmlspecialchars($_SESSION['email']) ?>
                </p>
            <?php endif; ?>
        </div>
        <ul class="nav flex-column p-2" style="border-top: 1px solid rgba(255,255,255,0.2);">
            <li class="nav-item">
                <a href="<?= BASE_URL ?>index.php" class="nav-link text-white" data-bs-toggle="collapse" data-bs-target="#mobileAdminNav">
                    <i class="fas fa-home me-2"></i>Home
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>admin_panel/dashboard.php" class="nav-link text-white <?php echo ($current_page === 'dashboard.php') ? 'bg-light text-dark active' : ''; ?>" data-bs-toggle="collapse" data-bs-target="#mobileAdminNav">
                    <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                </a>
            </li>

            <li class="nav-item">
                <a href="<?= BASE_URL ?>admin_panel/users.php" class="nav-link text-white <?php echo ($current_page === 'users.php') ? 'bg-light text-dark active' : ''; ?>" data-bs-toggle="collapse" data-bs-target="#mobileAdminNav">
                    <i class="fas fa-users me-2"></i>Manage Users
                </a>
            </li>

            <li class="nav-item">
                <a href="<?= BASE_URL ?>admin_panel/providers.php" class="nav-link text-white <?php echo ($current_page === 'providers.php') ? 'bg-light text-dark active' : ''; ?>" data-bs-toggle="collapse" data-bs-target="#mobileAdminNav">
                    <i class="fas fa-user-tie me-2"></i>Manage Providers
                </a>
            </li>

            <li class="nav-item">
                <a href="<?= BASE_URL ?>admin_panel/bookings.php" class="nav-link text-white <?php echo ($current_page === 'bookings.php') ? 'bg-light text-dark active' : ''; ?>" data-bs-toggle="collapse" data-bs-target="#mobileAdminNav">
                    <i class="fas fa-calendar-check me-2"></i>Bookings
                </a>
            </li>

            <li class="nav-item">
                <a href="<?= BASE_URL ?>admin_panel/reports.php" class="nav-link text-white <?php echo ($current_page === 'reports.php') ? 'bg-light text-dark active' : ''; ?>" data-bs-toggle="collapse" data-bs-target="#mobileAdminNav">
                    <i class="fas fa-chart-bar me-2"></i>Reports
                </a>
            </li>

            <li class="nav-item">
                <a href="<?= BASE_URL ?>services.php" class="nav-link text-white" data-bs-toggle="collapse" data-bs-target="#mobileAdminNav">
                    <i class="fas fa-concierge-bell me-2"></i>Services
                </a>
            </li>

            <li class="nav-item">
                <a href="<?= BASE_URL ?>contact.php" class="nav-link text-white" data-bs-toggle="collapse" data-bs-target="#mobileAdminNav">
                    <i class="fas fa-envelope me-2"></i>Contact
                </a>
            </li>

            <li class="nav-item">
                <a href="<?= BASE_URL ?>about.php" class="nav-link text-white" data-bs-toggle="collapse" data-bs-target="#mobileAdminNav">
                    <i class="fas fa-info-circle me-2"></i>About
                </a>
            </li>

            <li class="nav-item mt-2">
                <a href="<?= BASE_URL ?>logout.php" class="nav-link text-danger" data-bs-toggle="collapse" data-bs-target="#mobileAdminNav">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </li>
        </ul>
    </nav>
</div>

<style>
/* Vertical Navbar Styles */
.vertical-navbar {
    width: 260px;
    background: linear-gradient(135deg, #2e1b4e, #5a3d8c);
    min-height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    z-index: 1050;
    padding: 1rem 0;
    box-shadow: 2px 0 10px rgba(0,0,0,0.1);
    transition: all 0.3s ease;
}

.vertical-navbar .navbar-brand {
    color: #fff !important;
    font-size: 1.2rem;
    font-weight: 600;
    padding: 0 1rem;
    margin-bottom: 2rem;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    padding-bottom: 1rem;
}

.vertical-navbar .nav-link {
    color: rgba(255,255,255,0.85) !important;
    font-weight: 500;
    padding: 0.75rem 1rem;
    margin: 0.1rem 0.5rem;
    border-radius: 0.5rem;
    transition: all 0.3s ease;
    text-decoration: none;
    display: flex;
    align-items: center;
}

.vertical-navbar .nav-link:hover {
    background: rgba(255,255,255,0.15);
    color: #fff !important;
    transform: translateX(5px);
}

.vertical-navbar .nav-link.active {
    background: rgba(255,255,255,0.2);
    color: #fff !important;
    box-shadow: 0 2px 8px rgba(0,0,0,0.2);
}

.vertical-navbar .nav-link i {
    width: 20px;
    text-align: center;
}

/* Mobile Navigation */
@media (max-width: 991.98px) {
    .vertical-navbar {
        display: none !important;
    }

    #mobileAdminNav .nav-link {
        padding: 0.75rem 1rem;
        border-radius: 0.5rem;
        margin: 0.1rem 0;
        transition: all 0.3s ease;
    }

    #mobileAdminNav .nav-link:hover {
        background: rgba(255,255,255,0.1) !important;
    }

    #mobileAdminNav .bg-light {
        background: rgba(255,255,255,0.2) !important;
    }
}

/* Main content adjustment */
.main-content {
    margin-left: 280px;
    padding-top: 2rem;
    transition: margin-left 0.3s ease;
}

@media (max-width: 991.98px) {
    .main-content {
        margin-left: 0 !important;
        padding-top: 1rem;
    }
}

/* Accessibility improvements */
.vertical-navbar .nav-link:focus {
    outline: 2px solid #fff;
    outline-offset: 2px;
}

/* Loading animation */
.vertical-navbar .nav-link {
    position: relative;
    overflow: hidden;
}

.vertical-navbar .nav-link::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s;
}

.vertical-navbar .nav-link:hover::before {
    left: 100%;
}
</style>
