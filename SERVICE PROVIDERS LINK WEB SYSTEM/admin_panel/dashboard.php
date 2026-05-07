Admin,A l ie<?php
session_start();

require_once '../config.php';
require_once '../auth.php';

// Check if user is logged in
if (!isset($_SESSION['role'])) {
    header("Location: ../login.php");
    exit;
}

// Only admin can access
if ($_SESSION['role'] !== 'admin') {
    header("Location: ../dashboard.php");
    exit;
}

try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE role != 'admin'");
    $totalUsers = (int) $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM providers");
    $totalProviders = (int) $stmt->fetchColumn();

    $stmt = $pdo->query("SELECT COUNT(*) FROM bookings");
    $totalBookings = (int) $stmt->fetchColumn();
} catch (PDOException $e) {
    error_log('Admin dashboard stats error: ' . $e->getMessage());
    $totalUsers = 0;
    $totalProviders = 0;
    $totalBookings = 0;
}
?>

<?php include '../Includes/header.php'; ?>
<?php include '../Includes/sidebar.php'; ?>

<style>
/* Enhanced dashboard styles */
.dashboard-wrapper { min-height: calc(100vh - 120px); background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); padding: 2rem 0; position: relative; }
.dashboard-content { animation: fadeIn 0.8s ease-out; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
.enhanced-card { box-shadow: 0 10px 30px rgba(0,0,0,0.1) !important; border: none !important; transition: transform 0.3s ease; border-radius: 15px; }
.enhanced-card:hover { transform: translateY(-8px); }
/* Main content adjustment for admin panel */
.main-content {
    margin-left: 280px;
    padding-top: 2rem;
}

@media (max-width: 991.98px) {
    .main-content {
        margin-left: 0 !important;
        padding-top: 1rem;
    }
}
</style>

<div class="dashboard-wrapper">
<div class="dashboard-content">
<div class="main-content">
    <div class="container-fluid">
        <div class="d-flex flex-column align-items-start mb-4">
            <h2 class="mb-2">
                Welcome, <?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?>
            </h2>
            <img src="https://images.unsplash.com/photo-1556155092-490a1ba16284"
                 class="dashboard-avatar rounded-circle"
                 alt="Admin" style="width: 60px; height: 60px; object-fit: cover;">
        </div>

            <!-- Stats -->
            <div class="row g-3 mb-4">
<div class="col-md-4">
                    <div class="enhanced-card card bg-primary text-white shadow">
                        <div class="card-body">
                            <h5>Total Users</h5>
                            <h2><?= $totalUsers ?></h2>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="enhanced-card card bg-success text-white shadow">
                        <div class="card-body">
                            <h5>Providers</h5>
                            <h2><?= $totalProviders ?></h2>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">

                        <div class="card-body">
                            <h5>Bookings</h5>
                            <h2><?= $totalBookings ?></h2>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Cards -->
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="card shadow">
                        <img src="https://images.unsplash.com/photo-1557804506-669a67965ba0"
                             class="card-img-responsive card-img-top"
                             alt="Analytics">
                        <div class="card-body">
                            <h5>Platform Analytics</h5>
                            <a href="<?= BASE_URL ?>admin_panel/reports.php" class="btn btn-outline-primary w-100 mb-2 mb-md-0">Go to Reports</a>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="card shadow">
                        <img src="https://images.unsplash.com/photo-1573164713988-8665fc963095"
                             class="card-img-responsive card-img-top"
                             alt="Bookings">
                        <div class="card-body">
                            <h5>Recent Bookings</h5>
                            <a href="<?= BASE_URL ?>admin_panel/bookings.php" class="btn btn-outline-primary w-100 mb-2 mb-md-0">View All</a>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
</div>
</div>

<!-- Footer removed for full-height, appealing dashboard. Enhanced with full-height gradient background, fade-in animation, and enhanced cards -->
