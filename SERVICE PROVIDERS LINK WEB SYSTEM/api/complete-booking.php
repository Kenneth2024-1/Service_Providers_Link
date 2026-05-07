<?php
// Provider marks job as completed
require_once '../config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit;
}

if ($_SESSION['role'] != 'provider') {
    echo json_encode(['success' => false, 'error' => 'Only providers can mark jobs as complete']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request']);
    exit;
}

$booking_id = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;

// Verify booking belongs to provider and is accepted
$stmt = $pdo->prepare("SELECT b.id, b.job_id FROM bookings b WHERE b.id = ? AND b.provider_id = ? AND b.status = 'accepted'");
$stmt->execute([$booking_id, $_SESSION['user_id']]);
$booking = $stmt->fetch();

if (!$booking) {
    echo json_encode(['success' => false, 'error' => 'Invalid booking']);
    exit;
}

try {
    $pdo->beginTransaction();
    
    // Update booking status to completed
    $stmt = $pdo->prepare("UPDATE bookings SET status = 'completed' WHERE id = ?");
    $stmt->execute([$booking_id]);
    
    // Update job status to completed
    $stmt = $pdo->prepare("UPDATE jobs SET status = 'completed' WHERE id = ?");
    $stmt->execute([$booking['job_id']]);
    
    $pdo->commit();
    
    echo json_encode(['success' => true, 'message' => 'Job marked as completed']);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'error' => 'Failed to complete job']);
}
?>
