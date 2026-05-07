<?php
// Provider applies for a job
require_once '../config.php';

// Check if session exists and verify provider role
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

if ($_SESSION['role'] !== 'provider') {
    echo json_encode(['success' => false, 'error' => 'Only providers can apply']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] != 'POST' || !isset($_POST['job_id'])) {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$job_id = (int)$_POST['job_id'];
$provider_id = $_SESSION['user_id'];

// Verify job exists and is open
$stmt = $pdo->prepare("SELECT id FROM jobs WHERE id = ? AND status = 'open'");
$stmt->execute([$job_id]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'error' => 'Job not found or no longer available']);
    exit;
}

// Check if provider already applied
$stmt = $pdo->prepare("SELECT id FROM bookings WHERE job_id = ? AND provider_id = ?");
$stmt->execute([$job_id, $provider_id]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'error' => 'You have already applied for this job']);
    exit;
}

// Insert booking/application with status 'pending'
try {
    $stmt = $pdo->prepare("INSERT INTO bookings (job_id, provider_id, status, created_at) VALUES (?, ?, 'pending', NOW())");
    if ($stmt->execute([$job_id, $provider_id])) {
        echo json_encode(['success' => true, 'message' => 'Application sent successfully']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Database error']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => 'Failed to submit application']);
}
?>
