<?php
require_once '../config.php';
require_once '../auth.php';
if ($_SESSION['role'] != 'client') header("Location: ../dashboard.php");

// AI-powered recommendations from API
$rec_json = '';
$recommended = [];
$rec_message = 'Top-rated providers recommended';
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'client') {
    $rec_json = @file_get_contents('../api/get-recommendations.php');
    if ($rec_json) {
        $rec_data = json_decode($rec_json, true);
        if (isset($rec_data['recommendations'])) {
            $recommended = $rec_data['recommendations'];
            $rec_message = $rec_data['message'] ?? $rec_message;
        }
    }
}
if (empty($recommended)) {
    // Fallback top-rated
    $sql = "SELECT u.id, u.full_name, u.phone, p.profession, p.hourly_rate, p.bio, COALESCE(AVG(r.rating), 0) as avg_rating
            FROM users u JOIN providers p ON u.id = p.user_id
            LEFT JOIN bookings b ON b.provider_id = u.id LEFT JOIN ratings r ON b.id = r.booking_id
            WHERE u.role = 'provider' GROUP BY u.id ORDER BY avg_rating DESC LIMIT 10";
    $recommended = $pdo->query($sql)->fetchAll();
}


// Also show all providers (with search/filter)
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category'] ?? '';
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();

$query = "SELECT u.id, u.full_name, u.phone, p.profession, p.hourly_rate, p.bio,
                 COALESCE(AVG(r.rating), 0) as avg_rating
          FROM users u
          JOIN providers p ON u.id = p.user_id
          LEFT JOIN bookings b ON b.provider_id = u.id
          LEFT JOIN ratings r ON b.id = r.booking_id
          WHERE u.role = 'provider'";
$params = [];
if ($search) {
    $query .= " AND (p.profession LIKE ? OR u.full_name LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%";
}
if ($category_filter) {
    $query .= " AND p.profession = ?";
    $params[] = $category_filter;
}
$query .= " GROUP BY u.id ORDER BY avg_rating DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$all_providers = $stmt->fetchAll();
?>
<?php include '../Includes/header.php'; ?>
<div class="container mt-4">
    <?php if (!empty($recommended)): ?>
    <div class="card mb-4">
        <div class="card-header bg-success text-white">
            <h5>🤖 AI Recommended for You: <?= htmlspecialchars($rec_message) ?></h5>
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach (array_slice($recommended, 0, 6) as $prov): ?>
                <div class="col-md-4 mb-3">
                    <div class="card h-100 border-success recommendation-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h6 class="card-title"><?= htmlspecialchars($prov['full_name']) ?></h6>
                                <?php if (isset($prov['recommendation_strength'])): ?>
                                    <span class="badge bg-info"><?= htmlspecialchars($prov['recommendation_strength']) ?>% match</span>
                                <?php endif; ?>
                            </div>
                            <p class="text-muted small mb-2"><?= htmlspecialchars($prov['profession']) ?></p>
                            
                            <!-- Rating and Metrics -->
                            <div class="mb-2">
                                <p class="mb-1"><strong>⭐ Rating:</strong> <?= number_format($prov['avg_rating'] ?? $prov['rating'], 1) ?> / 5</p>
                                <p class="mb-1"><strong>💰 Rate:</strong> KES <?= number_format($prov['hourly_rate'], 0) ?>/hr</p>
                                
                                <?php if (isset($prov['acceptance_rate'])): ?>
                                    <p class="mb-1 small"><strong>✅ Acceptance:</strong> <?= number_format($prov['acceptance_rate'], 0) ?>%</p>
                                <?php endif; ?>
                                
                                <?php if (isset($prov['completion_rate'])): ?>
                                    <p class="mb-1 small"><strong>🎯 Completed:</strong> <?= number_format($prov['completion_rate'], 0) ?>%</p>
                                <?php endif; ?>
                                
                                <?php if (isset($prov['satisfaction_score'])): ?>
                                    <p class="mb-2 small"><strong>😊 Satisfaction:</strong> <?= number_format($prov['satisfaction_score'], 1) ?> / 5</p>
                                <?php endif; ?>
                            </div>
                            
                            <!-- Why Recommended -->
                            <?php if (isset($prov['reasoning']) && is_array($prov['reasoning']) && !empty($prov['reasoning'])): ?>
                            <div class="mb-3 p-2 bg-light rounded">
                                <small class="d-block fw-bold mb-1">Why recommended:</small>
                                <ul class="mb-0 ps-3">
                                    <?php foreach (array_slice($prov['reasoning'], 0, 3) as $reason): ?>
                                        <li class="small"><?= htmlspecialchars($reason) ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <?php endif; ?>
                            
                            <div class="d-flex gap-2 flex-wrap">
                                <a href="provider/profile.php?id=<?= $prov['id'] ?>" class="btn btn-sm btn-outline-primary flex-grow-1">Profile</a>
                                <a href="post_job.php?provider=<?= $prov['id'] ?>&profession=<?= urlencode($prov['profession']) ?>" class="btn btn-sm btn-success flex-grow-1">
                                    <i class="fas fa-calendar-check me-1"></i>Quick Book
                                </a>
                                <button class="btn btn-sm btn-outline-secondary" onclick="openChat(<?= $prov['id'] ?>)">
                                    <i class="fas fa-comment me-1"></i>Message
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <h1 class="mb-4">Browse Service Providers</h1>

<!-- Search and Filter -->
<form method="GET" class="row mb-4">
    <div class="col-md-5">
        <input type="text" name="search" class="form-control" placeholder="Search by name or profession" value="<?= htmlspecialchars($search) ?>">
    </div>
    <div class="col-md-3">
        <select name="category" class="form-control">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['category_name'] ?>" <?= $category_filter == $cat['category_name'] ? 'selected' : '' ?>><?= $cat['category_name'] ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <button type="submit" class="btn btn-primary">Filter</button>
    </div>
</form>

<!-- All Providers -->
<div class="row">
    <?php foreach ($all_providers as $prov): ?>
    <div class="col-md-4 mb-3">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="card-title"><?= htmlspecialchars($prov['full_name']) ?></h5>
                <p class="card-text"><?= htmlspecialchars($prov['profession']) ?></p>
                <p class="card-text">⭐ <?= number_format($prov['avg_rating'], 1) ?> / 5</p>
                <p class="card-text">Rate: KES <?= $prov['hourly_rate'] ?>/hr</p>
                <div class="d-flex gap-2 flex-wrap mt-2">
                    <a href="provider/profile.php?id=<?= $prov['id'] ?>" class="btn btn-primary btn-sm flex-grow-1">View Profile</a>
                    <a href="post_job.php?provider=<?= $prov['id'] ?>&profession=<?= urlencode($prov['profession']) ?>" class="btn btn-success btn-sm flex-grow-1">
                        <i class="fas fa-calendar-check me-1"></i>Quick Book
                    </a>
                    <button class="btn btn-outline-secondary btn-sm flex-grow-1" onclick="openChat(<?= $prov['id'] ?>)">Message</button>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<script>
function openChat(providerId) {
    // Redirect to messages page with provider pre-selected
    window.location.href = 'messages.php?with=' + providerId;
}
</script>
<?php include '../Includes/footer.php'; ?>