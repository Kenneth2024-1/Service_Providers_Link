<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';

// Only client can access
if ($_SESSION['role'] !== 'client') {
    header("Location: ../dashboard.php");
    exit;
}

// Fetch recent bookings for this client
$stmt = $pdo->prepare("SELECT j.title AS service, u.full_name AS provider, b.created_at AS date, b.status
    FROM bookings b
    JOIN jobs j ON b.job_id = j.id
    JOIN users u ON b.provider_id = u.id
    WHERE j.client_id = ?
    ORDER BY b.created_at DESC
    LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$recentBookings = $stmt->fetchAll();

// AI-powered recommendations from API
$rec_json = @file_get_contents('../api/get-recommendations.php');
$recommendedProviders = [];
if ($rec_json) {
    $rec_data = json_decode($rec_json, true);
    if (isset($rec_data['recommendations'])) {
        $recommendedProviders = $rec_data['recommendations'];
    }
}
if (empty($recommendedProviders)) {
    // Fallback
    $stmt = $pdo->query("SELECT u.id,u.full_name,p.profession,p.hourly_rate,u.rating FROM users u JOIN providers p ON u.id = p.user_id WHERE u.role='provider' ORDER BY u.rating DESC LIMIT 6");
    $recommendedProviders = $stmt->fetchAll();
}

?>
<?php include '../includes/header.php'; ?>
<?php include '../Includes/client_sidebar.php'; ?>

<style>
.dashboard-wrapper { min-height: calc(100vh - 120px); background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); padding: 2rem 0; position: relative; }
.dashboard-content { animation: fadeIn 0.8s ease-out; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
.enhanced-card { box-shadow: 0 10px 30px rgba(0,0,0,0.1) !important; border: none !important; transition: transform 0.3s ease; border-radius: 15px; }
.enhanced-card:hover { transform: translateY(-8px); }

/* Responsive adjustments */
@media (max-width: 575.98px) {
    .dashboard-wrapper { padding: 1rem 0; }
    .dashboard-content .container { padding-left: 0.75rem; padding-right: 0.75rem; }
    .dashboard-content h2 { font-size: 1.5rem; }
    .provider-actions .btn { width: 100%; }
    .table { font-size: 0.875rem; }
    .table th, .table td { padding: 0.5rem; }
}
@media (min-width: 576px) and (max-width: 991.98px) {
    .dashboard-wrapper { padding: 1.5rem 0; }
}
</style>

<div class="dashboard-wrapper">
<div class="dashboard-content">
    <div class="container mt-5">
        <div class="row">
            <div class="col-12">
            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center mb-4 gap-2">
                <h2 class="text-center text-sm-start">Hello, <?= htmlspecialchars($_SESSION['full_name']) ?>!</h2>
                <a href="<?= BASE_URL ?>client/post_job.php" class="btn btn-primary"><i class="fas fa-plus"></i> Post New Job</a>
            </div>

            <!-- Quick actions -->
            <div class="row mb-4 g-3">
                <div class="col-12 col-md-6">
                    <div class="card bg-light h-100">
                        <div class="card-body text-center">
                            <img src="https://images.unsplash.com/photo-1581091226033-d5c48150dbaa?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&h=100&q=80"
                                 class="dashboard-avatar rounded-circle mb-2" alt="Find Provider">
                            <h5>Find a Provider</h5>
                            <a href="<?= BASE_URL ?>client/search.php" class="btn btn-success w-100">Search</a>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-6">
                    <div class="card bg-light h-100">
                        <div class="card-body text-center">
                            <img src="https://images.unsplash.com/photo-1454165804606-c3d57bc86b40?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&h=100&q=80"
                                 class="dashboard-avatar rounded-circle mb-2" alt="My Bookings">
                            <h5>My Posted Jobs</h5>
                            <a href="<?= BASE_URL ?>client/my-jobs.php" class="btn btn-primary w-100">Open</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent bookings -->
            <div class="enhanced-card card mb-4">
                <div class="card-header">
                    <h5>Recent Bookings</h5>
                </div>
                <div class="card-body">
                    <?php if (empty($recentBookings)): ?>
                        <p>You have no bookings yet. <a href="<?= BASE_URL ?>client/search.php">Find a service provider</a>.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Service</th>
                                        <th>Provider</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($recentBookings as $booking): ?>
                                <tr>
                                    <td><?= $booking['service'] ?></td>
                                    <td><?= $booking['provider'] ?></td>
                                    <td><?= $booking['date'] ?></td>
                                    <td>
                                        <span class="badge bg-<?= $booking['status'] == 'Completed' ? 'success' : 'warning' ?>">
                                            <?= $booking['status'] ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Recommended providers with rating-based recommendations -->
            <div class="card mt-4">
                <div class="card-header">
                    <h5>Recommended for You</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php if (empty($recommendedProviders)): ?>
                            <div class="col-12">
                                <p class="text-muted">No recommended providers available yet.</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recommendedProviders as $provider): ?>
                                <div class="col-12 col-md-4 mb-3">
                                    <div class="card h-100">
                                        <div class="card-body text-center">
                                            <img src="https://images.unsplash.com/photo-1581093450021-4a7360e9a6b5?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&h=200&q=80"
                                                 class="dashboard-avatar rounded-circle mb-2" alt="Provider">
                                            <h6><?= htmlspecialchars($provider['full_name']) ?></h6>
                                            <p class="small mb-1"><?= htmlspecialchars($provider['profession']) ?></p>
                                            <p class="small text-warning mb-1">Rating: <?= number_format($provider['avg_rating'] ?? $provider['rating'], 1) ?> ★</p>
                                            <p class="small mb-2">KES <?= number_format($provider['hourly_rate'], 2) ?>/hr</p>
                                            <div class="d-flex flex-column flex-sm-row justify-content-center gap-2 provider-actions">
                                                <a href="../provider/profile.php?id=<?= $provider['id'] ?>" class="btn btn-outline-primary">View Profile</a>
                                                <a href="../client/post_job.php?provider=<?= intval($provider['id']) ?>" class="btn btn-success">Hire</a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
</div>

<?php include '../Includes/dashboard_end.php'; ?>
<?php include '../Includes/footer.php'; ?>
