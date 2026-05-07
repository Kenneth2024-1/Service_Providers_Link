<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../auth.php';
if ($_SESSION['role'] != 'client') header("Location: ../dashboard.php");

$categories = $pdo->query("SELECT * FROM categories")->fetchAll();

$selectedProvider = null;
if (isset($_GET['provider']) && is_numeric($_GET['provider'])) {
    $provider_id = (int)$_GET['provider'];
    $providerStmt = $pdo->prepare("SELECT u.full_name, p.profession, p.category FROM users u JOIN providers p ON p.user_id = u.id WHERE u.id = ? AND u.role = 'provider'");
    $providerStmt->execute([$provider_id]);
    $selectedProvider = $providerStmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'];
    $category_id = $_POST['category_id'];
    $location = $_POST['location'];
    $budget = $_POST['budget'];

    $stmt = $pdo->prepare("INSERT INTO jobs (client_id, category_id, title, description, location, budget) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->execute([$_SESSION['user_id'], $category_id, $title, $description, $location, $budget]);

    header("Location: my-jobs.php?msg=Job posted successfully");
    exit;
}
?>
<?php include '../Includes/header.php'; ?>
<?php include '../Includes/client_sidebar.php'; ?>
<div class="container mt-4">
    <?php if ($selectedProvider): ?>
        <div class="alert alert-info">
            <strong>Selected provider:</strong> <?= htmlspecialchars($selectedProvider['full_name']) ?>
            <?php if (!empty($selectedProvider['profession'])): ?>
                (<?= htmlspecialchars($selectedProvider['profession']) ?>)
            <?php endif; ?>
            <br>
            Post a job now and let the provider receive your request.
        </div>
    <?php endif; ?>

<h2>Post a New Job</h2>
<form method="POST">
    <div class="mb-3">
        <label>Title</label>
        <input type="text" name="title" class="form-control" required>
    </div>
    <div class="mb-3">
        <label>Category</label>
        <select name="category_id" class="form-control" required>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= $selectedProvider && $selectedProvider['category'] === $cat['category_name'] ? 'selected' : '' ?>><?= $cat['category_name'] ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="mb-3">
        <label>Description</label>
        <textarea name="description" class="form-control" rows="4" required></textarea>
    </div>
    <div class="mb-3">
        <label>Location</label>
        <input type="text" name="location" class="form-control" required>
    </div>
    <div class="mb-3">
        <label>Budget (KES)</label>
        <input type="number" step="0.01" name="budget" class="form-control" required>
    </div>
    <button type="submit" class="btn btn-primary">Post Job</button>
</form>
<?php include '../Includes/footer.php'; ?>