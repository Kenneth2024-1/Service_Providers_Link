<?php
require_once '../config.php';
require_once '../auth.php';

if ($_SESSION['role'] !== 'client') {
    header('Location: ../dashboard.php');
    exit;
}

$clientId = $_SESSION['user_id'];

// Fetch client's bookings
$stmt = $pdo->prepare("
    SELECT b.id as booking_id, b.status as booking_status, b.created_at as booking_date,
           j.id, j.title, j.budget, j.location,
           u.id as provider_id, u.full_name as provider_name, u.rating as provider_rating, u.email as provider_email, u.phone as provider_phone,
           p.profession, p.hourly_rate,
           r.id as rated, r.rating as user_rating, r.review as user_review
    FROM bookings b
    JOIN jobs j ON b.job_id = j.id
    LEFT JOIN users u ON b.provider_id = u.id
    LEFT JOIN providers p ON u.id = p.user_id
    LEFT JOIN ratings r ON b.id = r.booking_id
    WHERE j.client_id = ?
    ORDER BY b.created_at DESC
");
$stmt->execute([$clientId]);
$bookings = $stmt->fetchAll();

$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);
?>
<?php include '../Includes/header.php'; ?>
<?php include '../Includes/client_sidebar.php'; ?>
<style>
.booking-card { transition: all 0.3s ease; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
.booking-card:hover { transform: translateY(-4px); box-shadow: 0 8px 25px rgba(0,0,0,0.15); }
.rating-stars-large { cursor: pointer; font-size: 1.5rem; }
.rating-display { background: linear-gradient(135deg, #f8f9ff, #e8f4fd); border-left: 4px solid #007bff; border-radius: 8px; }
.star-label:hover i { color: #ffc107 !important; transform: scale(1.1); }
</style>
<div class="container-fluid py-4 bg-light">
    <div class="row mb-4">
        <div class="col">
            <h1 class="fw-bold text-primary mb-1">
                <i class="fas fa-briefcase-clock me-3"></i>My Bookings
            </h1>
<p class="lead fw-bold text-dark mb-0 fs-4 border-bottom border-3 border-dark pb-2">Track your services, rate providers, and manage bookings</p>
        </div>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success border-0 shadow-sm mb-4">
            <i class="fas fa-check-circle me-2"></i><?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger border-0 shadow-sm mb-4">
            <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($bookings)): ?>
        <div class="text-center py-8">
            <i class="fas fa-clipboard-list fa-4x text-muted mb-4"></i>
            <h3 class="text-muted mb-3">No bookings found</h3>
            <p class="lead text-muted mb-4">Post your first job to connect with expert providers!</p>
            <a href="post_job.php" class="btn btn-primary btn-lg px-5">
                <i class="fas fa-plus me-2"></i>Create Job Post
            </a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($bookings as $booking): ?>
                <div class="col-xl-4 col-lg-6">
                    <div class="card booking-card h-100 overflow-hidden">
                        <div class="card-header border-0 bg-gradient-primary text-white position-relative">
                            <h5 class="mb-1 fw-bold"><?= htmlspecialchars($booking['title']) ?></h5>
                            <small><?= date('M d, Y', strtotime($booking['booking_date'])) ?></small>
                            <div class="position-absolute top-0 end-0 p-2">
                                <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                                    <?= ucfirst($booking['booking_status']) ?>
                                </span>
                            </div>
                        </div>
                        <div class="card-body py-4">
                            <div class="d-flex align-items-start mb-4">
                                <div class="flex-shrink-0">
                                    <div class="bg-gradient-light rounded-circle p-3 d-flex align-items-center justify-content-center me-3">
                                        <i class="fas fa-user-tie text-primary fa-lg"></i>
                                    </div>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="mb-1 fw-bold"><?= htmlspecialchars($booking['provider_name']) ?></h6>
                                    <small class="text-muted"><?= htmlspecialchars($booking['profession']) ?></small>
                                    <div class="mt-2">
                                        <i class="fas fa-star text-warning me-1"></i>
                                        <span class="fw-semibold text-primary"><?= number_format($booking['provider_rating'], 1) ?></span>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <ul class="list-unstyled mb-0">
                                    <li class="mb-2">
                                        <i class="fas fa-wallet text-success me-2"></i>
                                        <strong>KES <?= number_format($booking['budget'], 0) ?></strong>
                                    </li>
                                    <li class="mb-0">
                                        <i class="fas fa-map-marker-alt text-info me-2"></i>
                                        <?= htmlspecialchars($booking['location']) ?>
                                    </li>
                                </ul>
                            </div>

                            <div class="d-grid gap-2">
                                <a href="../client/messages.php?with=<?= $booking['provider_id'] ?>" class="btn btn-primary">
                                    <i class="fas fa-comment-dots me-2"></i>Send Message
                                </a>
                                <div class="provider-contact mt-3">
                                    <?php if (!empty($booking['provider_email'])): ?>
                                        <div class="mb-2">
                                            <i class="fas fa-envelope text-info me-2"></i>
                                            <a href="mailto:<?= htmlspecialchars($booking['provider_email']) ?>" class="text-decoration-none fw-bold text-primary hover-underline"><?= htmlspecialchars($booking['provider_email']) ?></a>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($booking['provider_phone'])): ?>
                                        <div>
                                            <i class="fas fa-phone text-success me-2"></i>
                                            <a href="tel:<?= htmlspecialchars($booking['provider_phone']) ?>" class="text-decoration-none fw-bold text-success hover-underline"><?= htmlspecialchars($booking['provider_phone']) ?></a>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (empty($booking['provider_id'])): ?>
                                        <div class="text-muted small mt-2">
                                            <i class="fas fa-info-circle me-1"></i>Provider not yet assigned
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                            </div>
                        </div>

                        <?php if ($booking['booking_status'] === 'completed'): ?>
                            <div class="card-footer border-top bg-gradient-light">
                                <?php if (!$booking['rated']): ?>
                                    <div class="rating-section p-3">
                                        <h6 class="fw-bold mb-3 text-primary">
                                            <i class="fas fa-star text-warning me-1"></i>
                                            Rate Your Experience
                                        </h6>
                                        <form action="../api/rate-job.php" method="POST" class="needs-validation" novalidate>
                                            <input type="hidden" name="booking_id" value="<?= $booking['booking_id'] ?>">
                                            <div class="mb-4">
                                                <label class="form-label fw-semibold">Rating (1-5 Stars)</label>
                                                <div class="rating-container d-flex gap-1 justify-content-center">
                                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                                        <label class="rating-star cursor-pointer p-2">
                                                            <input type="radio" name="rating" value="<?= $i ?>" class="d-none" required>
                                                            <i class="fas fa-star fa-2x text-muted hover-gold"></i>
                                                        </label>
                                                    <?php endfor; ?>
                                                </div>
                                            </div>
                                            <div class="mb-4">
                                                <label class="form-label fw-semibold">Review (optional)</label>
                                                <textarea name="review" class="form-control border-0 shadow-sm" rows="3" placeholder="Tell others about your experience with this provider..."></textarea>
                                            </div>
                                            <button type="submit" class="btn btn-gradient-primary w-100 fw-bold py-2">
                                                <i class="fas fa-paper-plane me-2"></i>
                                                Submit Rating & Review
                                            </button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center p-4">
                                        <div class="mb-3">
                                            <?php for($i = 1; $i <= 5; $i++): ?>
                                                <i class="fas fa-star <?= $i <= $booking['user_rating'] ? 'text-warning fa-lg' : 'far fa-star text-muted fa-lg' ?> me-1"></i>
                                            <?php endfor; ?>
                                        </div>
                                        <h5 class="fw-bold text-success mb-2"><?= $booking['user_rating'] ?>/5 Stars</h5>
                                        <?php if ($booking['user_review']): ?>
                                            <p class="text-muted small fst-italic px-3">"<?= htmlspecialchars($booking['user_review']) ?>"</p>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.btn-gradient-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border: none;
    color: white;
}
.btn-gradient-primary:hover {
    background: linear-gradient(135deg, #5a67d8 0%, #6b46c1 100%);
    color: white;
    transform: translateY(-1px);
}
.hover-gold:hover i {
    color: #ffc107 !important;
}
.provider-contact {
    font-size: 0.95em;
    background: #f8f9fa;
    padding: 12px;
    border-radius: 8px;
    border-left: 4px solid #007bff;
}
.provider-contact i {
    width: 20px;
}
.provider-contact a {
    transition: color 0.2s ease;
}
.provider-contact a:hover {
    color: #0056b3 !important;
    text-decoration: underline;
}
.hover-underline:hover {
    text-decoration: underline !important;
}
.star-label {
    transition: all 0.2s ease;
}
.rating-container i:hover {
    color: #ffc107 !important;
    transform: scale(1.1);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Star rating interactive
    const stars = document.querySelectorAll('.rating-star');
    stars.forEach((star, index) => {
        star.addEventListener('click', function() {
            const rating = index + 1;
            const form = this.closest('form');
            const input = form.querySelector('input[name="rating"]');
            input.value = rating;
            
            // Update stars
            const starIcons = this.parentNode.querySelectorAll('i');
            starIcons.forEach((s, i) => {
                if (i < rating) {
                    s.classList.remove('text-muted');
                    s.classList.add('text-warning');
                } else {
                    s.classList.remove('text-warning');
                    s.classList.add('text-muted');
                }
            });
        });
    });
});
</script>

<?php include '../Includes/footer.php'; ?>

