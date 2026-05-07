<?php
session_start();
require_once '../config.php';
require_once '../auth.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

try {
    $stmt = $pdo->query("SELECT b.id, j.title AS job_title, c.full_name AS client_name, p.full_name AS provider_name, b.status, b.created_at, j.location, j.budget
        FROM bookings b
        JOIN jobs j ON b.job_id = j.id
        JOIN users c ON j.client_id = c.id
        JOIN users p ON b.provider_id = p.id
        ORDER BY b.created_at DESC");
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Admin bookings list error: ' . $e->getMessage());
    $bookings = [];
}
?>
<?php include '../Includes/header.php'; ?>
<?php include '../Includes/sidebar.php'; ?>

<div class="main-content">
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2>Manage Bookings</h2>
                <p class="text-muted">View booking requests, assigned providers, and current status.</p>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Job</th>
                                <th>Client</th>
                                <th>Provider</th>
                                <th>Budget</th>
                                <th>Status</th>
                                <th>Booked</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($bookings)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">No bookings found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($bookings as $booking): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($booking['id']) ?></td>
                                        <td><?= htmlspecialchars($booking['job_title']) ?></td>
                                        <td><?= htmlspecialchars($booking['client_name']) ?></td>
                                        <td><?= htmlspecialchars($booking['provider_name']) ?></td>
                                        <td>KES <?= number_format($booking['budget'], 2) ?></td>
                                        <td class="text-capitalize"><?= htmlspecialchars($booking['status']) ?></td>
                                        <td><?= date('M d, Y', strtotime($booking['created_at'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>
