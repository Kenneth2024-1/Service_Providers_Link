<?php
require_once '../config.php';
require_once '../auth.php';

if ($_SESSION['role'] != 'client') {
    header("Location: ../dashboard.php");
    exit;
}

$client_id = $_SESSION['user_id'];
$job_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Verify job belongs to client
$stmt = $pdo->prepare("SELECT * FROM jobs WHERE id = ? AND client_id = ?");
$stmt->execute([$job_id, $client_id]);
$job = $stmt->fetch();

if (!$job) {
    header("Location: my-jobs.php");
    exit;
}

// Get all applicants for this job
$stmt = $pdo->prepare("
    SELECT b.*, u.id as provider_user_id, u.full_name, u.email, u.phone, u.rating, p.profession, p.bio, p.hourly_rate, p.experience_years
    FROM bookings b
    JOIN users u ON b.provider_id = u.id
    JOIN providers p ON u.id = p.user_id
    WHERE b.job_id = ?
    ORDER BY b.status DESC, b.created_at DESC
");
$stmt->execute([$job_id]);
$applicants = $stmt->fetchAll();

// Handle accepting booking
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'accept') {
    $booking_id = (int)$_POST['booking_id'];
    
    // Verify booking belongs to this job
    $stmt = $pdo->prepare("SELECT id FROM bookings WHERE id = ? AND job_id = ?");
    $stmt->execute([$booking_id, $job_id]);
    if ($stmt->fetch()) {
        try {
            $pdo->beginTransaction();
            
            // Update booking status to accepted
            $stmt = $pdo->prepare("UPDATE bookings SET status = 'accepted' WHERE id = ?");
            $stmt->execute([$booking_id]);
            
            // Update job status to assigned
            $stmt = $pdo->prepare("UPDATE jobs SET status = 'assigned' WHERE id = ?");
            $stmt->execute([$job_id]);
            
            $pdo->commit();
            
            $_SESSION['success'] = 'Provider accepted! Job is now assigned.';
            header("Location: job-applicants.php?id=" . $job_id);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $_SESSION['error'] = 'Failed to accept provider.';
        }
    }
}

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>
<?php include '../includes/header.php'; ?>
<?php include '../Includes/client_sidebar.php'; ?>
<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-md-8">
            <h2><?= htmlspecialchars($job['title']) ?></h2>
            <p class="text-muted">
                Budget: <strong>KES <?= number_format($job['budget'], 2) ?></strong> | 
                Status: <span class="badge bg-<?= $job['status'] === 'open' ? 'success' : 'info' ?>">
                    <?= ucfirst($job['status']) ?>
                </span>
            </p>
        </div>
        <div class="col-md-4 text-end">
            <a href="<?= BASE_URL ?>client/my-jobs.php" class="btn btn-outline-secondary">Back to My Jobs</a>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <h5 class="mb-3">
        <i class="fas fa-users me-2"></i> Applications (<?= count($applicants) ?>)
    </h5>

    <?php if (count($applicants) > 0): ?>
        <div class="row">
            <?php foreach ($applicants as $app): ?>
                <div class="col-md-6 mb-4">
                    <div class="card h-100 border-<?= $app['status'] === 'accepted' ? 'success' : 'light' ?>">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <h5 class="card-title mb-0"><?= htmlspecialchars($app['full_name']) ?></h5>
                                    <p class="text-muted small mb-0">
                                        <?= htmlspecialchars($app['profession']) ?>
                                    </p>
                                </div>
                                <span class="badge bg-<?= $app['status'] === 'pending' ? 'warning' : ($app['status'] === 'accepted' ? 'success' : 'secondary') ?>">
                                    <?= ucfirst($app['status']) ?>
                                </span>
                            </div>

                            <div class="mb-3">
                                <p class="mb-2">
                                    <i class="fas fa-star text-warning me-1"></i>
                                    <strong><?= number_format($app['rating'], 1) ?>/5.0</strong> rating
                                </p>
                                <p class="mb-2">
                                    <i class="fas fa-briefcase me-1"></i>
                                    <strong><?= $app['experience_years'] ?></strong> years experience
                                </p>
                                <p class="mb-2">
                                    <i class="fas fa-money-bill-wave me-1"></i>
                                    KES <strong><?= number_format($app['hourly_rate'], 2) ?></strong>/hour
                                </p>
                            </div>

                            <p class="card-text small text-muted mb-3">
                                <strong>Bio:</strong> <?= htmlspecialchars(substr($app['bio'], 0, 100)) ?>...
                            </p>

                            <div class="contact-info mb-3 pb-3 border-bottom">
                                <div class="d-flex flex-wrap gap-2 mb-2">
                                    <a href="<?= BASE_URL ?>client/messages.php?with=<?= (int) $app['provider_user_id'] ?>" class="btn btn-primary btn-sm">
                                        <i class="fas fa-message me-1"></i>Message Provider
                                    </a>
                                    <a href="mailto:<?= htmlspecialchars($app['email']) ?>" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-envelope me-1"></i>Email
                                    </a>
                                    <a href="tel:<?= htmlspecialchars($app['phone']) ?>" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-phone me-1"></i>Call
                                    </a>
                                </div>
                                <p class="small mb-1">
                                    <i class="fas fa-envelope me-2"></i>
                                    <?= htmlspecialchars($app['email']) ?>
                                </p>
                                <p class="small mb-0">
                                    <i class="fas fa-phone me-2"></i>
                                    <?= htmlspecialchars($app['phone']) ?>
                                </p>
                            </div>

                            <p class="small text-muted mb-3">
                                Applied on: <?= date('M d, Y H:i', strtotime($app['created_at'])) ?>
                            </p>

                            <?php if ($app['status'] === 'pending'): ?>
                                <form method="POST" class="d-inline">
                                    <input type="hidden" name="booking_id" value="<?= $app['id'] ?>">
                                    <input type="hidden" name="action" value="accept">
                                    <button type="submit" class="btn btn-success btn-sm w-100" 
                                            onclick="return confirm('Accept this provider for the job?')">
                                        <i class="fas fa-check-circle me-1"></i> Accept Provider
                                    </button>
                                </form>
                            <?php elseif ($app['status'] === 'accepted'): ?>
                                <div class="alert alert-success py-2 px-3 mb-0">
                                    <i class="fas fa-check-circle me-2"></i> Provider Accepted
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info text-center py-5">
            <i class="fas fa-inbox fa-3x mb-3 d-block text-muted"></i>
            <h5>No applications yet</h5>
            <p class="text-muted">Qualified service providers will see your job and apply soon. Share your job to get more visibility!</p>
        </div>
    <?php endif; ?>
</div>
<?php include '../Includes/dashboard_end.php'; ?>

<?php include '../includes/footer.php'; ?>
