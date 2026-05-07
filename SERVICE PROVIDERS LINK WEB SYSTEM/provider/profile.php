<?php
// provider/profile.php - Fixed public provider profile view

require_once '../config.php';

$provider_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$provider_id) {
    header('Location: ../index.php');
    exit;
}

include '../Includes/header.php'; 
?>
<?php include '../Includes/provider_sidebar.php'; ?>

<style>
.dashboard-wrapper { min-height: calc(100vh - 120px); background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); padding: 2rem 0; }
.dashboard-content { animation: fadeIn 0.8s ease-out; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
.enhanced-card { box-shadow: 0 10px 30px rgba(0,0,0,0.1); transition: transform 0.3s ease; border-radius: 15px; }
.enhanced-card:hover { transform: translateY(-8px); }
.main-content { margin-left: 280px; }
@media (max-width: 991.98px) { .main-content { margin-left: 0 !important; } }
</style>

<div class="dashboard-wrapper">
<div class="dashboard-content">
<div class="main-content">

<?php
// Fetch provider details
$sql = "SELECT p.*, u.full_name, u.email, u.location, u.phone, u.rating AS user_rating, u.created_at AS user_created FROM providers p JOIN users u ON p.user_id = u.id WHERE u.role = 'provider' AND u.id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$provider_id]);
$provider = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$provider) {
    echo '<div class="container mt-4"><div class="alert alert-danger">Provider not found.</div></div>';
} else {
    // Fetch rating stats
    $jobs_sql = "SELECT COUNT(DISTINCT b.id) AS total_jobs, AVG(r.rating) AS avg_rating FROM bookings b LEFT JOIN ratings r ON b.id = r.booking_id WHERE b.provider_id = ? AND b.status = 'completed'";
    $jobs_stmt = $pdo->prepare($jobs_sql);
    $jobs_stmt->execute([$provider_id]);
    $jobs_stats = $jobs_stmt->fetch(PDO::FETCH_ASSOC);
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-4">
            <div class="enhanced-card card">
                <div class="card-body py-4">
                    <div class="text-center mb-3">
                        <div class="avatar-placeholder bg-primary bg-opacity-10 border border-primary rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width: 100px; height: 100px;">
                            <i class="fas fa-user fa-2x text-primary"></i>
                        </div>
                        <h4 class="card-title mb-1"><?= htmlspecialchars($provider['full_name']) ?></h4>
                        <p class="text-muted small mb-2"><?= htmlspecialchars($provider['skills'] ?? 'Service Provider') ?></p>
                        <?php if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $provider_id): ?>
                            <a href="profile-edit.php" class="btn btn-outline-primary btn-sm">Edit Profile</a>
                        <?php endif; ?>
                    </div>
                    <p class="text-muted mb-1"><i class="fas fa-map-marker-alt me-1"></i><?= htmlspecialchars($provider['location'] ?? 'Nairobi') ?></p>
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'client'): ?>
                        <a href="../client/post_job.php?provider=<?= $provider_id ?>" class="btn btn-primary w-100">Hire Provider</a>
                    <?php else: ?>
                        <a href="../register.php" class="btn btn-primary w-100">Register to Hire</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="enhanced-card card">
                <div class="card-header">
                    <h5>About <?= htmlspecialchars($provider['full_name']) ?></h5>
                </div>
                <div class="card-body">
<p><strong>Experience:</strong> <?= htmlspecialchars($provider['experience_years'] ?? 'Not specified') ?></p>
                    <p><strong>Services:</strong> <?= htmlspecialchars($provider['skills'] ?? 'General services') ?></p>
                    <p><strong>Category:</strong> <?= htmlspecialchars($provider['category'] ?? 'General') ?></p>
                    <p><strong>Bio:</strong></p>
                    <p><?= nl2br(htmlspecialchars($provider['bio'] ?? 'No bio available.')) ?></p>
                    <p><small class="text-muted">Member since <?= date('F Y', strtotime($provider['user_created'])) ?></small></p>
                </div>
            </div>
            <?php if (isset($_SESSION['user_id'])): ?>
            <div class="enhanced-card card mt-3">
                <div class="card-header">
                    <h5>Contact</h5>
                </div>
                <div class="card-body">
                    <p><i class="fas fa-envelope me-2"></i><?= htmlspecialchars($provider['email']) ?></p>
                    <?php if ($provider['phone']): ?>
                    <p><i class="fas fa-phone me-2"></i><?= htmlspecialchars($provider['phone']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php } ?>
</div>
</div>
</div>

<!-- Footer intentionally omitted for consistency with dashboards -->

<?php include '../Includes/footer.php'; ?>

