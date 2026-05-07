<?php
// provider/profile.php - Public provider profile view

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
/* Enhanced dashboard styles */
.dashboard-wrapper { min-height: calc(100vh - 120px); background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); padding: 2rem 0; position: relative; }
.dashboard-content { animation: fadeIn 0.8s ease-out; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
.enhanced-card { box-shadow: 0 10px 30px rgba(0,0,0,0.1) !important; border: none !important; transition: transform 0.3s ease; border-radius: 15px; }
.enhanced-card:hover { transform: translateY(-8px); }
.main-content {
    margin-left: 280px;
}
@media (max-width: 991.98px) {
    .main-content {
        margin-left: 0 !important;
    }
}
</style>

<div class="dashboard-wrapper">
<div class="dashboard-content">
<div class="main-content">

<?php
// Fetch provider details
$sql = "SELECT 
            p.*, 
            u.full_name, 
            u.email, 
            u.location, 
            u.phone, 
            u.rating AS user_rating, 
            u.created_at AS user_created
        FROM providers p
        JOIN users u ON p.user_id = u.id
        WHERE u.role = 'provider' AND u.id = ?";
$stmt = $pdo->prepare($sql);
$stmt->execute([$provider_id]);
$provider = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$provider) {
    echo '<div class="container mt-4"><div class="alert alert-danger">Provider not found.</div></div>';
    goto end;
}

// Fetch provider's completed jobs for rating
$jobs_sql = "SELECT 
                COUNT(DISTINCT b.id) AS total_jobs,
                AVG(r.rating) AS avg_rating
            FROM bookings b
            LEFT JOIN ratings r ON b.id = r.booking_id
            WHERE b.provider_id = ? 
            AND b.status = 'completed'";
            
$jobs_stmt = $pdo->prepare($jobs_sql);
$jobs_stmt->execute([$provider_id]);
$jobs_stats = $jobs_stmt->fetch(PDO::FETCH_ASSOC);
?>

<div class="container mt-4">
    <div class="row">
        <div class="col-md-4">
            <div class="enhanced-card card">
                <div class="card-body text-center">
                    <img src="https://images.unsplash.com/photo-1581093450021-4a7360e9a6b5?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&h=200&q=80"
                         class="dashboard-avatar rounded-circle mb-3" alt="Provider">
                    <h4><?= htmlspecialchars($provider['full_name']) ?></h4>
                    <p class="text-muted"><?= htmlspecialchars($provider['skills'] ?? 'Service Provider') ?></p>
                    <p><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($provider['location'] ?? 'Nairobi') ?></p>
                    <div class="mb-3">
                        <i class="fas fa-star text-warning"></i>
                        <span class="fw-bold"><?= number_format($jobs_stats['avg_rating'] ?? 0, 1) ?></span>
                        <small class="text-muted">(<?= $jobs_stats['total_jobs'] ?? 0 ?> jobs)</small>
                    </div>
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'client'): ?>
                        <a href="../client/post_job.php?provider=<?= $provider_id ?>" class="btn btn-primary">Hire This Provider</a>
                    <?php else: ?>
                        <a href="../register.php" class="btn btn-primary">Register to Hire</a>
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
                    <p><strong>Services:</strong> <?= htmlspecialchars($provider['skills'] ?? 'Various services') ?></p>
                    <p><strong>Category:</strong> <?= htmlspecialchars($provider['category'] ?? 'General') ?></p>
                    <p><strong>Description:</strong></p>
                    <p><?= nl2br(htmlspecialchars($provider['bio'] ?? 'No description available.')) ?></p>
                    <p><strong>Member since:</strong> <?= date('F Y', strtotime($provider['user_created'])) ?></p>
                </div>
            </div>

            <!-- Contact Info (if logged in) -->
            <?php if (isset($_SESSION['user_id'])): ?>
            <div class="enhanced-card card mt-3">
                <div class="card-header">
                    <h5>Contact Information</h5>
                </div>
                <div class="card-body">
                    <p><i class="fas fa-envelope"></i> <?= htmlspecialchars($provider['email']) ?></p>
                    <?php if ($provider['phone']): ?>
                        <p><i class="fas fa-phone"></i> <?= htmlspecialchars($provider['phone']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
end:
?>
</div>
</div>
</div>

<!-- Footer removed. Provider sidebar + dashboard enhancements applied -->

<?php include '../Includes/footer.php'; ?>

