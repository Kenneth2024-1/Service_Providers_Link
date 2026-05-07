<?php
require_once '../config.php';
require_once '../auth.php';
if ($_SESSION['role'] != 'provider') header("Location: ../dashboard.php");

// Get provider's profession
$stmt = $pdo->prepare("SELECT profession FROM providers WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$provider = $stmt->fetch();
$profession = $provider['profession'];

// Fetch ALL open jobs (any category)
$stmt = $pdo->prepare("SELECT j.*, u.full_name as client_name, c.category_name FROM jobs j JOIN users u ON j.client_id = u.id JOIN categories c ON j.category_id = c.id WHERE j.status = 'open' ORDER BY j.created_at DESC");
$stmt->execute();
$jobs = $stmt->fetchAll();

$provider_id = $_SESSION['user_id'];
?>
<?php include '../Includes/header.php'; ?>
<?php include '../Includes/provider_sidebar.php'; ?>
<div class="container mt-4">
<h2>All Available Jobs</h2>
    <?php if (count($jobs) > 0): ?>
    <div class="row">
        <?php foreach ($jobs as $job): ?>
        <div class="col-md-4 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title"><?= htmlspecialchars($job['title']) ?></h5>
                    <p class="card-text"><?= nl2br(htmlspecialchars(substr($job['description'],0,100))) ?>...</p>
                    <p><strong>Budget:</strong> KES <?= number_format($job['budget'], 2) ?></p>
                    <p><strong>Location:</strong> <?= htmlspecialchars($job['location']) ?></p>
                    <p><strong>Client:</strong> <?= htmlspecialchars($job['client_name']) ?></p>
                    <a href="job-details.php?id=<?= $job['id'] ?>" class="btn btn-primary btn-sm">View Details</a>
                    <?php
                    // Check if pending booking for this job
                    $stmt = $pdo->prepare("SELECT id FROM bookings WHERE job_id = ? AND provider_id = ? AND status = 'pending'");
                    $stmt->execute([$job['id'], $provider_id]);
                    $pending_booking = $stmt->fetch();
                    if ($pending_booking): ?>
                        <button class="btn btn-warning btn-sm" onclick="confirmBooking(<?= $pending_booking['id'] ?>)">
                            <i class="fas fa-check me-1"></i>Confirm Booking
                        </button>
                        <small class="d-block text-muted mt-1">Click to activate!</small>
                    <?php else: ?>
                        <button class="btn btn-success btn-sm" onclick="applyForJob(<?= $job['id'] ?>)">Apply</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="alert alert-info">No jobs available in your profession right now. Check back later!</div>
    <?php endif; ?>
</div>

<script>
function applyForJob(jobId) {
    if (confirm('Apply for this job?')) {
        fetch('../api/apply-job.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'job_id=' + jobId
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Application sent! Go to Dashboard or Pending to confirm.');
                location.reload();
            } else {
                alert('Error: ' + (data.error || 'Unable to apply'));
            }
        });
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
                alert('Error: ' + (data.error || 'Failed to confirm'));
            }
        });
    }
}
</script>
<?php include '../Includes/footer.php'; ?>