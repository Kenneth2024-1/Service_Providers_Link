<?php
require_once '../config.php';
require_once '../auth.php';

if ($_SESSION['role'] !== 'client') {
    header('Location: ../dashboard.php');
    exit;
}

$filterCategory = $_GET['category'] ?? '';
$searchTerm = trim($_GET['search'] ?? '');

$sql = "SELECT p.*, u.full_name, u.rating, u.location 
        FROM providers p 
        JOIN users u ON p.user_id = u.id 
        WHERE u.role = 'provider'";
$params = [];

if ($filterCategory) {
    $sql .= " AND p.category = ?";
    $params[] = $filterCategory;
}

if ($searchTerm) {
    $sql .= " AND (p.profession LIKE ? OR p.bio LIKE ? OR u.full_name LIKE ? OR u.location LIKE ?)";
    $term = '%' . $searchTerm . '%';
    $params = array_merge($params, [$term, $term, $term, $term]);
}

$sql .= " ORDER BY u.rating DESC LIMIT 50";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$providers = $stmt->fetchAll();

include '../Includes/header.php';
?>
<?php include '../Includes/client_sidebar.php'; ?>
<div class="container mt-4">
    <h2>Find Service Providers</h2>

    <form class="row g-2 mb-4" method="GET">
        <div class="col-md-5">
            <input type="text" name="search" value="<?= htmlspecialchars($searchTerm) ?>" class="form-control" placeholder="Search by name, profession, location...">
        </div>
        <div class="col-md-4">
            <input type="text" name="category" value="<?= htmlspecialchars($filterCategory) ?>" class="form-control" placeholder="Category (optional)">
        </div>
        <div class="col-md-3">
            <button class="btn btn-primary w-100" type="submit">Search</button>
        </div>
    </form>

    <?php if (count($providers) === 0): ?>
        <div class="alert alert-info">No providers found matching your criteria. Try a different keyword.</div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($providers as $prov): ?>
                <div class="col-md-4">
                    <div class="card h-100">
                        <div class="card-body text-center">
                        <img src="https://images.unsplash.com/photo-1581093450021-4a7360e9a6b5?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&h=200&q=80"
                                                 class="dashboard-avatar rounded-circle mb-2" alt="Provider">
                            <h5><?= htmlspecialchars($prov['full_name']) ?></h5>
                            <p class="text-muted mb-1"><?= htmlspecialchars($prov['profession'] ?: 'Service Provider') ?>, <?= htmlspecialchars($prov['location'] ?: 'Unknown') ?></p>
                            <p class="mb-1">Rating: <strong><?= number_format($prov['rating'] ?? 0, 1) ?>★</strong></p>
                            <p class="mb-2">KES <?= number_format($prov['hourly_rate'] ?? 0, 2) ?>/hr</p>
                            <div class="d-flex justify-content-center gap-2">
                                <a href="../provider/profile.php?id=<?= intval($prov['user_id']) ?>" class="btn btn-outline-primary btn-sm">View Profile</a>
                                <a href="../client/post_job.php?provider=<?= intval($prov['user_id']) ?>" class="btn btn-success btn-sm">Hire</a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php include '../Includes/dashboard_end.php'; ?>
<?php include '../Includes/footer.php'; ?>
