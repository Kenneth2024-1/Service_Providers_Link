<?php
session_start();
require_once '../config.php';
require_once '../auth.php';

header('Content-Type: application/json');

if ($_SESSION['role'] !== 'client') {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$booking_id = (int) $_POST['booking_id'] ?? 0;
if ($booking_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid booking ID']);
    exit;
}

$client_id = $_SESSION['user_id'];

try {
    // Verify client owns the booking and it's pending
    $stmt = $pdo->prepare("
        SELECT b.id 
        FROM bookings b 
        JOIN jobs j ON b.job_id = j.id 
        WHERE b.id = ? AND j.client_id = ? AND b.status = 'pending'
    ");
    $stmt->execute([$booking_id, $client_id]);
    $booking = $stmt->fetch();

    if (!$booking) {
        echo json_encode(['success' => false, 'error' => 'Booking not found or not cancellable']);
        exit;
    }

    // Cancel booking
    $stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
    $success = $stmt->execute([$booking_id]);

    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Booking cancelled successfully']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to cancel booking']);
    }
} catch (PDOException $e) {
    error_log('Cancel booking error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Database error']);
}
?>

