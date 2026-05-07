<?php
require_once 'config.php';
include 'Includes/header.php';

$category = isset($_GET['category']) ? trim($_GET['category']) : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Fetch providers based on category or search
if ($search) {
    // Search in skills, category, or full_name
    $sql = "SELECT p.*, u.full_name, u.location, u.rating 
            FROM providers p 
            JOIN users u ON p.user_id = u.id 
            WHERE u.role = 'provider' 
            AND (p.skills LIKE ? OR p.category LIKE ? OR u.full_name LIKE ?)
            ORDER BY u.rating DESC";
    $stmt = $pdo->prepare($sql);
    $search_term = '%' . $search . '%';
    $stmt->execute([$search_term, $search_term, $search_term]);
    $providers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $page_title = "Search Results for '" . htmlspecialchars($search) . "'";
} elseif ($category) {
    $sql = "SELECT p.*, u.full_name, u.location, u.rating 
            FROM providers p 
            JOIN users u ON p.user_id = u.id 
            WHERE u.role = 'provider' AND p.category = ?
            ORDER BY u.rating DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$category]);
    $providers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $page_title = htmlspecialchars($category) . " Providers";
} else {
    // If no category or search, show all providers
    $sql = "SELECT p.*, u.full_name, u.location, u.rating 
            FROM providers p 
            JOIN users u ON p.user_id = u.id 
            WHERE u.role = 'provider'
            ORDER BY u.rating DESC LIMIT 20";
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    $providers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $page_title = "All Service Providers";
}
?>

<?php
// AI recommendations if logged in client
$rec_json = '';
$rec_message = '';
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'client') {
    $rec_json = @file_get_contents('api/get-recommendations.php');
}
?>
<div class="container mt-4">
    <?php if ($rec_json): 
        $rec_data = json_decode($rec_json, true);
        if (isset($rec_data['recommendations']) && count($rec_data['recommendations']) > 0): ?>
    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <h5>AI Recommended for You: <?= htmlspecialchars($rec_data['message']) ?></h5>
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach (array_slice($rec_data['recommendations'], 0, 6) as $prov): ?>
                <div class="col-md-4 mb-3">
                    <div class="card h-100">
                        <div class="card-body text-center">
                            <h6><?= htmlspecialchars($prov['full_name']) ?></h6>
                            <p class="text-muted"><?= htmlspecialchars($prov['profession']) ?></p>
                            <p>⭐ <?= number_format($prov['avg_rating'] ?? $prov['rating'], 1) ?> / 5</p>
                            <p class="small mb-2">KES <?= number_format($prov['hourly_rate'], 0) ?>/hr</p>
                            <a href="provider/profile.php?id=<?= $prov['id'] ?>" class="btn btn-sm btn-outline-primary">View Profile</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; endif; ?>
    
    <h1 class="mb-4"><?= $page_title ?></h1>
    <?php if (count($providers) > 0): ?>
        <div class="row">
            <?php foreach ($providers as $provider): ?>
                <div class="col-md-4 mb-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h5><?= htmlspecialchars($provider['full_name']) ?></h5>
                            <p class="text-muted"><?= htmlspecialchars($provider['skills'] ?? 'Service Provider') ?></p>
                            <p><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($provider['location'] ?? 'Nairobi') ?></p>
                            <div class="mb-2">
                                <i class="fas fa-star text-warning"></i>
                                <span class="fw-bold"><?= number_format($provider['rating'] ?? 0, 1) ?></span>
                            </div>
                            <a href="provider/profile.php?id=<?= $provider['user_id'] ?>" class="btn btn-primary">View Profile</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>
            No providers found matching your criteria. 
            <a href="register.php?role=provider">Become a provider</a> to get started!
        </div>
    <?php endif; ?>
</div>

<?php include 'Includes/footer.php'; ?>