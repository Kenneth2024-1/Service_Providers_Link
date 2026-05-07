<?php
require_once '../config.php';
require_once '../auth.php';

if ($_SESSION['role'] != 'provider') {
    header("Location: ../dashboard.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$type = isset($_GET['type']) ? $_GET['type'] : 'job'; // 'job' or 'booking'

if (!$id) {
    header("Location: available-jobs.php");
    exit;
}

if ($type === 'job') {
    $job_id = $id;
    // Fetch job details
    $stmt = $pdo->prepare("
        SELECT j.*, u.full_name as client_name, u.email as client_email, u.phone as client_phone, c.category_name 
        FROM jobs j 
        JOIN users u ON j.client_id = u.id 
        JOIN categories c ON j.category_id = c.id 
        WHERE j.id = ?
    ");
    $stmt->execute([$job_id]);
    $job = $stmt->fetch();
    
    if (!$job) {
        echo '<div class="alert alert-danger">Job not found.</div>';
        include '../Includes/footer.php';
        exit;
    }
    
    // Check bookings for this job
    $stmt = $pdo->prepare("SELECT id, status FROM bookings WHERE job_id = ? AND provider_id = ?");
    $stmt->execute([$job_id, $_SESSION['user_id']]);
    $applied_booking = $stmt->fetch();
    
    $stmt = $pdo->prepare("SELECT id FROM bookings WHERE job_id = ? AND provider_id = ? AND status = 'pending'");
    $stmt->execute([$job_id, $_SESSION['user_id']]);
    $pending_booking = $stmt->fetch();
    
} else {
    // Booking details
    $booking_id = $id;
    $stmt = $pdo->prepare("
        SELECT b.*, j.title, j.description, j.budget, j.location, j.status as job_status,
               u.full_name as client_name, u.email as client_email, u.phone as client_phone,
               c.category_name
        FROM bookings b 
        JOIN jobs j ON b.job_id = j.id
        JOIN users u ON j.client_id = u.id 
        JOIN categories c ON j.category_id = c.id
        WHERE b.id = ? AND b.provider_id = ?
    ");
    $stmt->execute([$booking_id, $_SESSION['user_id']]);
    $booking = $stmt->fetch();
    
    if (!$booking) {
        echo '<div class="alert alert-danger">Booking not found or access denied.</div>';
        include '../Includes/footer.php';
        exit;
    }
    $job = $booking; // Use booking data
}

?>
<?php include '../Includes/header.php'; ?>
<?php include '../Includes/provider_sidebar.php'; ?>
<div class="container mt-4">
    <div class="row">
        <div class="col-md-8">
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <h2><?= htmlspecialchars($job['title']) ?></h2>
                    <p class="text-muted">
                        <i class="fas fa-tag me-1"></i> <?= htmlspecialchars($job['category_name']) ?> 
                        | <i class="fas fa-map-marker-alt me-1"></i> <?= htmlspecialchars($job['location']) ?>
                    </p>
                    
                    <hr>
                    
                    <h5 class="mb-3">Job Description</h5>
                    <p><?= nl2br(htmlspecialchars($job['description'])) ?></p>
                    
                    <hr>
                    
                    <h5 class="mb-3">Budget & Details</h5>
                    <div class="row">
                        <div class="col-md-6">
                            <p><strong>Budget:</strong> <span class="text-success">KES <?= number_format($job['budget'], 2) ?></span></p>
                            <p><strong>Posted:</strong> <?= date('M d, Y', strtotime($job['created_at'])) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Status:</strong> <span class="badge bg-info"><?= ucfirst($job['status'] ?? $job['job_status']) ?></span></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">Client Information</h5>
                </div>
                <div class="card-body">
                    <p><strong><?= htmlspecialchars($job['client_name']) ?></strong></p>
                    <p>
                        <i class="fas fa-envelope me-2"></i>
                        <a href="mailto:<?= htmlspecialchars($job['client_email']) ?>">
                            <?= htmlspecialchars($job['client_email']) ?>
                        </a>
                    </p>
                    <?php if (isset($job['client_phone']) && $job['client_phone']): ?>
                    <p>
                        <i class="fas fa-phone me-2"></i>
                        <a href="tel:<?= htmlspecialchars($job['client_phone']) ?>">
                            <?= htmlspecialchars($job['client_phone']) ?>
                        </a>
                    </p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="card shadow-sm">
                <div class="card-body text-center">
                    <?php if ($type === 'job'): ?>
                        <?php if (isset($applied_booking)): ?>
                            <?php if (isset($pending_booking)): ?>
                                <button class="btn btn-warning btn-lg w-100" onclick="confirmBooking(<?= $pending_booking['id'] ?>)">
                                    <i class="fas fa-check-circle me-2"></i> Confirm & Activate Booking
                                </button>
                                <p class="text-muted small mt-3">Activate your pending application.</p>
                            <?php else: ?>
                                <div class="alert alert-info mb-0">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Applied (<?= ucfirst($applied_booking['status']) ?>).
                                </div>
                            <?php endif; ?>
                        <?php else: ?>
                            <button class="btn btn-success btn-lg w-100" onclick="applyForJob(<?= $job_id ?>)">
                                <i class="fas fa-briefcase me-2"></i> Apply for This Job
                            </button>
                            <p class="text-muted small mt-3">Start the booking process.</p>
                        <?php endif; ?>
                    <?php else: ?>
                        <?php if (isset($job['status']) && $job['status'] === 'accepted'): ?>
                            <button class="btn btn-success btn-lg w-100" onclick="completeBooking(<?= $job['id'] ?>)">
                                <i class="fas fa-check-circle me-2"></i> Mark as Completed
                            </button>
                        <?php else: ?>
                            <div class="alert alert-success mb-0">
                                <i class="fas fa-check-circle me-2"></i> Booking <?= ucfirst($job['status']) ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <div class="mt-4">
        <a href="<?= $type === 'job' ? 'available-jobs.php' : 'accepted-jobs.php' ?>" class="btn btn-outline-secondary">← Back</a>
    </div>
</div>

<script>
function applyForJob(jobId) {
    if (confirm('Apply for this job? The client will be notified of your application.')) {
        fetch('../api/apply-job.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'job_id=' + jobId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Application sent! Check pending bookings.');
                location.reload();
            } else {
                alert('Error: ' + (data.error || 'Unable to apply'));
            }
        })
        .catch(error => alert('Request failed: ' + error));
    }
}

function confirmBooking(bookingId) {
    if (confirm('Activate this booking? Job will be assigned to you.')) {
        fetch('../api/accept-booking.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'booking_id=' + bookingId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert('Error: ' + (data.error || 'Failed'));
            }
        });
    }
}

function completeBooking(bookingId) {
    if (confirm('Mark as completed? Client can then rate/review.')) {
        fetch('../api/complete-booking.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'booking_id=' + bookingId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Completed! Awaiting client review.');
                location.reload();
            } else {
                alert('Error: ' + data.error);
            }
        });
    }
}
</script>
<?php include '../Includes/footer.php'; ?>

