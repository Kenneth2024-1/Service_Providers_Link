<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Define BASE_URL (adjust to your actual folder)
if (!defined('BASE_URL')) {
    // For XAMPP, if project is in htdocs/SERVICE_PROVIDERS_LINK_WEB_SYSTEM/
    define('BASE_URL', '/SERVICE%20PROVIDERS%20LINK%20WEB%20SYSTEM/');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=5.0, user-scalable=yes, viewport-fit=cover">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="theme-color" content="#0d6efd">
    <link rel="preload" href="<?= BASE_URL ?>css/style.css" as="style">

    <title>Service Provider Links</title>

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <!-- Custom CSS (optional) -->
    <link rel="stylesheet" href="<?= BASE_URL ?>css/style.css">
    <?php if (strpos($_SERVER['REQUEST_URI'], 'admin_panel') !== false): ?>
    <link rel="stylesheet" href="<?= BASE_URL ?>admin_panel/css/admin-responsive.css">
    <?php endif; ?>
    <script src="<?= BASE_URL ?>js/mobile-nav.js"></script>


    <style>
        :root {
            --primary-dark: #2e1b4e;
            --primary: #5a3d8c;
            --primary-light: #7e5ab0;
            --accent: #3b9ae1;
        }
        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        
        main {
            flex: 1;
        }
        
        .compact-footer {
            margin-top: auto;
        }
        .navbar { background: linear-gradient(135deg, var(--primary-dark), var(--primary)) !important; box-shadow: 0 4px 12px rgba(0,0,0,0.25); }
        .navbar-brand, .nav-link { color: white !important; transition: all 0.3s; }
        .nav-link:hover { color: var(--accent) !important; opacity: 0.9; }
        .btn-primary { background: linear-gradient(135deg, var(--primary), var(--primary-light)); border: none; transition: all 0.25s; }
        .btn-primary:hover { background: linear-gradient(135deg, var(--primary-light), var(--primary)); transform: translateY(-2px); box-shadow: 0 4px 12px rgba(90,61,140,0.4); }
        .btn-outline-light:hover { background-color: var(--primary-light); border-color: var(--primary-light); color: white; }
        .dashboard-sidebar .list-group-item.active {
            background: linear-gradient(135deg, var(--primary), var(--primary-light));
            border-color: var(--primary);
            color: white;
        }
        .dashboard-sidebar .list-group-item {
            border: 1px solid rgba(255,255,255,0.12);
        }
        .dashboard-sidebar { position: sticky; top: 90px; }

        .vertical-navbar {
            width: 240px;
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1050;
            padding: 1rem 0.5rem;
        }

        .vertical-navbar .navbar-brand {
            color: #fff !important;
            font-size: 1.1rem;
            margin-bottom: 1rem;
        }

        .vertical-navbar .nav-link,
        .vertical-navbar .nav-link span {
            color: rgba(255,255,255,0.85) !important;
            font-weight: 500;
            margin-bottom: 0.2rem;
            border-radius: 0.35rem;
        }

        .vertical-navbar .nav-link:hover,
        .vertical-navbar .nav-link.active,
        .vertical-navbar .nav-item span:hover {
            background: rgba(255,255,255,0.12);
            color: #fff !important;
        }

        /* Ensure all sidebar text is white */
        .vertical-navbar,
        .vertical-navbar * {
            color: white !important;
        }
        
        .vertical-navbar .text-white-50 {
            color: rgba(255,255,255,0.7) !important;
        }
        
        .vertical-navbar .nav-link {
            color: rgba(255,255,255,0.85) !important;
        }
        
        .vertical-navbar .nav-link:hover,
        .vertical-navbar .nav-link.active {
            color: #fff !important;
        }

        .main-content {
            padding-top: 1rem;
            transition: all 0.2s ease;
        }

        body {
            min-height: 100vh;
        }

        .navbar-custom {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            position: sticky;
            top: 0;
            z-index: 1030;
        }

        .navbar-custom .navbar-brand,
        .navbar-custom .nav-link,
        .navbar-custom .navbar-text {
            color: white !important;
        }

        .navbar-custom .nav-link:hover,
        .navbar-custom .navbar-brand:hover {
            color: var(--accent) !important;
            opacity: 0.95;
        }

        .navbar-custom .nav-link.active {
            color: #fff !important;
            background: rgba(255,255,255,0.18);
            border-radius: 0.45rem;
        }

        .navbar-custom .navbar-toggler {
            border-color: rgba(255,255,255,0.55);
        }

        .navbar-custom .navbar-toggler-icon {
            filter: invert(1);
        }

        .navbar-custom .badge-email {
            background-color: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid rgba(255,255,255,0.35);
        }

        .navbar-custom .navbar-nav {
            align-items: center;
        }

        .navbar-custom .nav-link {
            padding-top: 0.75rem;
            padding-bottom: 0.75rem;
        }

        @media (max-width: 992px) {
            body {
                min-height: 100vh;
                display: flex;
                flex-direction: column;
            }
            main {
                flex: 1;
            }
            .main-content {
                padding-top: 1rem;
                margin-left: 0 !important;
                padding-bottom: 1rem;
            }
            .vertical-navbar {
                display: none !important;
            }
            .compact-footer {
                margin-left: 0 !important;
                margin-top: auto;
                width: 100%;
                flex-shrink: 0;
            }
        }
        
        /* Responsive adjustments for mobile */
        @media (max-width: 576px) {
            .main-content {
                padding-left: 1rem;
                padding-right: 1rem;
                padding-bottom: 1rem;
            }
            .sidebar .nav-link {
                padding: 0.5rem 0.5rem;
                font-size: 0.9rem;
            }
            .compact-footer {
                margin-left: 0 !important;
                width: 100%;
                padding: 1rem 0.5rem;
            }
        }
        
        /* Footer responsive text sizing */
        @media (max-width: 768px) {
            .footer-title {
                font-size: 1rem !important;
            }
            .footer-text small {
                font-size: 0.8rem !important;
            }
        }
    </style>
</head>
<body>

<?php
$currentFile = basename($_SERVER['PHP_SELF']);
$isAdminPage = strpos($_SERVER['REQUEST_URI'], 'admin_panel') !== false;
$isClientPage = strpos($_SERVER['REQUEST_URI'], '/client/') !== false;
$isProviderPage = strpos($_SERVER['REQUEST_URI'], '/provider/') !== false;
$isDashboardArea = $isAdminPage || $isClientPage || $isProviderPage;

function isActive($page, $currentFile) {
    return $currentFile === $page ? 'active' : '';
}

function navItem($title, $href = '', $iconHtml = '', $page = '') {
    global $currentFile;
    $active = ($page && $currentFile === $page) ? ' active' : '';
    return "<li class='nav-item'><a class='nav-link{$active}' href='{$href}'>{$iconHtml}{$title}</a></li>";
}
?>

<?php if (!$isDashboardArea): ?>
<nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
    <div class="container-fluid align-items-center">
        <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>index.php">
<i class="fas fa-handshake me-2"></i><class="ms-1" style="width:30px;height:30px;border-radius:50%;vertical-align:middle;">Service Provider Link</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0">
                    <?= navItem('Home', BASE_URL . 'index.php', '', 'index.php') ?>
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <?= navItem('Services', BASE_URL . 'services.php', '', 'services.php') ?>
                    <?= navItem('How It Works', BASE_URL . 'index.php#how-it-works', '', 'index.php') ?>
                <?php elseif ($_SESSION['role'] === 'admin'): ?>
                    <?= navItem('Dashboard', BASE_URL . 'admin_panel/dashboard.php', '', 'admin_panel/dashboard.php') ?>
                <?php elseif ($_SESSION['role'] === 'client'): ?>
                    <?= navItem('Dashboard', BASE_URL . 'client/dashboard.php', '', 'client/dashboard.php') ?>
                    <?= navItem('Post Job', BASE_URL . 'client/post_job.php', '', 'client/post_job.php') ?>
                    <?= navItem('My Jobs', BASE_URL . 'client/my-jobs.php', '', 'client/my-jobs.php') ?>
                    <?= navItem('My Bookings', BASE_URL . 'client/bookings.php', '', 'client/bookings.php') ?>
                    <?= navItem('Messages', BASE_URL . 'client/messages.php', '', 'client/messages.php') ?>
                <?php elseif ($_SESSION['role'] === 'provider'): ?>
                    <?= navItem('Dashboard', BASE_URL . 'provider/dashboard.php', '', 'provider/dashboard.php') ?>
                    <?= navItem('Available Jobs', BASE_URL . 'provider/available-jobs.php', '', 'provider/available-jobs.php') ?>
                    <?= navItem('My Jobs', BASE_URL . 'provider/accepted-jobs.php', '', 'provider/accepted-jobs.php') ?>
                    <?= navItem('Messages', BASE_URL . 'provider/messages.php', '', 'provider/messages.php') ?>
                    <?= navItem('My Profile', BASE_URL . 'provider/profile.php?id=' . ($_SESSION['user_id'] ?? ''), '', 'provider/profile.php') ?>
                <?php endif; ?>

                <?php if (!isset($_SESSION['user_id'])): ?>
                    <?= navItem('Register', BASE_URL . 'register.php', '', 'register.php') ?>
                    <?= navItem('Login', BASE_URL . 'login.php', '', 'login.php') ?>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link text-danger fw-semibold" href="<?= BASE_URL ?>logout.php">
                            <i class="fas fa-sign-out-alt me-1"></i>Logout
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="d-flex align-items-center text-white ms-lg-3 mt-3 mt-lg-0">
                    <span class="navbar-text small me-3">Hi, <?= htmlspecialchars($_SESSION['full_name'] ?? 'User') ?></span>
                    <?php if ($_SESSION['role'] === 'client' && !empty($_SESSION['email'])): ?>
                        <span class="badge rounded-pill badge-email px-3 py-2">
                            <?= htmlspecialchars($_SESSION['email']) ?>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</nav>
<?php endif; ?>

<main class="main-content mb-5">