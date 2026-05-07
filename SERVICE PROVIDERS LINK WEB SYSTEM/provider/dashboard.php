vedor<?php
require_once '../config.php';
require_once '../auth.php';

// Only provider can access
if ($_SESSION['role'] !== 'provider') {
    header("Location: ../dashboard.php");
    exit;
}

// Fetch provider details (optional)
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM providers WHERE user_id = ?");
$stmt->execute([$user_id]);
$provider = $stmt->fetch();

// Fetch real stats
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE provider_id = ? AND status = 'accepted'");
$stmt->execute([$user_id]);
$upcomingJobs = $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT SUM(j.budget) FROM bookings b JOIN jobs j ON b.job_id = j.id WHERE b.provider_id = ? AND b.status = 'completed'");
$stmt->execute([$user_id]);
$totalEarnings = $stmt->fetchColumn() ?: 0;

// Fetch recent bookings
$stmt = $pdo->prepare("
    SELECT b.id as booking_id, b.status as booking_status, j.id as job_id, j.title, j.budget, j.location, j.created_at,
           u.full_name as client_name, c.category_name
    FROM bookings b
    JOIN jobs j ON b.job_id = j.id
    JOIN users u ON j.client_id = u.id
    JOIN categories c ON j.category_id = c.id
    WHERE b.provider_id = ? AND b.status IN ('accepted', 'pending')
    ORDER BY b.created_at DESC
    LIMIT 5
");
$stmt->execute([$user_id]);
$recent_bookings = $stmt->fetchAll();
?>
<?php include '../Includes/header.php'; ?>
<?php include '../Includes/provider_sidebar.php'; ?>

<style>
.dashboard-wrapper { min-height: calc(100vh - 120px); background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); padding: 2rem 0; position: relative; }
.dashboard-content { animation: fadeIn 0.8s ease-out; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
.enhanced-card { box-shadow: 0 10px 30px rgba(0,0,0,0.1) !important; border: none !important; transition: transform 0.3s ease; border-radius: 15px; }
.enhanced-card:hover { transform: translateY(-8px); }
</style>

<div class="dashboard-wrapper">
<div class="dashboard-content">
    <div class="container mt-5">
        <div class="row">
            <div class="col-md-4">
            <div class="card text-center">
                <div class="card-body py-4">
                    <div class="text-center mb-3">
                        <div class="avatar-placeholder bg-primary bg-opacity-10 border border-primary rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width: 100px; height: 100px;">
                            <i class="fas fa-user fa-2x text-primary"></i>
                        </div>
                        <h4 class="card-title mb-1"><?= htmlspecialchars($_SESSION['full_name']) ?></h4>
                        <p class="text-muted small mb-2"><?= htmlspecialchars($provider['profession'] ?? 'Service Provider') ?></p>
                        <a href="profile-edit.php" class="btn btn-outline-primary btn-sm">Edit Profile</a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2>Welcome back, <?= htmlspecialchars($_SESSION['full_name']) ?>!</h2>
                <a href="../logout.php" class="btn btn-outline-danger">Logout</a>
            </div>

            <!-- Stats -->
            <div class="row mb-4">
                <div class="col-sm-4">
                    <div class="card border-success">
                        <div class="card-body text-center">
                            <i class="fas fa-clipboard-check fa-2x text-success mb-2"></i>
                            <h5 class="card-title">Upcoming Jobs</h5>
                            <p class="display-6"><?= $upcomingJobs ?></p>
                            <a href="accepted-jobs.php" class="btn btn-sm btn-outline-success">View</a>
                        </div>
                    </div>
                </div>

                <?php
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE provider_id = ? AND status = 'pending'");
                $stmt->execute([$user_id]);
                $pendingCount = $stmt->fetchColumn();
                ?>

                <div class="col-sm-4">
                    <div class="card border-warning">
                        <div class="card-body text-center">
                            <i class="fas fa-clock fa-2x text-warning mb-2"></i>
                            <h5 class="card-title">Pending Applications</h5>
                            <p class="display-6"><?= $pendingCount ?></p>
                            <a href="pending-jobs.php" class="btn btn-sm btn-outline-warning">Confirm</a>
                        </div>
                    </div>
                </div>

                <div class="col-sm-4">
                    <div class="card border-info">
                        <div class="card-body text-center">
                            <i class="fas fa-wallet fa-2x text-info mb-2"></i>
                            <h5 class="card-title">Total Earnings</h5>
                            <p class="display-6">KES <?= number_format($totalEarnings) ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent jobs with image -->
            <div class="card">
                <div class="card-header">
                    <h5>Recent Bookings</h5>
                </div>
                <div class="card-body">
                    <?php if (count($recent_bookings) > 0): ?>
                        <?php foreach ($recent_bookings as $booking): ?>
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <div class="bg-light p-3 rounded text-center">
                                        <i class="fas fa-briefcase fa-2x text-primary mb-2"></i>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <span class="badge bg-<?= $booking['booking_status'] === 'accepted' ? 'success' : 'warning' ?> mb-2 d-inline-block">
                                        <?= ucfirst($booking['booking_status']) ?>
                                    </span>
                                    <h6><?= htmlspecialchars($booking['title']) ?></h6>
                                    <p class="text-muted mb-1">
                                        <i class="fas fa-user me-1"></i><?= htmlspecialchars($booking['client_name']) ?>
                                    </p>
                                    <p class="mb-1">
                                        <i class="fas fa-tag me-1"></i><?= htmlspecialchars($booking['category_name']) ?>
                                    </p>
                                    <p class="text-success mb-2">
                                        KES <?= number_format($booking['budget'], 0) ?>
                                    </p>
                                    <div class="d-flex gap-2">
                                        <a href="job-details.php?id=<?= $booking['job_id'] ?>" class="btn btn-sm btn-primary">View</a>
                                        <?php if ($booking['booking_status'] === 'pending'): ?>
                                            <button class="btn btn-success btn-sm" onclick="acceptBooking(<?= $booking['booking_id'] ?>)">
                                                Accept
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <hr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
                            <p class="text-muted">No recent bookings</p>
                            <a href="available-jobs.php" class="btn btn-primary">Find Jobs</a>
                        </div>
                    <?php endif; ?>
                </div>
                <script>
function acceptBooking(bookingId) {
    if (confirm('Accept this booking? Job status will update to assigned.')) {
        fetch('../api/accept-booking.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'booking_id=' + bookingId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message || 'Booking accepted!');
                location.reload();
            } else {
                alert('Error: ' + (data.error || 'Failed to accept booking'));
            }
        })
        .catch(error => {
            alert('Request failed: ' + error);
        });
    }
}
                </script>
            </div>
        </div>
        </div>
    </div>
    </div>
</div>
</div>

<!-- Footer removed for full-height, appealing dashboard. Enhanced with full-height gradient background, fade-in animation, and enhanced cards -->
</div>
</div>
</div>

<!-- Footer removed for full-height, appealing dashboard. Enhanced with full-height gradient background, fade-in animation, and enhanced cards -->
