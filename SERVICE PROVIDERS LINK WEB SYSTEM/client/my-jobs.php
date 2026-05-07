<?php
require_once '../config.php';
require_once '../auth.php';

if ($_SESSION['role'] != 'client') {
    header("Location: ../dashboard.php");
    exit;
}

$client_id = $_SESSION['user_id'];

// Fetch all jobs for this client
$stmt = $pdo->prepare("
    SELECT j.*, c.category_name, 
           COUNT(b.id) as applicant_count,
           SUM(CASE WHEN b.status = 'pending' THEN 1 ELSE 0 END) as pending_count
    FROM jobs j
    LEFT JOIN categories c ON j.category_id = c.id
    LEFT JOIN bookings b ON j.id = b.job_id
    WHERE j.client_id = ?
    GROUP BY j.id
    ORDER BY j.created_at DESC
");
$stmt->execute([$client_id]);
$jobs = $stmt->fetchAll();
?>
<?php include '../Includes/header.php'; ?>
<?php include '../Includes/client_sidebar.php'; ?>
<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h2>My Posted Jobs</h2>
        </div>
        <div class="col-md-6 text-end">
            <a href="<?= BASE_URL ?>client/post_job.php" class="btn btn-primary">
                <i class="fas fa-plus-circle me-2"></i>Post New Job
            </a>
        </div>
    </div>

    <?php if (count($jobs) > 0): ?>
        <div class="row">
            <?php foreach ($jobs as $job): ?>
                <div class="col-md-6 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="card-title"><?= htmlspecialchars($job['title']) ?></h5>
                                <span class="badge bg-<?= $job['status'] === 'open' ? 'success' : ($job['status'] === 'assigned' ? 'info' : 'secondary') ?>">
                                    <?= ucfirst($job['status']) ?>
                                </span>
                            </div>
                            
                            <p class="card-text text-truncate">
                                <?= htmlspecialchars(substr($job['description'], 0, 100)) ?>...
                            </p>
                            
                            <div class="mb-3">
                                <p class="mb-1">
                                    <strong>Budget:</strong> <span class="text-success">KES <?= number_format($job['budget'], 2) ?></span>
                                </p>
                                <p class="mb-1">
                                    <strong>Category:</strong> <?= htmlspecialchars($job['category_name']) ?>
                                </p>
                                <p class="mb-1">
                                    <strong>Location:</strong> <?= htmlspecialchars($job['location']) ?>
                                </p>
                                <p class="mb-0">
                                    <strong>Posted:</strong> <?= date('M d, Y', strtotime($job['created_at'])) ?>
                                </p>
                            </div>
                            
                            <div class="alert alert-info py-2 px-3 mb-3">
                                <i class="fas fa-users me-2"></i>
                                <strong><?= $job['applicant_count'] ?> Applications</strong>
                                <?php if ($job['pending_count'] > 0): ?>
                                    (<span class="text-warning"><?= $job['pending_count'] ?> pending</span>)
                                <?php endif; ?>
                            </div>
                            
                            <a href="<?= BASE_URL ?>client/job-applicants.php?id=<?= $job['id'] ?>" class="btn btn-primary btn-sm">
                                <i class="fas fa-users me-1"></i>View Applicants
                            </a>
                            <a href="<?= BASE_URL ?>client/job-edit.php?id=<?= $job['id'] ?>" class="btn btn-secondary btn-sm">
                                <i class="fas fa-edit me-1"></i>Edit
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info text-center py-5">
            <i class="fas fa-briefcase fa-3x mb-3 d-block text-muted"></i>
            <h5>You haven't posted any jobs yet</h5>
            <p class="text-muted mb-3">Create your first job and start receiving applications from qualified service providers.</p>
            <a href="<?= BASE_URL ?>client/post_job.php" class="btn btn-primary">
                <i class="fas fa-plus-circle me-2"></i>Post Your First Job
            </a>
        </div>
    <?php endif; ?>
</div>
<?php include '../Includes/dashboard_end.php'; ?>

<?php include '../Includes/footer.php'; ?>
