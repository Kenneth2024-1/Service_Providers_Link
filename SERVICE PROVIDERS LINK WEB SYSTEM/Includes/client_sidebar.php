<?php
if (!isset($current_page)) {
    $current_page = basename($_SERVER['PHP_SELF']);
}
$sidebarPage = $current_page;
if ($current_page === 'job-applicants.php') {
    $sidebarPage = 'my-jobs.php';
} elseif ($current_page === 'browser_providers.php') {
    $sidebarPage = 'search.php';
}
function activeClientPage($page, $sidebarPage) {
    return $sidebarPage === $page ? 'active' : '';
}
?>

<!-- Desktop Vertical Navigation Sidebar -->
<nav class="vertical-navbar d-none d-lg-block">
    <div class="navbar-brand mb-4 px-3">
        <i class="fas fa-user-friends me-2"></i> Clients
    </div>
    
    <!-- Client Info Section -->
    <div class="client-info px-3 pb-3 mb-3 border-bottom" style="border-color: rgba(255,255,255,0.2) !important;">
        <p class="small text-white-50 mb-2">Logged in as</p>
        <p class="text-white fw-bold mb-2"><?= htmlspecialchars($_SESSION['full_name'] ?? 'Client') ?></p>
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
                <i class="fas fa-home me-2"></i>Home
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= BASE_URL ?>client/dashboard.php" class="nav-link <?= activeClientPage('dashboard.php', $current_page) ?>" aria-current="<?= activeClientPage('dashboard.php', $current_page) ? 'page' : '' ?>">
                <i class="fas fa-tachometer-alt me-2"></i>Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= BASE_URL ?>client/post_job.php" class="nav-link <?= activeClientPage('post_job.php', $current_page) ?>" aria-current="<?= activeClientPage('post_job.php', $current_page) ? 'page' : '' ?>">
                <i class="fas fa-plus-circle me-2"></i>Post New Job
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= BASE_URL ?>client/my-jobs.php" class="nav-link <?= activeClientPage('my-jobs.php', $current_page) ?>" aria-current="<?= activeClientPage('my-jobs.php', $current_page) ? 'page' : '' ?>">
                <i class="fas fa-list me-2"></i>My Jobs
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= BASE_URL ?>client/bookings.php" class="nav-link <?= activeClientPage('bookings.php', $current_page) ?>" aria-current="<?= activeClientPage('bookings.php', $current_page) ? 'page' : '' ?>">
                <i class="fas fa-calendar-check me-2"></i>Bookings
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= BASE_URL ?>client/messages.php" class="nav-link <?= activeClientPage('messages.php', $current_page) ?>" aria-current="<?= activeClientPage('messages.php', $current_page) ? 'page' : '' ?>">
                <i class="fas fa-comments me-2"></i>Messages
            </a>
        </li>
        <li class="nav-item">
            <a href="<?= BASE_URL ?>client/search.php" class="nav-link <?= activeClientPage('search.php', $current_page) ?>" aria-current="<?= activeClientPage('search.php', $current_page) ? 'page' : '' ?>">
                <i class="fas fa-search me-2"></i>Find Providers
            </a>
        </li>
        <li class="nav-item mt-3">
            <a href="<?= BASE_URL ?>logout.php" class="nav-link text-danger">
                <i class="fas fa-sign-out-alt me-2"></i>Logout
            </a>
        </li>
    </ul>
</nav>

<!-- Mobile Navigation Toggle -->
<div class="d-lg-none bg-primary p-2 sticky-top" style="top: 0; z-index: 1045;">
    <button class="btn btn-primary w-100" type="button" data-bs-toggle="collapse" data-bs-target="#mobileClientNav" aria-expanded="false" aria-controls="mobileClientNav" style="background: linear-gradient(135deg, #2e1b4e, #5a3d8c) !important; border: none;">
        <i class="fas fa-bars me-2"></i>Client Menu
    </button>
</div>

<!-- Mobile Navigation Collapse -->
<div class="collapse d-lg-none" id="mobileClientNav">
    <nav class="bg-primary" style="background: linear-gradient(135deg, #2e1b4e, #5a3d8c) !important;">
        <div class="p-3 text-white">
            <p class="small text-white-50 mb-1">Logged in as</p>
            <p class="fw-bold mb-2"><?= htmlspecialchars($_SESSION['full_name'] ?? 'Client') ?></p>
            <?php if (!empty($_SESSION['email'])): ?>
                <p class="small text-white-50 mb-0">
                    <i class="fas fa-envelope me-1"></i><?= htmlspecialchars($_SESSION['email']) ?>
                </p>
            <?php endif; ?>
        </div>
        <ul class="nav flex-column p-2" style="border-top: 1px solid rgba(255,255,255,0.2);">
            <li class="nav-item">
                <a href="<?= BASE_URL ?>index.php" class="nav-link text-white" data-bs-toggle="collapse" data-bs-target="#mobileClientNav">
                    <i class="fas fa-home me-2"></i>Home
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>client/dashboard.php" class="nav-link text-white <?= $current_page === 'dashboard.php' ? 'bg-light text-dark active' : '' ?>" data-bs-toggle="collapse" data-bs-target="#mobileClientNav">
                    <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>client/post_job.php" class="nav-link text-white <?= $current_page === 'post_job.php' ? 'bg-light text-dark active' : '' ?>" data-bs-toggle="collapse" data-bs-target="#mobileClientNav">
                    <i class="fas fa-plus-circle me-2"></i>Post New Job
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>client/my-jobs.php" class="nav-link text-white <?= $current_page === 'my-jobs.php' ? 'bg-light text-dark active' : '' ?>" data-bs-toggle="collapse" data-bs-target="#mobileClientNav">
                    <i class="fas fa-list me-2"></i>My Jobs
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>client/bookings.php" class="nav-link text-white <?= $current_page === 'bookings.php' ? 'bg-light text-dark active' : '' ?>" data-bs-toggle="collapse" data-bs-target="#mobileClientNav">
                    <i class="fas fa-calendar-check me-2"></i>Bookings
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>client/messages.php" class="nav-link text-white <?= $current_page === 'messages.php' ? 'bg-light text-dark active' : '' ?>" data-bs-toggle="collapse" data-bs-target="#mobileClientNav">
                    <i class="fas fa-comments me-2"></i>Messages
                </a>
            </li>
            <li class="nav-item">
                <a href="<?= BASE_URL ?>client/search.php" class="nav-link text-white <?= $current_page === 'search.php' ? 'bg-light text-dark active' : '' ?>" data-bs-toggle="collapse" data-bs-target="#mobileClientNav">
                    <i class="fas fa-search me-2"></i>Find Providers
                </a>
            </li>
            <li class="nav-item mt-2">
                <a href="<?= BASE_URL ?>logout.php" class="nav-link text-danger" data-bs-toggle="collapse" data-bs-target="#mobileClientNav">
                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                </a>
            </li>
        </ul>
    </nav>
</div>

    <div class="sidebar-wrapper position-relative" id="clientSidebar">
        <div class="main-content" style="margin-left: 280px;">
