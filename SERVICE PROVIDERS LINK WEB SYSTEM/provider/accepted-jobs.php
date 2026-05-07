<?php
require_once '../config.php';
require_once '../auth.php';

if ($_SESSION['role'] != 'provider') {
    header("Location: ../dashboard.php");
    exit;
}

$provider_id = $_SESSION['user_id'];

// Fetch accepted and ongoing jobs
$stmt = $pdo->prepare("
    SELECT b.id as booking_id, b.status as booking_status, b.created_at as accepted_at,
           j.id, j.title, j.description, j.budget, j.location, j.status,
           j.client_id as client_id,
           u.full_name as client_name, u.email as client_email, u.phone as client_phone,
           c.category_name
    FROM bookings b
    JOIN jobs j ON b.job_id = j.id
    JOIN users u ON j.client_id = u.id
    JOIN categories c ON j.category_id = c.id
    WHERE b.provider_id = ? AND b.status IN ('accepted', 'completed')
    ORDER BY 
        CASE WHEN b.status = 'accepted' THEN 0 ELSE 1 END,
        b.created_at DESC
");
$stmt->execute([$provider_id]);
$bookings = $stmt->fetchAll();

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>
<?php include '../Includes/header.php'; ?>
<?php include '../Includes/provider_sidebar.php'; ?>
<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2><i class="fas fa-clipboard-check me-2"></i>My Accepted Jobs</h2>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?= BASE_URL ?>provider/available-jobs.php" class="btn btn-outline-primary">
                <i class="fas fa-search me-2"></i>Browse Jobs
            </a>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (count($bookings) > 0): ?>
        <div class="row">
            <?php foreach ($bookings as $booking): ?>
                <div class="col-md-6 mb-4">
                    <div class="card h-100 border-<?= $booking['booking_status'] === 'completed' ? 'success' : 'primary' ?>">
                        <div class="card-header bg-<?= $booking['booking_status'] === 'completed' ? 'success' : 'primary' ?> text-white">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h5 class="mb-0"><?= htmlspecialchars($booking['title']) ?></h5>
                                    <small><?= ucfirst($booking['booking_status']) ?> - <?= date('M d, Y', strtotime($booking['accepted_at'])) ?></small>
                                </div>
                                <span class="badge bg-<?= $booking['status'] === 'open' ? 'warning' : 'light' ?> text-dark">
                                    <?= ucfirst($booking['status']) ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="card-body">
                            <p class="card-text text-muted">
                                <?= htmlspecialchars(substr($booking['description'], 0, 120)) ?>...
                            </p>
                            
                            <div class="row mb-3">
                                <div class="col-6">
                                    <p class="mb-1"><strong>Budget:</strong></p>
                                    <p class="text-success fs-5"><strong>KES <?= number_format($booking['budget'], 2) ?></strong></p>
                                </div>
                                <div class="col-6">
                                    <p class="mb-1"><strong>Service Type:</strong></p>
                                    <p><?= htmlspecialchars($booking['category_name']) ?></p>
                                </div>
                            </div>

                            <p class="mb-2"><i class="fas fa-map-marker-alt me-2"></i> <?= htmlspecialchars($booking['location']) ?></p>
                            
                            <div class="border-top pt-3 mt-3">
                                <h6 class="mb-2">Client Information</h6>
                                <p class="mb-1"><strong><?= htmlspecialchars($booking['client_name']) ?></strong></p>
                                <p class="mb-1">
                                    <i class="fas fa-envelope me-1"></i>
                                    <a href="mailto:<?= htmlspecialchars($booking['client_email']) ?>" class="text-decoration-none">
                                        <?= htmlspecialchars($booking['client_email']) ?>
                                    </a>
                                </p>
                                <?php if ($booking['client_phone']): ?>
                                <p class="mb-0">
                                    <i class="fas fa-phone me-1"></i>
                                    <a href="tel:<?= htmlspecialchars($booking['client_phone']) ?>" class="text-decoration-none">
                                        <?= htmlspecialchars($booking['client_phone']) ?>
                                    </a>
                                </p>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="card-footer bg-light">
                            <div class="d-grid gap-2">
                                <a href="<?= BASE_URL ?>provider/job-details.php?type=booking&id=<?= $booking['booking_id'] ?>" class="btn btn-info">
                                    <i class="fas fa-eye me-1"></i>View Details
                                </a>
                                <?php if ($booking['booking_status'] === 'accepted'): ?>
                                    <button class="btn btn-success" onclick="completeJob(<?= $booking['booking_id'] ?>)">
                                        <i class="fas fa-check-circle me-1"></i>Mark as Completed
                                    </button>
                                <?php endif; ?>
                                <a href="<?= BASE_URL ?>provider/messages.php?with=<?= $booking['client_id'] ?>" class="btn btn-outline-primary">
                                    <i class="fas fa-message me-1"></i>Message Client
                                </a>
                                <?php if ($booking['booking_status'] !== 'accepted'): ?>
                                    <div class="alert alert-success alert-sm mt-2">
                                        <i class="fas fa-trophy me-1"></i>Job Completed
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info text-center py-5">
            <i class="fas fa-inbox fa-3x mb-3 d-block text-muted"></i>
            <h5>No accepted jobs yet</h5>
            <p class="text-muted mb-3">Browse available jobs in your field and apply to get started!</p>
            <a href="<?= BASE_URL ?>provider/available-jobs.php" class="btn btn-primary">
                <i class="fas fa-search me-2"></i>Browse Available Jobs
            </a>
        </div>
    <?php endif; ?>
</div>

<script>
function completeJob(bookingId) {
    if (confirm('Mark this job as completed? The client will then be able to rate and review your work.')) {
        fetch('../api/complete-booking.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'booking_id=' + bookingId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Job marked as completed! Waiting for client review.');
                location.reload();
            } else {
                alert('Error: ' + (data.error || 'Unable to mark job as complete'));
            }
        })
        .catch(error => {
            alert('Request failed: ' + error);
        });
    }
}
</script>
<?php include '../Includes/footer.php'; ?>

