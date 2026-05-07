<?php
session_start();

require_once '../config.php';
require_once '../auth.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header('Location: ../login.php');
    exit;
}

try {
    $stmt = $pdo->query("SELECT p.id AS provider_id, u.full_name, u.email, u.phone, p.profession, p.hourly_rate, p.experience_years, p.created_at FROM providers p JOIN users u ON p.user_id = u.id ORDER BY p.created_at DESC");
    $providers = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Admin providers list error: ' . $e->getMessage());
    $providers = [];
}
?>
<?php include '../Includes/header.php'; ?>
<?php include '../Includes/sidebar.php'; ?>

<div class="main-content">
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2>Manage Providers</h2>
                <p class="text-muted">View provider profiles, skills, and earnings information.</p>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-body p-3">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Profession</th>
                                <th>Hourly Rate</th>
                                <th>Experience</th>
                                <th>Registered</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($providers)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No providers found.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($providers as $provider): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($provider['provider_id']) ?></td>
                                        <td><?= htmlspecialchars($provider['full_name']) ?></td>
                                        <td><?= htmlspecialchars($provider['profession']) ?></td>
                                        <td>KES <?= number_format($provider['hourly_rate'], 2) ?></td>
                                        <td><?= htmlspecialchars($provider['experience_years']) ?> yrs</td>
                                        <td><?= date('M d, Y', strtotime($provider['created_at'])) ?></td>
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