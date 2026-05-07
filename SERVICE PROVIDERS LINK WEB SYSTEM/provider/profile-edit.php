<?php
require_once '../config.php';
require_once '../auth.php';

// Only own profile or provider can edit
$user_id = $_SESSION['user_id'];
$provider_id = $user_id; // Own profile

if ($_SESSION['role'] !== 'provider') {
    header("Location: ../dashboard.php");
    exit;
}

// Fetch current profile
$stmt = $pdo->prepare("SELECT p.*, u.full_name, u.phone, u.location FROM providers p JOIN users u ON p.user_id = u.id WHERE p.user_id = ?");
$stmt->execute([$user_id]);
$profile = $stmt->fetch();

if (!$profile) {
    // Create new profile if none exists
    header("Location: ../register.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $location = trim($_POST['location']);
    $profession = trim($_POST['profession']);
    $bio = trim($_POST['bio']);
    $experience_years = (int)$_POST['experience_years'];
    $hourly_rate = (float)$_POST['hourly_rate'];
    $skills = trim($_POST['skills']);

    // Update users table
    $stmt = $pdo->prepare("UPDATE users SET full_name = ?, phone = ?, location = ? WHERE id = ?");
    $stmt->execute([$full_name, $phone, $location, $user_id]);

    // Update providers table
    $stmt = $pdo->prepare("UPDATE providers SET profession = ?, bio = ?, experience_years = ?, hourly_rate = ?, skills = ? WHERE user_id = ?");
    $stmt->execute([$profession, $bio, $experience_years, $hourly_rate, $skills, $user_id]);

    $success = 'Profile updated successfully!';
    
    // Refresh profile data
    $stmt = $pdo->prepare("SELECT p.*, u.full_name, u.phone, u.location FROM providers p JOIN users u ON p.user_id = u.id WHERE p.user_id = ?");
    $stmt->execute([$user_id]);
    $profile = $stmt->fetch();
}

include '../Includes/header.php';
include '../Includes/provider_sidebar.php';
?>

<div class="dashboard-wrapper">
<div class="dashboard-content">
    <div class="main-content">
        <div class="container mt-5">
            <?php if ($success): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card shadow-sm">
                        <div class="card-header bg-primary text-white">
                            <h4 class="mb-0"><i class="fas fa-user-edit me-2"></i>Edit Profile</h4>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Full Name *</label>
                                    <input type="text" class="form-control" name="full_name" value="<?= htmlspecialchars($profile['full_name']) ?>" required>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Phone *</label>
                                        <input type="tel" class="form-control" name="phone" value="<?= htmlspecialchars($profile['phone']) ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Location</label>
                                        <input type="text" class="form-control" name="location" value="<?= htmlspecialchars($profile['location']) ?>">
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">Profession *</label>
                                    <input type="text" class="form-control" name="profession" value="<?= htmlspecialchars($profile['profession']) ?>" required>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">Bio / About</label>
                                    <textarea class="form-control" name="bio" rows="4"><?= htmlspecialchars($profile['bio']) ?></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Experience (years)</label>
                                        <input type="number" class="form-control" name="experience_years" min="0" max="50" value="<?= $profile['experience_years'] ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-bold">Hourly Rate (KES)</label>
                                        <input type="number" class="form-control" name="hourly_rate" min="0" step="50" value="<?= $profile['hourly_rate'] ?>">
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label fw-bold">Skills / Services (comma separated)</label>
                                    <input type="text" class="form-control" name="skills" value="<?= htmlspecialchars($profile['skills']) ?>" placeholder="Plumbing, Electrical, Painting">
                                </div>

                                <div class="d-flex gap-2">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-1"></i>Update Profile
                                    </button>
                                    <a href="profile.php?id=<?= $_SESSION['user_id'] ?>" class="btn btn-outline-secondary">
                                        <i class="fas fa-eye me-1"></i>View Profile
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../Includes/footer.php'; ?>

