<?php
require_once '../config.php';
require_once '../auth.php';

if ($_SESSION['role'] != 'provider') {
    header("Location: ../dashboard.php");
    exit;
}

$provider_id = $_SESSION['user_id'];

// Fetch pending jobs/applications
$stmt = $pdo->prepare("
    SELECT b.id as booking_id, b.status as booking_status, b.created_at,
           j.id, j.title, j.description, j.budget, j.location, j.status as job_status,
           u.full_name as client_name, u.email as client_email, u.phone as client_phone,
           c.category_name
    FROM bookings b
    JOIN jobs j ON b.job_id = j.id
    JOIN users u ON j.client_id = u.id
    JOIN categories c ON j.category_id = c.id
    WHERE b.provider_id = ? AND b.status = 'pending'
    ORDER BY b.created_at DESC
");
$stmt->execute([$provider_id]);
$pending_bookings = $stmt->fetchAll();
?>
<?php include '../Includes/header.php'; ?>
<?php include '../Includes/provider_sidebar.php'; ?>
<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2><i class="fas fa-clock me-2"></i>My Pending Applications</h2>
            <p class="text-muted">Confirm these bookings to activate and assign the job to you.</p>
        </div>
        <div class="col-md-4 text-end">
            <a href="accepted-jobs.php" class="btn btn-outline-success me-2">
                <i class="fas fa-clipboard-check me-2"></i>Accepted Jobs
            </a>
            <a href="available-jobs.php" class="btn btn-outline-primary">
                <i class="fas fa-search me-2"></i>Browse More Jobs
            </a>
        </div>
    </div>

    <?php if (count($pending_bookings) > 0): ?>
        <div class="row">
            <?php foreach ($pending_bookings as $booking): ?>
                <div class="col-md-6 mb-4">
                    <div class="card h-100 border-warning">
                        <div class="card-header bg-warning text-dark">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <h5 class="mb-0"><?= htmlspecialchars($booking['title']) ?></h5>
                                    <small>Pending - <?= date('M d, Y H:i', strtotime($booking['created_at'])) ?></small>
                                </div>
                                <span class="badge bg-warning text-dark">Pending Confirmation</span>
                            </div>
                        </div>
                        <div class="card-body">
                            <p class="card-text text-muted"><?= htmlspecialchars(substr($booking['description'], 0, 120)) ?>...</p>
                            <div class="row mb-3">
                                <div class="col-6">
                                    <p class="mb-1"><strong>Budget:</strong></p>
                                    <p class="text-success fs-5">KES <?= number_format($booking['budget'], 2) ?></p>
                                </div>
                                <div class="col-6">
                                    <p class="mb-1"><strong>Category:</strong></p>
                                    <p><?= htmlspecialchars($booking['category_name']) ?></p>
                                </div>
                            </div>
                            <p class="mb-2"><i class="fas fa-map-marker-alt me-2"></i><?= htmlspecialchars($booking['location']) ?></p>
                            <div class="border-top pt-3 mt-3">
                                <h6 class="mb-2">Client</h6>
                                <p class="mb-1"><strong><?= htmlspecialchars($booking['client_name']) ?></strong></p>
                                <p class="mb-1"><?= htmlspecialchars($booking['client_email']) ?></p>
                                <?php if ($booking['client_phone']): ?>
                                <p><?= htmlspecialchars($booking['client_phone']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="card-footer bg-light">
                            <button class="btn btn-success w-100" onclick="acceptBooking(<?= $booking['booking_id'] ?>)">
                                <i class="fas fa-check-circle me-2"></i>Confirm & Accept This Booking
                            </button>
                            <p class="text-muted small mt-2 mb-0">Click to activate booking and assign job to you.</p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info text-center py-5">
            <i class="fas fa-clock fa-3x mb-3 d-block text-muted"></i>
            <h5>No pending applications</h5>
            <p class="text-muted mb-3">Apply to available jobs to see them here.</p>
            <a href="available-jobs.php" class="btn btn-primary">
                <i class="fas fa-search me-2"></i>Browse Available Jobs
            </a>
        </div>
    <?php endif; ?>
</div>

<script>
function acceptBooking(bookingId) {
    if (confirm('Confirm this booking? The job will be assigned to you and status updated to accepted.')) {
        fetch('../api/accept-booking.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'booking_id=' + bookingId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message || 'Booking activated successfully!');
                window.location.href = 'accepted-jobs.php';
            } else {
                alert('Error: ' + (data.error || 'Failed to accept booking'));
            }
        })
        .catch(error => alert('Request failed: ' + error));
    }
}
</script>
<?php include '../Includes/footer.php'; ?>

